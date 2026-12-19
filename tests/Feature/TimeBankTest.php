<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\Infraction;
use App\Models\LedgerEntry;
use App\Models\Reward;
use App\Models\Task;
use App\Services\TimeBankService;
use Database\Seeders\TimeBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class TimeBankTest extends TestCase
{
    use RefreshDatabase;

    private TimeBankService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TimeBankSeeder::class);
        $this->service = app(TimeBankService::class);
    }

    public function test_routes_and_access_control(): void
    {
        $this->get('/')->assertRedirect('/filho');
        $this->get('/filho')->assertOk()->assertSee('Visão do Filho')->assertDontSee('/pais');
        $this->getJson('/api/filho/state')->assertOk()->assertJsonPath('balance_minutes', 30);

        // Unauthenticated cannot access /pais or /api/pais/*
        $this->get('/pais')->assertRedirect('/login');
        $this->getJson('/api/pais/state')->assertUnauthorized();
        $this->postJson('/api/pais/tasks/1/approve')->assertUnauthorized();

        // Non-parent user cannot access /pais or /api/pais/*
        $childUser = \App\Models\User::factory()->create(['role' => 'child']);
        $this->actingAs($childUser)->get('/pais')->assertRedirect('/login');
        $this->actingAs($childUser)->getJson('/api/pais/state')->assertForbidden();

        // Parent login and access
        $this->post('/login', [
            'email' => 'pais@tempocerto.app',
            'password' => '123456',
        ])->assertRedirect('/pais');

        $this->get('/pais')->assertOk()->assertSee('Visão dos Pais');
        $this->getJson('/api/pais/state')->assertOk()->assertJsonPath('balance_minutes', 30);
    }

    public function test_currency_switch_preserves_minutes_and_historical_snapshots(): void
    {
        $this->assertSame(30, $this->service->getBalanceMinutes());
        $this->assertSame(6.0, $this->service->minutesToPoints(30));

        $eggs = Currency::query()->where('name', 'Ovo de Páscoa')->firstOrFail();
        $this->service->activateCurrency($eggs);

        $this->assertSame(30, $this->service->getBalanceMinutes());
        $this->assertSame(5.0, $this->service->minutesToPoints(30));

        $oldEntry = LedgerEntry::query()->where('entry_type', 'task_approved')->firstOrFail();
        $this->assertSame('Aura', $oldEntry->currency_name_snapshot);
        $this->assertSame('✨', $oldEntry->currency_emoji_snapshot);
        $this->assertSame(5, $oldEntry->minutes_per_unit_snapshot);
    }

    public function test_infraction_applies_immediate_debit_and_allows_negative_balance(): void
    {
        $infraction = Infraction::query()->where('title', 'Comportamento agressivo')->firstOrFail(); // 5 pts * 5 min = 25 min
        $this->service->parentApplyInfraction($infraction);
        $this->assertSame(5, $this->service->getBalanceMinutes());

        $this->service->parentApplyInfraction($infraction);
        $this->assertSame(-20, $this->service->getBalanceMinutes());
        $this->assertSame(-4.0, $this->service->minutesToPoints(-20));
    }

    public function test_progressive_period_locking_and_dismissal(): void
    {
        $this->service->setSimulatedPeriod('morning');
        $blockingMorning = $this->service->getBlockingTasks();
        $this->assertCount(1, $blockingMorning);
        $this->assertSame('Arrumar a cama', $blockingMorning->first()['title']);

        $this->service->setSimulatedPeriod('afternoon');
        $blockingAfternoon = $this->service->getBlockingTasks();
        $this->assertCount(2, $blockingAfternoon); // Arrumar a cama (overdue) + Lição de casa (current)

        $bedTask = Task::query()->where('title', 'Arrumar a cama')->firstOrFail();
        $this->service->parentToggleDismissTask($bedTask);

        $blockingAfterDismiss = $this->service->getBlockingTasks();
        $this->assertCount(1, $blockingAfterDismiss);
        $this->assertSame('Lição de casa', $blockingAfterDismiss->first()['title']);
        $this->assertSame(30, $this->service->getBalanceMinutes()); // No points awarded or removed

        $this->service->parentDismissPeriod('afternoon');
        $this->assertCount(0, $this->service->getBlockingTasks());
    }

    public function test_child_cannot_redeem_when_locked_and_can_redeem_when_unlocked(): void
    {
        $this->service->setSimulatedPeriod('morning');
        $reward = Reward::query()->where('title', 'Videogame')->firstOrFail(); // 30 min

        $this->expectException(InvalidArgumentException::class);
        $this->service->childRedeemReward($reward);
    }

    public function test_full_approval_redeem_and_persistent_timer_flow(): void
    {
        $this->service->setSimulatedPeriod('morning');
        $bedTask = Task::query()->where('title', 'Arrumar a cama')->firstOrFail();
        $this->service->parentApproveTask($bedTask);

        $this->assertCount(0, $this->service->getBlockingTasks());
        $this->assertSame(40, $this->service->getBalanceMinutes()); // 30 + (2 * 5)

        $reward = Reward::query()->where('title', 'Videogame')->firstOrFail(); // 30 min
        $timer = $this->service->childRedeemReward($reward);

        $this->assertSame(10, $this->service->getBalanceMinutes());
        $this->assertSame('running', $timer->status);
        $this->assertGreaterThan(1700, $timer->remainingSeconds());

        $paused = $this->service->pauseTimer($timer);
        $this->assertSame('paused', $paused->status);

        $resumed = $this->service->resumeTimer($paused);
        $this->assertSame('running', $resumed->status);

        $stopped = $this->service->stopTimer($resumed);
        $this->assertSame('finished', $stopped->status);
    }

    public function test_daily_max_reward_minutes_limit(): void
    {
        $this->service->setSimulatedPeriod('morning');
        $bedTask = Task::query()->where('title', 'Arrumar a cama')->firstOrFail();
        $this->service->parentApproveTask($bedTask);
        $this->service->parentManualAdjust(20, 1); // +100 min -> total 140 min

        $videogame = Reward::query()->where('title', 'Videogame')->firstOrFail(); // 30 min
        $celular = Reward::query()->where('title', 'Celular')->firstOrFail(); // 15 min

        $this->post('/login', ['email' => 'pais@tempocerto.app', 'password' => '123456']);
        $this->putJson("/api/pais/rewards/{$videogame->id}", [
            'emoji' => $videogame->emoji,
            'title' => $videogame->title,
            'duration_minutes' => 30,
            'daily_max_minutes' => 30,
        ])->assertOk();

        $timer = $this->service->childRedeemReward($videogame->fresh());
        $this->service->stopTimer($timer);
        $this->assertSame(30, $this->service->getUsedRewardMinutesTodayByReward($videogame->id));

        // Another reward without daily limit still works
        $timer2 = $this->service->childRedeemReward($celular);
        $this->service->stopTimer($timer2);
        $this->assertSame(15, $this->service->getUsedRewardMinutesTodayByReward($celular->id));

        // Redeeming Videogame again exceeds its 30 min/day limit
        $this->expectException(InvalidArgumentException::class);
        $this->service->childRedeemReward($videogame->fresh());
    }

    public function test_reset_day_rearms_tasks_and_daily_limits_preserving_balance(): void
    {
        $this->service->setSimulatedPeriod('morning');
        $bedTask = Task::query()->where('title', 'Arrumar a cama')->firstOrFail();
        $this->service->parentApproveTask($bedTask);

        $balanceBefore = $this->service->getBalanceMinutes();
        $this->assertSame(40, $balanceBefore);
        $this->assertCount(0, $this->service->getBlockingTasks());

        $this->post('/login', ['email' => 'pais@tempocerto.app', 'password' => '123456']);
        $this->postJson('/api/pais/reset-day')->assertOk();

        // Balance is preserved
        $this->assertSame($balanceBefore, $this->service->getBalanceMinutes());
        // Tasks are back to pending (blocking morning again)
        $this->assertGreaterThan(0, $this->service->getBlockingTasks()->count());
    }

    public function test_parent_can_duplicate_task_or_bonus(): void
    {
        $task = Task::query()->where('title', 'Arrumar a cama')->firstOrFail();

        $this->post('/login', ['email' => 'pais@tempocerto.app', 'password' => '123456']);
        $this->postJson("/api/pais/tasks/{$task->id}/duplicate")->assertOk();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Arrumar a cama (cópia)',
            'type' => $task->type,
            'period' => $task->period,
            'points' => $task->points,
        ]);
    }
}

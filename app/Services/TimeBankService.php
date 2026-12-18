<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Currency;
use App\Models\Infraction;
use App\Models\LedgerEntry;
use App\Models\Reward;
use App\Models\Task;
use App\Models\TaskDailyLog;
use App\Models\TimerSession;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TimeBankService
{
    public const PERIOD_META = [
        'morning' => ['key' => 'morning', 'label' => 'Manhã', 'icon' => '🌅', 'timeLabel' => '09:00', 'order' => 1],
        'afternoon' => ['key' => 'afternoon', 'label' => 'Tarde', 'icon' => '☀️', 'timeLabel' => '15:00', 'order' => 2],
        'evening' => ['key' => 'evening', 'label' => 'Noite', 'icon' => '🌙', 'timeLabel' => '20:00', 'order' => 3],
        'anytime' => ['key' => 'anytime', 'label' => 'Qualquer hora', 'icon' => '⭐', 'timeLabel' => 'Livre', 'order' => 4],
    ];

    public function getActiveCurrency(): Currency
    {
        return Currency::query()->where('is_active', true)->first()
            ?? Currency::query()->first()
            ?? new Currency([
                'name' => 'Aura',
                'plural' => 'Auras',
                'emoji' => '✨',
                'minutes_per_unit' => 5,
                'is_active' => true,
            ]);
    }

    public function getBalanceMinutes(): int
    {
        return (int) LedgerEntry::query()->sum('total_minutes');
    }

    public function minutesToPoints(int $minutes, ?Currency $currency = null): float
    {
        $currency ??= $this->getActiveCurrency();
        $rate = max(1, (int) $currency->minutes_per_unit);

        return round($minutes / $rate, 2);
    }

    public function pointsToMinutes(float $points, ?Currency $currency = null): int
    {
        $currency ??= $this->getActiveCurrency();

        return (int) round($points * max(1, (int) $currency->minutes_per_unit));
    }

    public function getSimulatedPeriod(): string
    {
        $val = AppSetting::getValue('simulated_period', 'real');

        return in_array($val, ['real', 'morning', 'afternoon', 'evening'], true) ? $val : 'real';
    }

    public function setSimulatedPeriod(string $period): void
    {
        if (!in_array($period, ['real', 'morning', 'afternoon', 'evening'], true)) {
            throw new InvalidArgumentException('Período inválido.');
        }

        AppSetting::setValue('simulated_period', $period);
    }

    public function getChildName(): string
    {
        return AppSetting::getValue('child_name', 'Lucas') ?: 'Lucas';
    }

    public function getDailyMaxRewardMinutes(): int
    {
        return max(0, (int) AppSetting::getValue('daily_max_reward_minutes', '0'));
    }

    public function setDailyMaxRewardMinutes(int $minutes): void
    {
        if ($minutes < 0) {
            throw new InvalidArgumentException('O tempo máximo diário não pode ser negativo.');
        }

        AppSetting::setValue('daily_max_reward_minutes', (string) $minutes);
    }

    private function getTodayRewardWindowStart(?CarbonInterface $date = null): CarbonInterface
    {
        $target = $date ?? now();
        $start = $target->copy()->startOfDay();

        $resetAt = AppSetting::getValue('day_reset_at');
        if ($resetAt) {
            try {
                $parsed = \Carbon\Carbon::parse($resetAt);
                if ($parsed->greaterThan($start) && $parsed->isSameDay($target)) {
                    return $parsed;
                }
            } catch (\Throwable) {
            }
        }

        return $start;
    }

    public function getUsedRewardMinutesToday(?CarbonInterface $date = null): int
    {
        $target = $date ?? now();
        $start = $this->getTodayRewardWindowStart($target);

        return (int) abs((int) LedgerEntry::query()
            ->where('entry_type', 'reward_redeemed')
            ->whereBetween('created_at', [$start, $target->copy()->endOfDay()])
            ->sum('total_minutes'));
    }

    public function getUsedRewardMinutesTodayByReward(int $rewardId, ?CarbonInterface $date = null): int
    {
        $target = $date ?? now();
        $start = $this->getTodayRewardWindowStart($target);

        return (int) abs((int) LedgerEntry::query()
            ->where('entry_type', 'reward_redeemed')
            ->where('reference_id', $rewardId)
            ->whereBetween('created_at', [$start, $target->copy()->endOfDay()])
            ->sum('total_minutes'));
    }

    public function resetDay(?int $userId = null): void
    {
        DB::transaction(function () use ($userId) {
            TaskDailyLog::query()
                ->where('log_date', now()->toDateString())
                ->delete();

            AppSetting::setValue('day_reset_at', now()->toIso8601String());

            $this->addLedgerEntry(
                entryType: 'info',
                emoji: '🌅',
                shortLabel: 'Novo dia',
                description: 'Dia resetado pelos pais (tarefas e limites diários rearmados)',
                amountPoints: 0,
                totalMinutes: 0,
                createdBy: $userId,
            );
        });
    }

    public function getCurrentPeriodInfo(?CarbonInterface $now = null): array
    {
        $simulated = $this->getSimulatedPeriod();
        $now ??= now();

        if ($simulated === 'real') {
            $hour = (int) $now->format('G');
            $timeStr = $now->format('H:i');

            if ($hour < 12) {
                return ['key' => 'morning', 'label' => 'Manhã', 'icon' => '🌅', 'timeStr' => $timeStr, 'isReal' => true, 'order' => 1];
            }
            if ($hour < 18) {
                return ['key' => 'afternoon', 'label' => 'Tarde', 'icon' => '☀️', 'timeStr' => $timeStr, 'isReal' => true, 'order' => 2];
            }

            return ['key' => 'evening', 'label' => 'Noite', 'icon' => '🌙', 'timeStr' => $timeStr, 'isReal' => true, 'order' => 3];
        }

        $meta = self::PERIOD_META[$simulated] ?? self::PERIOD_META['morning'];

        return [
            'key' => $meta['key'],
            'label' => $meta['label'],
            'icon' => $meta['icon'],
            'timeStr' => $meta['timeLabel'],
            'isReal' => false,
            'order' => $meta['order'],
        ];
    }

    public function getTaskTemporalState(Task $task, ?array $currentPeriod = null): string
    {
        if ($task->period === 'anytime') {
            return 'anytime';
        }

        $currentPeriod ??= $this->getCurrentPeriodInfo();
        $taskOrder = self::PERIOD_META[$task->period]['order'] ?? 4;

        if ($taskOrder < $currentPeriod['order']) {
            return 'overdue';
        }
        if ($taskOrder === $currentPeriod['order']) {
            return 'current';
        }

        return 'future';
    }

    public function getTodayLogsMap(?CarbonInterface $date = null): Collection
    {
        $dateStr = ($date ?? now())->toDateString();

        return TaskDailyLog::query()
            ->where('log_date', $dateStr)
            ->get()
            ->keyBy('task_id');
    }

    public function getTasksWithTodayStatus(?CarbonInterface $date = null, bool $onlyActive = true): Collection
    {
        $logs = $this->getTodayLogsMap($date);
        $currentPeriod = $this->getCurrentPeriodInfo($date);

        $query = Task::query()->orderBy('id');
        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get()->map(function (Task $task) use ($logs, $currentPeriod) {
            $log = $logs->get($task->id);
            $status = $log?->status ?? 'pending';
            $temporal = $this->getTaskTemporalState($task, $currentPeriod);

            return [
                'id' => $task->id,
                'title' => $task->title,
                'emoji' => $task->emoji,
                'type' => $task->type,
                'period' => $task->period,
                'period_label' => self::PERIOD_META[$task->period]['label'] ?? $task->period,
                'period_icon' => self::PERIOD_META[$task->period]['icon'] ?? '⭐',
                'points' => (float) $task->points,
                'is_active' => (bool) $task->is_active,
                'status' => $status,
                'temporal' => $temporal,
                'is_overdue' => $task->type === 'obligation'
                    && $temporal === 'overdue'
                    && !in_array($status, ['approved', 'dismissed'], true),
            ];
        });
    }

    public function getBlockingTasks(?CarbonInterface $date = null): Collection
    {
        return $this->getTasksWithTodayStatus($date, true)
            ->filter(function (array $t) {
                if ($t['type'] !== 'obligation') {
                    return false;
                }
                if (in_array($t['status'], ['approved', 'dismissed'], true)) {
                    return false;
                }

                return in_array($t['temporal'], ['overdue', 'current'], true);
            })
            ->values();
    }

    public function addLedgerEntry(
        string $entryType,
        string $emoji,
        string $shortLabel,
        string $description,
        float $amountPoints,
        int $totalMinutes,
        ?int $referenceId = null,
        ?int $createdBy = null,
        ?Currency $currency = null,
    ): LedgerEntry {
        $currency ??= $this->getActiveCurrency();

        return LedgerEntry::query()->create([
            'entry_type' => $entryType,
            'reference_id' => $referenceId,
            'short_label' => $shortLabel,
            'description' => $description,
            'emoji' => $emoji ?: $currency->emoji,
            'amount_points' => $amountPoints,
            'total_minutes' => $totalMinutes,
            'currency_name_snapshot' => $currency->name,
            'currency_plural_snapshot' => $currency->plural ?: $currency->name,
            'currency_emoji_snapshot' => $currency->emoji,
            'minutes_per_unit_snapshot' => $currency->minutes_per_unit,
            'created_by' => $createdBy,
        ]);
    }

    public function childMarkTaskDone(Task $task, ?CarbonInterface $date = null): TaskDailyLog
    {
        $dateStr = ($date ?? now())->toDateString();

        return DB::transaction(function () use ($task, $dateStr) {
            $log = TaskDailyLog::query()->firstOrCreate(
                ['task_id' => $task->id, 'log_date' => $dateStr],
                ['status' => 'pending']
            );

            if ($log->status !== 'pending') {
                return $log;
            }

            $log->update(['status' => 'waiting_approval']);

            $this->addLedgerEntry(
                entryType: 'info',
                emoji: $task->emoji,
                shortLabel: $task->title,
                description: sprintf('%s marcou "%s" — aguardando os pais', $this->getChildName(), $task->title),
                amountPoints: 0,
                totalMinutes: 0,
                referenceId: $task->id,
            );

            return $log;
        });
    }

    public function parentApproveTask(Task $task, ?int $approvedBy = null, ?CarbonInterface $date = null): TaskDailyLog
    {
        $dateStr = ($date ?? now())->toDateString();

        return DB::transaction(function () use ($task, $approvedBy, $dateStr) {
            $log = TaskDailyLog::query()->firstOrCreate(
                ['task_id' => $task->id, 'log_date' => $dateStr],
                ['status' => 'pending']
            );

            if ($log->status === 'approved') {
                return $log;
            }

            $currency = $this->getActiveCurrency();
            $minutes = $this->pointsToMinutes((float) $task->points, $currency);

            $log->update([
                'status' => 'approved',
                'approved_by' => $approvedBy,
                'approved_at' => now(),
            ]);

            $prefix = $task->type === 'obligation' ? 'Obrigação aprovada' : 'Bônus aprovado';

            $this->addLedgerEntry(
                entryType: 'task_approved',
                emoji: $task->emoji,
                shortLabel: $task->title,
                description: "{$prefix}: {$task->title}",
                amountPoints: (float) $task->points,
                totalMinutes: $minutes,
                referenceId: $task->id,
                createdBy: $approvedBy,
                currency: $currency,
            );

            return $log;
        });
    }

    public function parentToggleDismissTask(Task $task, ?int $userId = null, ?CarbonInterface $date = null): TaskDailyLog
    {
        $dateStr = ($date ?? now())->toDateString();

        return DB::transaction(function () use ($task, $userId, $dateStr) {
            $log = TaskDailyLog::query()->firstOrCreate(
                ['task_id' => $task->id, 'log_date' => $dateStr],
                ['status' => 'pending']
            );

            if ($log->status === 'dismissed') {
                $log->update([
                    'status' => 'pending',
                    'approved_by' => null,
                    'approved_at' => null,
                ]);

                $this->addLedgerEntry(
                    entryType: 'info',
                    emoji: $task->emoji,
                    shortLabel: $task->title,
                    description: "Tarefa reativada hoje: \"{$task->title}\"",
                    amountPoints: 0,
                    totalMinutes: 0,
                    referenceId: $task->id,
                    createdBy: $userId,
                );

                return $log;
            }

            $currency = $this->getActiveCurrency();
            $minutesDelta = 0;
            $pointsDelta = 0.0;

            if ($log->status === 'approved') {
                $minutesDelta = -$this->pointsToMinutes((float) $task->points, $currency);
                $pointsDelta = -(float) $task->points;
            }

            $log->update([
                'status' => 'dismissed',
                'approved_by' => $userId,
                'approved_at' => now(),
            ]);

            $this->addLedgerEntry(
                entryType: $minutesDelta !== 0 ? 'manual_adjustment' : 'info',
                emoji: $task->emoji,
                shortLabel: "{$task->title} (dispensada)",
                description: "Dispensada hoje: \"{$task->title}\"",
                amountPoints: $pointsDelta,
                totalMinutes: $minutesDelta,
                referenceId: $task->id,
                createdBy: $userId,
                currency: $currency,
            );

            return $log;
        });
    }

    public function parentDismissPeriod(string $period, ?int $userId = null, ?CarbonInterface $date = null): int
    {
        if (!in_array($period, ['morning', 'afternoon', 'evening'], true)) {
            throw new InvalidArgumentException('Período inválido para dispensa.');
        }

        $dateStr = ($date ?? now())->toDateString();

        return DB::transaction(function () use ($period, $userId, $dateStr) {
            $tasks = Task::query()
                ->where('is_active', true)
                ->where('type', 'obligation')
                ->where('period', $period)
                ->get();

            $count = 0;
            foreach ($tasks as $task) {
                $log = TaskDailyLog::query()->firstOrCreate(
                    ['task_id' => $task->id, 'log_date' => $dateStr],
                    ['status' => 'pending']
                );

                if (in_array($log->status, ['approved', 'dismissed'], true)) {
                    continue;
                }

                $log->update([
                    'status' => 'dismissed',
                    'approved_by' => $userId,
                    'approved_at' => now(),
                ]);
                $count++;
            }

            if ($count > 0) {
                $meta = self::PERIOD_META[$period];
                $this->addLedgerEntry(
                    entryType: 'info',
                    emoji: $meta['icon'],
                    shortLabel: "{$meta['label']} dispensada",
                    description: "Período dispensado pelos pais: {$meta['label']}",
                    amountPoints: 0,
                    totalMinutes: 0,
                    createdBy: $userId,
                );
            }

            return $count;
        });
    }

    public function parentApplyInfraction(Infraction $infraction, ?int $userId = null): LedgerEntry
    {
        return DB::transaction(function () use ($infraction, $userId) {
            $currency = $this->getActiveCurrency();
            $points = (float) $infraction->points_penalty;
            $minutes = $this->pointsToMinutes($points, $currency);

            return $this->addLedgerEntry(
                entryType: 'infraction',
                emoji: $infraction->emoji,
                shortLabel: $infraction->title,
                description: "Infração: {$infraction->title}",
                amountPoints: -$points,
                totalMinutes: -$minutes,
                referenceId: $infraction->id,
                createdBy: $userId,
                currency: $currency,
            );
        });
    }

    public function parentManualAdjust(float $points, int $sign, ?int $userId = null): LedgerEntry
    {
        if ($points <= 0) {
            throw new InvalidArgumentException('O valor do ajuste deve ser positivo.');
        }

        $sign = $sign >= 0 ? 1 : -1;
        $currency = $this->getActiveCurrency();
        $deltaPoints = $sign * $points;
        $deltaMinutes = $this->pointsToMinutes($deltaPoints, $currency);

        return $this->addLedgerEntry(
            entryType: 'manual_adjustment',
            emoji: $sign > 0 ? '🎁' : '⚠️',
            shortLabel: $sign > 0 ? 'Bônus extra' : 'Desconto manual',
            description: sprintf(
                'Ajuste manual dos pais (%s%s %s)',
                $sign > 0 ? '+' : '-',
                $this->formatNum($points),
                $currency->labelFor($points)
            ),
            amountPoints: $deltaPoints,
            totalMinutes: $deltaMinutes,
            createdBy: $userId,
            currency: $currency,
        );
    }

    public function childRedeemReward(Reward $reward): TimerSession
    {
        if (!$reward->is_active) {
            throw new InvalidArgumentException('Recompensa inativa.');
        }

        return DB::transaction(function () use ($reward) {
            $blocking = $this->getBlockingTasks();
            if ($blocking->isNotEmpty()) {
                throw new InvalidArgumentException('Falta tarefa obrigatória: ' . $blocking->first()['title']);
            }

            $balanceMinutes = $this->getBalanceMinutes();
            if ($balanceMinutes < 0) {
                throw new InvalidArgumentException('Saldo negativo. Faça tarefas para recuperar.');
            }

            if ($balanceMinutes < $reward->duration_minutes) {
                throw new InvalidArgumentException('Saldo insuficiente para resgatar esta recompensa.');
            }

            if ($reward->daily_max_minutes > 0) {
                $usedToday = $this->getUsedRewardMinutesTodayByReward($reward->id);
                $remainingDaily = max(0, $reward->daily_max_minutes - $usedToday);
                if ($reward->duration_minutes > $remainingDaily) {
                    throw new InvalidArgumentException(
                        $remainingDaily === 0
                            ? "Limite diário de {$reward->title} atingido por hoje!"
                            : "Limite diário de {$reward->title}: restam apenas {$remainingDaily} min hoje."
                    );
                }
            }

            $activeTimer = $this->getActiveTimer();
            if ($activeTimer && $activeTimer->remainingSeconds() > 0) {
                throw new InvalidArgumentException('Já existe um cronômetro ativo.');
            }

            if ($activeTimer) {
                $activeTimer->update(['status' => 'finished']);
            }

            $currency = $this->getActiveCurrency();
            $costPoints = $this->minutesToPoints($reward->duration_minutes, $currency);

            $this->addLedgerEntry(
                entryType: 'reward_redeemed',
                emoji: $reward->emoji,
                shortLabel: $reward->title,
                description: "Resgatou: {$reward->title} ({$reward->duration_minutes} min)",
                amountPoints: -$costPoints,
                totalMinutes: -$reward->duration_minutes,
                referenceId: $reward->id,
                currency: $currency,
            );

            $now = now();

            return TimerSession::query()->create([
                'reward_id' => $reward->id,
                'label' => $reward->title,
                'emoji' => $reward->emoji,
                'duration_minutes' => $reward->duration_minutes,
                'started_at' => $now,
                'ends_at' => $now->copy()->addMinutes($reward->duration_minutes),
                'status' => 'running',
            ]);
        });
    }

    public function getActiveTimer(): ?TimerSession
    {
        return TimerSession::query()
            ->whereIn('status', ['running', 'paused'])
            ->latest('id')
            ->first();
    }

    public function pauseTimer(TimerSession $timer): TimerSession
    {
        if ($timer->status !== 'running') {
            return $timer;
        }

        $remaining = $timer->remainingSeconds();
        $timer->update([
            'status' => 'paused',
            'paused_at' => now(),
            'remaining_seconds_when_paused' => $remaining,
        ]);

        return $timer->fresh();
    }

    public function resumeTimer(TimerSession $timer): TimerSession
    {
        if ($timer->status !== 'paused') {
            return $timer;
        }

        $remaining = max(0, (int) $timer->remaining_seconds_when_paused);
        $timer->update([
            'status' => 'running',
            'paused_at' => null,
            'remaining_seconds_when_paused' => null,
            'ends_at' => now()->addSeconds($remaining),
        ]);

        return $timer->fresh();
    }

    public function minusOneMinuteTimer(TimerSession $timer): TimerSession
    {
        if ($timer->status === 'finished') {
            return $timer;
        }

        if ($timer->status === 'paused') {
            $timer->update([
                'remaining_seconds_when_paused' => max(0, ((int) $timer->remaining_seconds_when_paused) - 60),
            ]);
        } else {
            $newEndsAt = $timer->ends_at->copy()->subMinute();
            if ($newEndsAt->lessThan(now())) {
                $newEndsAt = now();
            }
            $timer->update(['ends_at' => $newEndsAt]);
        }

        return $timer->fresh();
    }

    public function stopTimer(TimerSession $timer): TimerSession
    {
        $timer->update(['status' => 'finished']);

        return $timer->fresh();
    }

    public function activateCurrency(Currency $currency): Currency
    {
        return DB::transaction(function () use ($currency) {
            Currency::query()->update(['is_active' => false]);
            $currency->update(['is_active' => true]);

            $this->addLedgerEntry(
                entryType: 'info',
                emoji: $currency->emoji,
                shortLabel: "Moeda: {$currency->name}",
                description: "Temporada alterada para {$currency->emoji} {$currency->name} (1 = {$currency->minutes_per_unit} min)",
                amountPoints: 0,
                totalMinutes: 0,
                referenceId: $currency->id,
                currency: $currency,
            );

            return $currency->fresh();
        });
    }

    public function getChildStatePayload(): array
    {
        $currency = $this->getActiveCurrency();
        $balanceMinutes = $this->getBalanceMinutes();
        $balancePoints = $this->minutesToPoints($balanceMinutes, $currency);
        $periodInfo = $this->getCurrentPeriodInfo();
        $tasks = $this->getTasksWithTodayStatus();
        $blocking = $this->getBlockingTasks();
        $timer = $this->getActiveTimer();

        $ledger = LedgerEntry::query()
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (LedgerEntry $e) => [
                'id' => $e->id,
                'entry_type' => $e->entry_type,
                'short_label' => $e->short_label,
                'description' => $e->description,
                'emoji' => $e->emoji,
                'amount_points' => (float) $e->amount_points,
                'total_minutes' => (int) $e->total_minutes,
                'currency_name_snapshot' => $e->currency_name_snapshot,
                'currency_plural_snapshot' => $e->currency_plural_snapshot ?: $e->currency_name_snapshot,
                'currency_emoji_snapshot' => $e->currency_emoji_snapshot,
                'minutes_per_unit_snapshot' => (int) $e->minutes_per_unit_snapshot,
                'time' => $e->created_at?->format('H:i') ?? '',
            ]);

        $dailyMax = $this->getDailyMaxRewardMinutes();
        $usedToday = $this->getUsedRewardMinutesToday();

        return [
            'child_name' => $this->getChildName(),
            'period_info' => $periodInfo,
            'balance_minutes' => $balanceMinutes,
            'balance_points' => $balancePoints,
            'is_negative' => $balanceMinutes < 0,
            'is_locked' => $balanceMinutes < 0 || $blocking->isNotEmpty(),
            'daily_max_reward_minutes' => $dailyMax,
            'used_reward_minutes_today' => $usedToday,
            'remaining_daily_reward_minutes' => $dailyMax > 0 ? max(0, $dailyMax - $usedToday) : null,
            'active_currency' => [
                'id' => $currency->id,
                'name' => $currency->name,
                'plural' => $currency->plural ?: $currency->name,
                'emoji' => $currency->emoji,
                'minutes_per_unit' => $currency->minutes_per_unit,
            ],
            'tasks' => $tasks,
            'blocking_tasks' => $blocking,
            'rewards' => Reward::query()->where('is_active', true)->orderBy('id')->get()->map(function (Reward $r) {
                $used = $this->getUsedRewardMinutesTodayByReward($r->id);
                $max = (int) $r->daily_max_minutes;

                return [
                    'id' => $r->id,
                    'title' => $r->title,
                    'emoji' => $r->emoji,
                    'duration_minutes' => $r->duration_minutes,
                    'daily_max_minutes' => $max,
                    'used_minutes_today' => $used,
                    'remaining_daily_minutes' => $max > 0 ? max(0, $max - $used) : null,
                    'is_active' => $r->is_active,
                ];
            }),
            'timer' => $timer ? [
                'id' => $timer->id,
                'label' => $timer->label,
                'emoji' => $timer->emoji,
                'duration_minutes' => $timer->duration_minutes,
                'total_seconds' => $timer->duration_minutes * 60,
                'remaining_seconds' => $timer->remainingSeconds(),
                'status' => $timer->status,
                'started_at' => $timer->started_at?->toIso8601String(),
                'ends_at' => $timer->ends_at?->toIso8601String(),
            ] : null,
            'ledger' => $ledger,
            'server_now' => now()->toIso8601String(),
        ];
    }

    public function getStatePayload(?string $ledgerDate = null): array
    {
        $currency = $this->getActiveCurrency();
        $balanceMinutes = $this->getBalanceMinutes();
        $balancePoints = $this->minutesToPoints($balanceMinutes, $currency);
        $periodInfo = $this->getCurrentPeriodInfo();
        $tasks = $this->getTasksWithTodayStatus();
        $blocking = $this->getBlockingTasks();
        $timer = $this->getActiveTimer();

        $ledgerQuery = LedgerEntry::query()->latest('id');
        if ($ledgerDate) {
            $ledgerQuery->whereDate('created_at', $ledgerDate);
        }

        $ledger = $ledgerQuery->limit(50)->get()->map(fn (LedgerEntry $e) => [
            'id' => $e->id,
            'entry_type' => $e->entry_type,
            'short_label' => $e->short_label,
            'description' => $e->description,
            'emoji' => $e->emoji,
            'amount_points' => (float) $e->amount_points,
            'total_minutes' => (int) $e->total_minutes,
            'currency_name_snapshot' => $e->currency_name_snapshot,
            'currency_plural_snapshot' => $e->currency_plural_snapshot ?: $e->currency_name_snapshot,
            'currency_emoji_snapshot' => $e->currency_emoji_snapshot,
            'minutes_per_unit_snapshot' => (int) $e->minutes_per_unit_snapshot,
            'time' => $e->created_at?->format('H:i') ?? '',
            'date' => $e->created_at?->format('d/m/Y') ?? '',
        ]);

        $dailyMax = $this->getDailyMaxRewardMinutes();
        $usedToday = $this->getUsedRewardMinutesToday();

        return [
            'child_name' => $this->getChildName(),
            'simulated_period' => $this->getSimulatedPeriod(),
            'period_info' => $periodInfo,
            'balance_minutes' => $balanceMinutes,
            'balance_points' => $balancePoints,
            'is_negative' => $balanceMinutes < 0,
            'is_locked' => $balanceMinutes < 0 || $blocking->isNotEmpty(),
            'daily_max_reward_minutes' => $dailyMax,
            'used_reward_minutes_today' => $usedToday,
            'remaining_daily_reward_minutes' => $dailyMax > 0 ? max(0, $dailyMax - $usedToday) : null,
            'active_currency' => [
                'id' => $currency->id,
                'name' => $currency->name,
                'plural' => $currency->plural ?: $currency->name,
                'emoji' => $currency->emoji,
                'minutes_per_unit' => $currency->minutes_per_unit,
            ],
            'currencies' => Currency::query()->orderBy('id')->get(),
            'tasks' => $tasks,
            'all_tasks' => Task::query()->orderBy('id')->get(),
            'blocking_tasks' => $blocking,
            'rewards' => Reward::query()->orderBy('id')->get(),
            'infractions' => Infraction::query()->orderBy('id')->get(),
            'parents' => \App\Models\User::query()->where('role', 'parent')->orderBy('id')->get(['id', 'name', 'email']),
            'timer' => $timer ? [
                'id' => $timer->id,
                'label' => $timer->label,
                'emoji' => $timer->emoji,
                'duration_minutes' => $timer->duration_minutes,
                'total_seconds' => $timer->duration_minutes * 60,
                'remaining_seconds' => $timer->remainingSeconds(),
                'status' => $timer->status,
                'started_at' => $timer->started_at?->toIso8601String(),
                'ends_at' => $timer->ends_at?->toIso8601String(),
            ] : null,
            'ledger' => $ledger,
            'server_now' => now()->toIso8601String(),
        ];
    }

    public function formatNum(float $val): string
    {
        $rounded = round($val, 1);
        if (abs($rounded - round($rounded)) < 0.001) {
            return (string) (int) round($rounded);
        }

        return str_replace('.', ',', number_format($rounded, 1, '.', ''));
    }
}

<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Currency;
use App\Models\Infraction;
use App\Models\LedgerEntry;
use App\Models\Reward;
use App\Models\Task;
use App\Models\TaskDailyLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TimeBankSeeder extends Seeder
{
    public function run(): void
    {
        if (!User::query()->where('role', 'parent')->exists()) {
            User::query()->create([
                'name' => 'Pais',
                'email' => 'pais@tempocerto.app',
                'role' => 'parent',
                'password' => Hash::make('123456'),
            ]);
        }

        if (Currency::query()->exists()) {
            return;
        }

        AppSetting::setValue('child_name', 'Lucas');
        AppSetting::setValue('simulated_period', 'real');

        Currency::query()->create([
            'name' => 'Aura',
            'plural' => 'Auras',
            'emoji' => '✨',
            'minutes_per_unit' => 5,
            'is_active' => true,
        ]);

        Currency::query()->create([
            'name' => 'Ovo de Páscoa',
            'plural' => 'Ovos de Páscoa',
            'emoji' => '🥚',
            'minutes_per_unit' => 6,
            'is_active' => false,
        ]);

        Currency::query()->create([
            'name' => 'Estrela',
            'plural' => 'Estrelas',
            'emoji' => '⭐',
            'minutes_per_unit' => 10,
            'is_active' => false,
        ]);

        $rewards = [
            ['title' => 'Videogame', 'emoji' => '🎮', 'duration_minutes' => 30],
            ['title' => 'PC', 'emoji' => '💻', 'duration_minutes' => 30],
            ['title' => 'TV', 'emoji' => '📺', 'duration_minutes' => 30],
            ['title' => 'Celular', 'emoji' => '📱', 'duration_minutes' => 15],
            ['title' => 'Piscina', 'emoji' => '🏊', 'duration_minutes' => 45],
            ['title' => 'Bicicleta', 'emoji' => '🚲', 'duration_minutes' => 30],
        ];
        foreach ($rewards as $reward) {
            Reward::query()->create($reward + ['is_active' => true]);
        }

        $infractions = [
            ['title' => 'Gritos', 'emoji' => '🗣️', 'points_penalty' => 2],
            ['title' => 'Comportamento agressivo', 'emoji' => '😡', 'points_penalty' => 5],
            ['title' => 'Não faz o que pede', 'emoji' => '🙅', 'points_penalty' => 3],
        ];
        foreach ($infractions as $infraction) {
            Infraction::query()->create($infraction + ['is_active' => true]);
        }

        $t1 = Task::query()->create([
            'title' => 'Arrumar a cama',
            'emoji' => '🛏️',
            'type' => 'obligation',
            'period' => 'morning',
            'points' => 2,
            'is_active' => true,
        ]);

        $t2 = Task::query()->create([
            'title' => 'Escovar os dentes',
            'emoji' => '🪥',
            'type' => 'obligation',
            'period' => 'morning',
            'points' => 1,
            'is_active' => true,
        ]);

        Task::query()->create([
            'title' => 'Lição de casa',
            'emoji' => '📚',
            'type' => 'obligation',
            'period' => 'afternoon',
            'points' => 4,
            'is_active' => true,
        ]);

        Task::query()->create([
            'title' => 'Banho e organizar mochila',
            'emoji' => '🛁',
            'type' => 'obligation',
            'period' => 'evening',
            'points' => 2,
            'is_active' => true,
        ]);

        Task::query()->create([
            'title' => 'Ler livro',
            'emoji' => '📖',
            'type' => 'bonus',
            'period' => 'anytime',
            'points' => 3,
            'is_active' => true,
        ]);

        Task::query()->create([
            'title' => 'Ajudar em casa',
            'emoji' => '🤝',
            'type' => 'bonus',
            'period' => 'anytime',
            'points' => 2,
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        TaskDailyLog::query()->create([
            'task_id' => $t1->id,
            'log_date' => $today,
            'status' => 'waiting_approval',
        ]);

        TaskDailyLog::query()->create([
            'task_id' => $t2->id,
            'log_date' => $today,
            'status' => 'approved',
            'approved_at' => now()->subMinutes(40),
        ]);

        LedgerEntry::query()->create([
            'entry_type' => 'manual_adjustment',
            'short_label' => 'Saldo guardado',
            'description' => 'Saldo acumulado anterior',
            'emoji' => '🏦',
            'amount_points' => 5,
            'total_minutes' => 25,
            'currency_name_snapshot' => 'Aura',
            'currency_plural_snapshot' => 'Auras',
            'currency_emoji_snapshot' => '✨',
            'minutes_per_unit_snapshot' => 5,
            'created_at' => now()->subMinutes(90),
            'updated_at' => now()->subMinutes(90),
        ]);

        LedgerEntry::query()->create([
            'entry_type' => 'task_approved',
            'reference_id' => $t2->id,
            'short_label' => 'Escovar os dentes',
            'description' => 'Obrigação aprovada: Escovar os dentes',
            'emoji' => '🪥',
            'amount_points' => 1,
            'total_minutes' => 5,
            'currency_name_snapshot' => 'Aura',
            'currency_plural_snapshot' => 'Auras',
            'currency_emoji_snapshot' => '✨',
            'minutes_per_unit_snapshot' => 5,
            'created_at' => now()->subMinutes(40),
            'updated_at' => now()->subMinutes(40),
        ]);

        LedgerEntry::query()->create([
            'entry_type' => 'info',
            'reference_id' => $t1->id,
            'short_label' => 'Arrumar a cama',
            'description' => 'Lucas marcou "Arrumar a cama" — aguardando os pais',
            'emoji' => '🛏️',
            'amount_points' => 0,
            'total_minutes' => 0,
            'currency_name_snapshot' => 'Aura',
            'currency_plural_snapshot' => 'Auras',
            'currency_emoji_snapshot' => '✨',
            'minutes_per_unit_snapshot' => 5,
            'created_at' => now()->subMinutes(12),
            'updated_at' => now()->subMinutes(12),
        ]);
    }
}

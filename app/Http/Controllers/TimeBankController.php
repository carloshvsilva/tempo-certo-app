<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Currency;
use App\Models\Infraction;
use App\Models\Reward;
use App\Models\Task;
use App\Models\User;
use App\Services\TimeBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use InvalidArgumentException;

class TimeBankController extends Controller
{
    public function __construct(private readonly TimeBankService $service)
    {
    }

    public function pais(): View
    {
        return view('pais', [
            'initialState' => $this->service->getStatePayload(),
        ]);
    }

    public function filho(): View
    {
        return view('filho', [
            'initialState' => $this->service->getChildStatePayload(),
        ]);
    }

    public function filhoState(): JsonResponse
    {
        return response()->json($this->service->getChildStatePayload());
    }

    public function paisState(Request $request): JsonResponse
    {
        return response()->json($this->service->getStatePayload($request->query('ledger_date')));
    }

    public function childMarkTaskDone(Task $task): JsonResponse
    {
        $this->service->childMarkTaskDone($task);

        return response()->json($this->service->getChildStatePayload());
    }

    public function childRedeemReward(Reward $reward): JsonResponse
    {
        try {
            $this->service->childRedeemReward($reward);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->service->getChildStatePayload());
    }

    public function setSimulatedPeriod(Request $request): JsonResponse
    {
        $data = $request->validate([
            'period' => ['required', 'in:real,morning,afternoon,evening'],
        ]);

        $this->service->setSimulatedPeriod($data['period']);

        return response()->json($this->service->getStatePayload());
    }

    public function parentApproveTask(Request $request, Task $task): JsonResponse
    {
        $this->service->parentApproveTask($task, $request->user()?->id);

        return response()->json($this->service->getStatePayload());
    }

    public function parentToggleDismissTask(Request $request, Task $task): JsonResponse
    {
        $this->service->parentToggleDismissTask($task, $request->user()?->id);

        return response()->json($this->service->getStatePayload());
    }

    public function parentDismissPeriod(Request $request, string $period): JsonResponse
    {
        try {
            $this->service->parentDismissPeriod($period, $request->user()?->id);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->service->getStatePayload());
    }

    public function parentApplyInfraction(Request $request, Infraction $infraction): JsonResponse
    {
        $this->service->parentApplyInfraction($infraction, $request->user()?->id);

        return response()->json($this->service->getStatePayload());
    }

    public function parentManualAdjust(Request $request): JsonResponse
    {
        $data = $request->validate([
            'points' => ['required', 'numeric', 'min:0.5'],
            'sign' => ['required', 'in:1,-1'],
        ]);

        $this->service->parentManualAdjust((float) $data['points'], (int) $data['sign'], $request->user()?->id);

        return response()->json($this->service->getStatePayload());
    }

    public function resetDay(Request $request): JsonResponse
    {
        $this->service->resetDay($request->user()?->id);

        return response()->json($this->service->getStatePayload());
    }

    public function pauseTimer(): JsonResponse
    {
        $timer = $this->service->getActiveTimer();
        if ($timer) {
            $this->service->pauseTimer($timer);
        }

        return response()->json($this->service->getStatePayload());
    }

    public function resumeTimer(): JsonResponse
    {
        $timer = $this->service->getActiveTimer();
        if ($timer) {
            $this->service->resumeTimer($timer);
        }

        return response()->json($this->service->getStatePayload());
    }

    public function minusOneMinuteTimer(): JsonResponse
    {
        $timer = $this->service->getActiveTimer();
        if ($timer) {
            $this->service->minusOneMinuteTimer($timer);
        }

        return response()->json($this->service->getStatePayload());
    }

    public function stopTimer(): JsonResponse
    {
        $timer = $this->service->getActiveTimer();
        if ($timer) {
            $this->service->stopTimer($timer);
        }

        return response()->json($this->service->getStatePayload());
    }

    public function storeCurrency(Request $request): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:60'],
            'plural' => ['nullable', 'string', 'max:60'],
            'minutes_per_unit' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        Currency::query()->create([
            'emoji' => $data['emoji'] ?: '🪙',
            'name' => $data['name'],
            'plural' => $data['plural'] ?: $data['name'],
            'minutes_per_unit' => $data['minutes_per_unit'],
            'is_active' => false,
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function updateCurrency(Request $request, Currency $currency): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:60'],
            'plural' => ['nullable', 'string', 'max:60'],
            'minutes_per_unit' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        $currency->update([
            'emoji' => $data['emoji'] ?: $currency->emoji,
            'name' => $data['name'],
            'plural' => $data['plural'] ?: $data['name'],
            'minutes_per_unit' => $data['minutes_per_unit'],
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function activateCurrency(Currency $currency): JsonResponse
    {
        $this->service->activateCurrency($currency);

        return response()->json($this->service->getStatePayload());
    }

    public function storeReward(Request $request): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'title' => ['required', 'string', 'max:80'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'daily_max_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ]);

        Reward::query()->create([
            'emoji' => $data['emoji'] ?: '🎁',
            'title' => $data['title'],
            'duration_minutes' => $data['duration_minutes'],
            'daily_max_minutes' => (int) ($data['daily_max_minutes'] ?? 0),
            'is_active' => true,
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function updateReward(Request $request, Reward $reward): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'title' => ['required', 'string', 'max:80'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'daily_max_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ]);

        $reward->update([
            'emoji' => $data['emoji'] ?: $reward->emoji,
            'title' => $data['title'],
            'duration_minutes' => $data['duration_minutes'],
            'daily_max_minutes' => (int) ($data['daily_max_minutes'] ?? 0),
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function toggleReward(Reward $reward): JsonResponse
    {
        $reward->update(['is_active' => !$reward->is_active]);

        return response()->json($this->service->getStatePayload());
    }

    public function destroyReward(Reward $reward): JsonResponse
    {
        $reward->delete();

        return response()->json($this->service->getStatePayload());
    }

    public function storeTask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'title' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:obligation,bonus'],
            'period' => ['required', 'in:morning,afternoon,evening,anytime'],
            'points' => ['required', 'numeric', 'min:0.5', 'max:100'],
        ]);

        Task::query()->create([
            'emoji' => $data['emoji'] ?: '⭐',
            'title' => $data['title'],
            'type' => $data['type'],
            'period' => $data['period'],
            'points' => $data['points'],
            'is_active' => true,
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function updateTask(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'title' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:obligation,bonus'],
            'period' => ['required', 'in:morning,afternoon,evening,anytime'],
            'points' => ['required', 'numeric', 'min:0.5', 'max:100'],
        ]);

        $task->update([
            'emoji' => $data['emoji'] ?: $task->emoji,
            'title' => $data['title'],
            'type' => $data['type'],
            'period' => $data['period'],
            'points' => $data['points'],
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function toggleTask(Task $task): JsonResponse
    {
        $task->update(['is_active' => !$task->is_active]);

        return response()->json($this->service->getStatePayload());
    }

    public function duplicateTask(Task $task): JsonResponse
    {
        Task::query()->create([
            'emoji' => $task->emoji,
            'title' => $task->title . ' (cópia)',
            'type' => $task->type,
            'period' => $task->period,
            'points' => $task->points,
            'is_active' => $task->is_active,
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function destroyTask(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json($this->service->getStatePayload());
    }

    public function storeInfraction(Request $request): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'title' => ['required', 'string', 'max:80'],
            'points_penalty' => ['required', 'numeric', 'min:0.5', 'max:100'],
        ]);

        Infraction::query()->create([
            'emoji' => $data['emoji'] ?: '⚠️',
            'title' => $data['title'],
            'points_penalty' => $data['points_penalty'],
            'is_active' => true,
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function updateInfraction(Request $request, Infraction $infraction): JsonResponse
    {
        $data = $request->validate([
            'emoji' => ['nullable', 'string', 'max:16'],
            'title' => ['required', 'string', 'max:80'],
            'points_penalty' => ['required', 'numeric', 'min:0.5', 'max:100'],
        ]);

        $infraction->update([
            'emoji' => $data['emoji'] ?: $infraction->emoji,
            'title' => $data['title'],
            'points_penalty' => $data['points_penalty'],
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function toggleInfraction(Infraction $infraction): JsonResponse
    {
        $infraction->update(['is_active' => !$infraction->is_active]);

        return response()->json($this->service->getStatePayload());
    }

    public function destroyInfraction(Infraction $infraction): JsonResponse
    {
        $infraction->delete();

        return response()->json($this->service->getStatePayload());
    }

    public function storeParent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => 'parent',
            'password' => Hash::make($data['password']),
        ]);

        return response()->json($this->service->getStatePayload());
    }

    public function updateChildName(Request $request): JsonResponse
    {
        $data = $request->validate([
            'child_name' => ['required', 'string', 'max:60'],
        ]);

        AppSetting::setValue('child_name', $data['child_name']);

        return response()->json($this->service->getStatePayload());
    }

    public function updateDailyMaxReward(Request $request): JsonResponse
    {
        $data = $request->validate([
            'daily_max_reward_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
        ]);

        $this->service->setDailyMaxRewardMinutes((int) $data['daily_max_reward_minutes']);

        return response()->json($this->service->getStatePayload());
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return response()->json(['message' => 'Senha atualizada com sucesso.']);
    }
}

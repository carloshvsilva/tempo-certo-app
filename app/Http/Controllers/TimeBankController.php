<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\Infraction;
use App\Models\Reward;
use App\Models\Task;
use App\Services\TimeBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class TimeBankController extends Controller
{
    public function __construct(private readonly TimeBankService $service)
    {
    }

    public function home(): View
    {
        return view('home', [
            'initialState' => $this->service->getStatePayload(),
        ]);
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
            'initialState' => $this->service->getStatePayload(),
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        $ledgerDate = $request->query('ledger_date');

        return response()->json($this->service->getStatePayload($ledgerDate));
    }

    public function childMarkTaskDone(Task $task): JsonResponse
    {
        $this->service->childMarkTaskDone($task);

        return response()->json($this->service->getStatePayload());
    }

    public function childRedeemReward(Reward $reward): JsonResponse
    {
        try {
            $this->service->childRedeemReward($reward);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->service->getStatePayload());
    }

    public function setSimulatedPeriod(Request $request): JsonResponse
    {
        $data = $request->validate([
            'period' => ['required', 'in:real,morning,afternoon,evening'],
        ]);

        $this->service->setSimulatedPeriod($data['period']);

        return response()->json($this->service->getStatePayload());
    }

    public function parentApproveTask(Task $task): JsonResponse
    {
        $this->service->parentApproveTask($task);

        return response()->json($this->service->getStatePayload());
    }

    public function parentToggleDismissTask(Task $task): JsonResponse
    {
        $this->service->parentToggleDismissTask($task);

        return response()->json($this->service->getStatePayload());
    }

    public function parentDismissPeriod(string $period): JsonResponse
    {
        try {
            $this->service->parentDismissPeriod($period);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->service->getStatePayload());
    }

    public function parentApplyInfraction(Infraction $infraction): JsonResponse
    {
        $this->service->parentApplyInfraction($infraction);

        return response()->json($this->service->getStatePayload());
    }

    public function parentManualAdjust(Request $request): JsonResponse
    {
        $data = $request->validate([
            'points' => ['required', 'numeric', 'min:0.5'],
            'sign' => ['required', 'in:1,-1'],
        ]);

        $this->service->parentManualAdjust((float) $data['points'], (int) $data['sign']);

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
        ]);

        Reward::query()->create([
            'emoji' => $data['emoji'] ?: '🎁',
            'title' => $data['title'],
            'duration_minutes' => $data['duration_minutes'],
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
        ]);

        $reward->update([
            'emoji' => $data['emoji'] ?: $reward->emoji,
            'title' => $data['title'],
            'duration_minutes' => $data['duration_minutes'],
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
}

<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskUser;
use App\Models\OfferwallTracking;
use App\Services\MonlixService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GlobalTaskController extends Controller
{
    public function redirectToOfferwall(
        Request $request,
        Task $task,
        MonlixService $monlixService
    ) {
        $user = Auth::user();

        if (
            $task->type !== 'offerwall' ||
            $task->status !== 'active'
        ) {
            abort(404);
        }

        $completedCount = TaskUser::where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->where('status', 'completed')
            ->count();

        if (
            $task->max_per_user &&
            $completedCount >= $task->max_per_user
        ) {
            return back()->withErrors([
                'task' => 'You have reached the maximum attempts for this offer.'
            ]);
        }

        $trackingId = 'off_' . Str::uuid()->getHex();

        OfferwallTracking::create([
            'tracking_id' => $trackingId,
            'user_id' => $user->id,
            'task_id' => $task->id,
            'network' => 'monlix',
            'expected_reward' => null,
            'status' => 'pending',
        ]);

        try {

            $url = $monlixService->buildOfferwallUrl(
                $user,
                $trackingId
            );

        } catch (\Throwable $e) {

            Log::error('Failed to build Monlix offerwall URL.', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'tracking_id' => $trackingId,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'task' => 'The offerwall is temporarily unavailable. Please try again later.'
            ]);
        }

        return redirect()->away($url);
    }
}
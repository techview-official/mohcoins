<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskSession;
use App\Models\TaskUser;
use App\Models\OfferwallTracking;
use App\Services\SettingService;
use App\Services\TaskRewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TaskController extends Controller
{
    protected $rewardService;

    public function __construct(TaskRewardService $rewardService)
    {
        $this->rewardService = $rewardService;
    }

    
    public function index()
{
    $user = Auth::user();

    /*
    |--------------------------------------------------------------------------
    | CPAlead Offerwall
    |--------------------------------------------------------------------------
    |
    | Offerwall مستقل از Task است و مستقیماً در tasks/index.blade.php
    | نمایش داده می‌شود.
    |
    */

    $offerwallUrl = null;

    $cpaleadConfig = SettingService::getOfferwallNetwork('cpalead');

    if (
        is_array($cpaleadConfig) &&
        !empty($cpaleadConfig['is_active']) &&
        !empty($cpaleadConfig['slug']) &&
        !empty($cpaleadConfig['secret'])
    ) {
        try {

            /*
            |--------------------------------------------------------------------------
            | پیدا کردن Tracking قبلی کاربر
            |--------------------------------------------------------------------------
            */

            $tracking = OfferwallTracking::where(
                'user_id',
                $user->id
            )
                ->where('network', 'cpalead')
                ->latest('id')
                ->first();

            /*
            |--------------------------------------------------------------------------
            | ساخت Tracking جدید
            |--------------------------------------------------------------------------
            */

            if (!$tracking) {

                $trackingId = 'off_' . Str::uuid()->getHex();

                $tracking = OfferwallTracking::create([
                    'tracking_id' => $trackingId,
                    'user_id' => $user->id,
                    'task_id' => null,
                    'network' => 'cpalead',
                    'expected_reward' => null,
                    'status' => 'pending',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | CPAlead Offerwall URL
            |--------------------------------------------------------------------------
            */

            $offerwallUrl =
                'https://www.fastrsrvr.com/wall/' .
                rawurlencode($cpaleadConfig['slug']) .
                '?' .
                http_build_query([
                    'subid' => $tracking->tracking_id,
                ]);

        } catch (\Throwable $e) {

            $offerwallUrl = null;

            Log::error(
                'Failed to initialize CPAlead offerwall.',
                [
                    'user_id' => $user->id,
                    'network' => 'cpalead',
                    'error' => $e->getMessage(),
                    'exception' => get_class($e),
                ]
            );
        }
    }

    return view(
        'tasks.index',
        compact(
            'user',
            'offerwallUrl'
        )
    );
}

    public function show(Task $task)
    {
        $user = Auth::user();

        if ($task->status !== 'active') {
            abort(404);
        }

        if ($task->type === 'offerwall') {
            return redirect()->route(
                'tasks.offerwall.redirect',
                $task
            );
        }

        $session = $user->taskSessions()
            ->where('task_id', $task->id)
            ->where('status', 'active')
            ->first();

        if (!$session) {
            return redirect()->route(
                'tasks.start',
                $task
            );
        }

        return view(
            'tasks.show',
            compact(
                'task',
                'session'
            )
        );
    }

    public function start(
        Request $request,
        Task $task
    ) {
        $user = Auth::user();

        if ($task->status !== 'active') {
            return back()->withErrors([
                'task' => 'This task is not active.',
            ]);
        }

        if ($task->type === 'offerwall') {
            return redirect()->route(
                'tasks.offerwall.redirect',
                $task
            );
        }

        $completedCount = $user->taskSubmissions()
            ->where('task_id', $task->id)
            ->where('status', 'completed')
            ->count();

        if (
            $task->max_per_user &&
            $completedCount >= $task->max_per_user
        ) {
            return back()->withErrors([
                'task' =>
                    'You have reached the maximum attempts for this task.',
            ]);
        }

        $session = TaskSession::create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'session_token' => Str::uuid(),
            'status' => 'active',
            'started_at' => now(),
        ]);

        return redirect()
            ->route('tasks.show', $task)
            ->with('session_token', $session->session_token)
            ->with(
                'success',
                'Task started successfully.'
            );
    }

    public function submit(
        Request $request,
        TaskSession $session
    ) {
        $user = Auth::user();

        if ($session->task?->type === 'offerwall') {
            return response()->json([
                'status' => 'error',
                'message' =>
                    'Offerwall tasks use the offerwall postback system.',
            ], 422);
        }

        if ($session->user_id !== $user->id) {
            abort(403, 'Unauthorized access.');
        }

        if ($session->status !== 'active') {
            return response()->json([
                'status' => 'error',
                'message' => 'This task session is no longer active.',
            ], 422);
        }

        $task = $session->task;

        if (!$task || $task->status !== 'active') {
            return response()->json([
                'status' => 'error',
                'message' => 'This task is no longer available.',
            ], 422);
        }

        $validated = $request->validate([
            'proof' => 'nullable|string|max:5000',
        ]);

        if ($task->min_watch_seconds > 0) {

            if (!$session->started_at) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid task session.',
                ], 422);
            }

            $elapsedSeconds = now()->diffInSeconds(
                $session->started_at
            );

            if ($elapsedSeconds < $task->min_watch_seconds) {
                return response()->json([
                    'status' => 'error',
                    'message' =>
                        'You have not completed the required time.',
                ], 422);
            }
        }

        try {

            $taskUser = $this->rewardService->completeTask(
                $task,
                $user,
                [
                    'proof' => $validated['proof'] ?? null,
                ]
            );

            $session->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' =>
                    'Congratulations! The reward has been added to your wallet.',
                'reward' => $taskUser->reward_earned,
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function create()
    {
        return view('admin.tasks.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'type' => 'required|string|in:video,click,offerwall,survey',
            'link' => 'required|string|max:500',
            'reward_amount' => 'required|numeric|min:0.01',
            'max_per_user' => 'required|integer|min:1',
            'daily_limit' => 'nullable|integer|min:1',
            'total_limit' => 'nullable|integer|min:1',
            'min_watch_seconds' => 'required|integer|min:0',
            'requires_proof' => 'boolean',
            'proof_guide' => 'nullable|string|max:1000',
        ]);

        $task = Task::create($validated);

        return redirect()
            ->route('admin.tasks.create')
            ->with(
                'success',
                'New task created successfully.'
            );
    }

    public function history()
    {
        // کد فعلی history شما بدون تغییر باقی می‌ماند.
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskSession;
use App\Models\TaskUser;
use App\Services\TaskRewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    protected $rewardService;

    public function __construct(TaskRewardService $rewardService)
    {
        $this->rewardService = $rewardService;
    }

    /**
     * Display a listing of active tasks for the user.
     */
    public function index()
    {
        $user = Auth::user();

        $tasks = Task::active()
            ->latest()
            ->get();

        $taskStatuses = [];

        foreach ($tasks as $task) {
            $completedCount = TaskUser::where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->where('status', 'completed')
                ->count();

            $hasActiveSession = TaskUser::where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->where('status', 'started')
                ->exists();

            /*
             * Monlix offerwall conversions are controlled by
             * the offerwall network and its postbacks.
             *
             * Therefore the generic max_per_user restriction
             * is not applied here to offerwall tasks.
             */
            $isMaxed = (
                $task->type !== 'offerwall' &&
                $task->max_per_user > 0 &&
                $completedCount >= $task->max_per_user
            );

            if ($isMaxed) {
                continue;
            }

            $taskStatuses[$task->id] = [
                'completedCount'   => $completedCount,
                'hasActiveSession' => $hasActiveSession,
                'isMaxed'          => false,
            ];
        }

        return view(
            'tasks.index',
            compact('tasks', 'taskStatuses', 'user')
        );
    }

    /**
     * Show the task detail page for performing the task.
     */
    public function show(Task $task)
    {
        $user = Auth::user();

        if ($task->status !== 'active') {
            abort(404);
        }

        /*
         * Offerwall tasks do not use TaskSession.
         *
         * The actual offerwall session is created by
         * GlobalTaskController::redirectToOfferwall()
         * using OfferwallTracking.
         */
        if ($task->type === 'offerwall') {
            return redirect()->route(
                'tasks.offerwall.redirect',
                $task
            );
        }

        /*
         * Existing flow for video/click/survey remains unchanged.
         */
        $session = $user->taskSessions()
            ->where('task_id', $task->id)
            ->where('status', 'active')
            ->first();

        if (!$session) {
            return redirect()->route('tasks.start', $task);
        }

        return view(
            'tasks.show',
            compact('task', 'session')
        );
    }

    /**
     * Start a new task session.
     */
    public function start(Request $request, Task $task)
    {
        $user = Auth::user();

        if ($task->status !== 'active') {
            return back()->withErrors([
                'task' => 'This task is not active.'
            ]);
        }

        /*
         * Offerwall tasks do not use TaskSession.
         */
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
                    'You have reached the maximum attempts for this task.'
            ]);
        }

        $session = TaskSession::create([
            'user_id'    => $user->id,
            'task_id'    => $task->id,
            'status'     => 'active',
            'started_at' => now(),
        ]);

        return redirect()
            ->route('tasks.show', $task)
            ->with('session_token', $session->session_token)
            ->with('success', 'Task started successfully.');
    }

    /**
     * Submit a completed task.
     */
    public function submit(Request $request, TaskSession $session)
    {
        $user = Auth::user();

        /*
         * Offerwall tasks should never reach this method.
         */
        if ($session->task?->type === 'offerwall') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Offerwall tasks use the offerwall postback system.'
            ], 422);
        }

        if ($session->user_id !== $user->id) {
            abort(403, 'Unauthorized access.');
        }

        if ($session->status !== 'active') {
            return response()->json([
                'status'  => 'error',
                'message' => 'This session has already ended.'
            ], 422);
        }

        $task = $session->task;

        if (!$task || $task->status !== 'active') {
            return response()->json([
                'status'  => 'error',
                'message' => 'The associated task is not available.'
            ], 422);
        }

        $validated = $request->validate([
            'proof_data' =>
                $task->requires_proof
                    ? 'required|string|max:5000'
                    : 'nullable|string|max:5000',

            'device_fingerprint' =>
                'nullable|string|max:255',

            'watch_seconds' =>
                'nullable|integer|min:0',
        ]);

        /*
         * Video task minimum watch time check.
         */
        if ($task->min_watch_seconds > 0) {
            $watched = $validated['watch_seconds'] ?? 0;

            if ($watched < $task->min_watch_seconds) {
                return response()->json([
                    'status'  => 'error',
                    'message' =>
                        "You must watch at least {$task->min_watch_seconds} seconds of the video."
                ], 422);
            }

            $session->update([
                'watch_seconds' => $watched
            ]);
        }

        try {
            $taskUser = $this->rewardService->completeTask(
                $task,
                $user,
                [
                    'proof_data' =>
                        $validated['proof_data'] ?? null,

                    'device_fingerprint' =>
                        $validated['device_fingerprint'] ?? null,

                    'task_session_id' =>
                        $session->id,
                ]
            );

            $session->update([
                'status'       => 'completed',
                'completed_at' => now(),
            ]);

            return response()->json([
                'status'  => 'success',
                'message' =>
                    'Congratulations! The reward has been added to your wallet.',
                'reward'  => $taskUser->reward_earned,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    // ====================== Admin Section ======================

    /**
     * Show the form for creating a new task (Admin).
     */
    public function create()
    {
        return view('admin.tasks.create');
    }

    /**
     * Store a newly created task (Admin).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'             => 'required|string|max:255',
            'description'       => 'nullable|string|max:2000',
            'type'              => 'required|string|in:video,click,offerwall,survey',
            'link'              => 'required|string|max:500',
            'reward_amount'     => 'required|numeric|min:0.01',
            'max_per_user'      => 'required|integer|min:1',
            'daily_limit'       => 'nullable|integer|min:1',
            'total_limit'       => 'nullable|integer|min:1',
            'min_watch_seconds' => 'required|integer|min:0',
            'requires_proof'    => 'boolean',
            'proof_guide'       => 'nullable|string|max:1000',
        ]);

        $task = Task::create($validated);

        return redirect()
            ->route('admin.tasks.create')
            ->with('success', 'New task created successfully.');
    }

    /**
     * Show the user's completed tasks history.
     */
    public function history()
    {
        $user = Auth::user();

        $completedTasks = TaskUser::where('user_id', $user->id)
            ->where('status', 'completed')
            ->with('task')
            ->latest('submitted_at')
            ->get();

        return view(
            'tasks.history',
            compact('completedTasks')
        );
    }
}
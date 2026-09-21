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

        $tasks = Task::active()->latest()->get();

        $taskStatuses = [];

        /*
        |--------------------------------------------------------------------------
        | Offerwall
        |--------------------------------------------------------------------------
        |
        | Offerwall مستقیماً در همین صفحه Tasks نمایش داده می‌شود.
        |
        | برای جلوگیری از ساخته‌شدن tracking_id جدید در هر refresh:
        |
        | 1. ابتدا tracking قبلی همان کاربر + task + network را پیدا می‌کنیم.
        | 2. اگر وجود داشت، همان tracking_id استفاده می‌شود.
        | 3. اگر وجود نداشت، tracking جدید ساخته می‌شود.
        |
        */

        $offerwallUrl = null;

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
             * Offerwall محدودیت max_per_user معمولی Taskها را ندارد.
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
                'completedCount' => $completedCount,
                'hasActiveSession' => $hasActiveSession,
                'isMaxed' => false,
            ];

            /*
            |--------------------------------------------------------------------------
            | Build Offerwall URL
            |--------------------------------------------------------------------------
            */

            if ($task->type === 'offerwall' && $offerwallUrl === null) {

                $network = null;
                $config = null;

                /*
                 * CPAlead
                 */
                $cpaleadConfig = SettingService::getOfferwallNetwork('cpalead');

                if (
                    is_array($cpaleadConfig) &&
                    !empty($cpaleadConfig['is_active']) &&
                    !empty($cpaleadConfig['slug']) &&
                    !empty($cpaleadConfig['secret'])
                ) {
                    $network = 'cpalead';
                    $config = $cpaleadConfig;
                }

                /*
                 * Monlix fallback
                 *
                 * فعلاً برای آینده نگه داشته شده است.
                 */
                if ($network === null) {

                    $monlixConfig = SettingService::getOfferwallNetwork('monlix');

                    if (
                        is_array($monlixConfig) &&
                        !empty($monlixConfig['is_active']) &&
                        !empty($monlixConfig['app_id']) &&
                        !empty($monlixConfig['secret'])
                    ) {
                        $network = 'monlix';
                        $config = $monlixConfig;
                    }
                }

                if ($network !== null && is_array($config)) {

                    try {

                        /*
                        |--------------------------------------------------------------------------
                        | پیدا کردن Tracking قبلی
                        |--------------------------------------------------------------------------
                        |
                        | اگر کاربر قبلاً برای همین Task و همین شبکه
                        | tracking ساخته باشد، همان را دوباره استفاده می‌کنیم.
                        |
                        | این باعث می‌شود با refresh صفحه، subid تغییر نکند.
                        |
                        */

                        $tracking = OfferwallTracking::where(
                            'user_id',
                            $user->id
                        )
                            ->where('task_id', $task->id)
                            ->where('network', $network)
                            ->latest('id')
                            ->first();

                        /*
                        |--------------------------------------------------------------------------
                        | ساخت Tracking جدید فقط در صورت نیاز
                        |--------------------------------------------------------------------------
                        */

                        if (!$tracking) {

                            $trackingId = 'off_' . Str::uuid()->getHex();

                            $tracking = OfferwallTracking::create([
                                'tracking_id' => $trackingId,
                                'user_id' => $user->id,
                                'task_id' => $task->id,
                                'network' => $network,
                                'expected_reward' => null,
                                'status' => 'pending',
                            ]);
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | استفاده از Tracking ID موجود
                        |--------------------------------------------------------------------------
                        */

                        $trackingId = $tracking->tracking_id;

                        /*
                        |--------------------------------------------------------------------------
                        | CPAlead URL
                        |--------------------------------------------------------------------------
                        */

                        if ($network === 'cpalead') {

                            $offerwallUrl =
                                'https://www.fastrsrvr.com/wall/' .
                                rawurlencode($config['slug']) .
                                '?' .
                                http_build_query([
                                    'subid' => $trackingId,
                                ]);

                        /*
                        |--------------------------------------------------------------------------
                        | Monlix URL
                        |--------------------------------------------------------------------------
                        */

                        } elseif ($network === 'monlix') {

                            $offerwallUrl =
                                'https://offers.monlix.com/?' .
                                http_build_query([
                                    'appid' => $config['app_id'],
                                    'userid' => $user->id,
                                    'subid' => $trackingId,
                                ]);
                        }

                    } catch (\Throwable $e) {

                        $offerwallUrl = null;

                        Log::error(
                            'Failed to initialize offerwall.',
                            [
                                'user_id' => $user->id,
                                'task_id' => $task->id,
                                'network' => $network,
                                'error' => $e->getMessage(),
                                'exception' => get_class($e),
                            ]
                        );
                    }
                }
            }
        }

        return view(
            'tasks.index',
            compact(
                'tasks',
                'taskStatuses',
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
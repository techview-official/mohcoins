<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskUser;
use App\Models\OfferwallTracking;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GlobalTaskController extends Controller
{
    public function redirectToOfferwall(
        Request $request,
        Task $task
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

        /*
        |--------------------------------------------------------------------------
        | Determine active offerwall network
        |--------------------------------------------------------------------------
        |
        | CPAlead is currently the primary network.
        | Monlix remains supported for future use.
        |
        */

        $network = null;
        $config = null;

        /*
        |--------------------------------------------------------------------------
        | CPAlead
        |--------------------------------------------------------------------------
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
        |--------------------------------------------------------------------------
        | Monlix fallback
        |--------------------------------------------------------------------------
        |
        | Kept for future use.
        |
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

        /*
        |--------------------------------------------------------------------------
        | No active offerwall
        |--------------------------------------------------------------------------
        */

        if ($network === null || !is_array($config)) {

            Log::warning('No active offerwall network is configured.', [
                'user_id' => $user->id,
                'task_id' => $task->id,
            ]);

            return back()->withErrors([
                'task' => 'The offerwall is temporarily unavailable. Please try again later.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Generate unique tracking ID
        |--------------------------------------------------------------------------
        |
        | This ID is sent to the offerwall as "subid".
        | The same ID is returned by the network in the postback.
        |
        */

        $trackingId = 'off_' . Str::uuid()->getHex();

        /*
        |--------------------------------------------------------------------------
        | Build offerwall URL
        |--------------------------------------------------------------------------
        */

        try {

            if ($network === 'cpalead') {

                $url = 'https://www.cpalead.com/wall/' .
                    rawurlencode($config['slug']) .
                    '?' .
                    http_build_query([
                        'subid' => $trackingId,
                    ]);

            } elseif ($network === 'monlix') {

                $url = 'https://offers.monlix.com/?' .
                    http_build_query([
                        'appid' => $config['app_id'],
                        'userid' => $user->id,
                        'subid' => $trackingId,
                    ]);

            } else {

                throw new \RuntimeException(
                    'Unsupported offerwall network.'
                );
            }

        } catch (\Throwable $e) {

            Log::error('Failed to build offerwall URL.', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'tracking_id' => $trackingId,
                'network' => $network,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'task' => 'The offerwall is temporarily unavailable. Please try again later.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Create tracking record
        |--------------------------------------------------------------------------
        |
        | The record is created only after the URL has been successfully built.
        |
        */

        try {

            OfferwallTracking::create([
                'tracking_id' => $trackingId,
                'user_id' => $user->id,
                'task_id' => $task->id,
                'network' => $network,
                'expected_reward' => null,
                'status' => 'pending',
            ]);

        } catch (\Throwable $e) {

            Log::error('Failed to create offerwall tracking.', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'tracking_id' => $trackingId,
                'network' => $network,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'task' => 'The offerwall is temporarily unavailable. Please try again later.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Redirect user to offerwall
        |--------------------------------------------------------------------------
        */

        return redirect()->away($url);
    }
}
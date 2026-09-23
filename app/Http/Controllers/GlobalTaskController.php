<?php

namespace App\Http\Controllers;

use App\Models\Task;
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

        /*
        |--------------------------------------------------------------------------
        | Determine active offerwall network
        |--------------------------------------------------------------------------
        |
        | CPAlead is currently the primary network.
        | Offerwall.GG is supported as a fallback.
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
        | Offerwall.GG fallback
        |--------------------------------------------------------------------------
        */

        if ($network === null) {

            $ggConfig = SettingService::getOfferwallNetwork('gg');

            if (
                is_array($ggConfig) &&
                !empty($ggConfig['is_active']) &&
                !empty($ggConfig['public_key']) &&
                !empty($ggConfig['secret'])
            ) {
                $network = 'gg';
                $config = $ggConfig;
            }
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
                'task' =>
                    'The offerwall is temporarily unavailable. Please try again later.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Find existing tracking
        |--------------------------------------------------------------------------
        |
        | Reuse the existing tracking ID for the same:
        |
        | user + task + network
        |
        | This prevents a new subid from being generated every time
        | the offerwall is opened.
        |
        */

        try {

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
            | Create tracking only when none exists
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

            $trackingId = $tracking->tracking_id;

        } catch (\Throwable $e) {

            Log::error('Failed to initialize offerwall tracking.', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'network' => $network,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
            ]);

            return back()->withErrors([
                'task' =>
                    'The offerwall is temporarily unavailable. Please try again later.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Build offerwall URL
        |--------------------------------------------------------------------------
        */

        try {

            if ($network === 'cpalead') {

                $url = 'https://www.fastrsrvr.com/wall/' .
                    rawurlencode($config['slug']) .
                    '?' .
                    http_build_query([
                        'subid' => $trackingId,
                    ]);

            } elseif ($network === 'gg') {

                /*
                |--------------------------------------------------------------------------
                | Offerwall.GG signed wall URL
                |--------------------------------------------------------------------------
                |
                | Offerwall.GG requires the signature to be generated from:
                |
                | appId=PUBLIC_KEY
                | userId=TRACKING_ID
                |
                | The parameters must be sorted before creating the
                | canonical query string.
                |
                | The signature itself is NOT included in the signed data.
                |
                */

                $signatureParams = [
                    'appId' => $config['public_key'],
                    'userId' => $trackingId,
                ];

                ksort($signatureParams);

                $signature = hash_hmac(
                    'sha256',
                    http_build_query($signatureParams),
                    $config['secret']
                );

                $url = 'https://offerwall.gg/wall/' .
                    rawurlencode($config['public_key']) .
                    '?' .
                    http_build_query([
                        'userId' => $trackingId,
                        'signature' => $signature,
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
                'task' =>
                    'The offerwall is temporarily unavailable. Please try again later.',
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
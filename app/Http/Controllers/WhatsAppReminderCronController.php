<?php

namespace App\Http\Controllers;

use Illuminate\Console\Command;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class WhatsAppReminderCronController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.vercel.cron_secret');

        if ($secret === '' || ! hash_equals($secret, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        if (Artisan::call('appointments:send-reminders') !== Command::SUCCESS) {
            return response()->json(['message' => 'Reminder delivery failed.'], 500);
        }

        return response()->json(['status' => 'ok']);
    }
}

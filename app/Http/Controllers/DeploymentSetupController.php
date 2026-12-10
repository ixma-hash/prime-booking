<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class DeploymentSetupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.vercel.setup_secret');

        if (! app()->environment('production') || $secret === '' || ! hash_equals($secret, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        try {
            $migrationStatus = Artisan::call('migrate', ['--force' => true]);
        } catch (QueryException $exception) {
            return response()->json([
                'message' => 'Database migrations failed.',
                'database_error' => $exception->getPrevious()?->getMessage(),
            ], 500);
        }

        if ($migrationStatus !== Command::SUCCESS) {
            return response()->json(['message' => 'Database migrations failed.'], 500);
        }

        if (! User::query()->where('role', User::ROLE_ADMIN)->exists()
            && Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\ProductionDatabaseSeeder',
                '--force' => true,
            ]) !== Command::SUCCESS) {
            return response()->json(['message' => 'Initial administrator setup failed.'], 500);
        }

        return response()->json(['status' => 'initialized']);
    }
}

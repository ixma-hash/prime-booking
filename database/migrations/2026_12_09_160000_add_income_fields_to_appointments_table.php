<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->decimal('income_amount', 10, 2)->nullable()->after('price');
            $table->dateTime('income_recorded_at')->nullable()->after('completed_at');
            $table->foreignId('income_recorded_by')->nullable()->after('income_recorded_at')->constrained('users')->nullOnDelete();
        });

        DB::table('appointments')
            ->where('status', 'completed')
            ->whereNull('income_recorded_at')
            ->update([
                'income_amount' => DB::raw('price'),
                'income_recorded_at' => DB::raw('COALESCE(completed_at, updated_at, created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('income_recorded_by');
            $table->dropColumn(['income_amount', 'income_recorded_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'onboarding_status')) {
            Schema::table('users', function (Blueprint $table): void {
                // Existing accounts remain NULL and are never forced into onboarding.
                $table->string('onboarding_status', 16)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'onboarding_status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('onboarding_status');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function(Blueprint $table) {
            $table->string('username',50)->unique();
            $table->enum('role',['admin','user'])->default('user')->index();
            $table->string('avatar_url',1024)->nullable();
            $table->string('bio',400)->nullable();
            $table->enum('profile_visibility',['private','public'])->default('private');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });
        // Kompatibel juga dengan skeleton Laravel tanpa migrasi 2FA bawaan.
        if(!Schema::hasColumn('users','two_factor_secret'))
            Schema::table('users',fn(Blueprint $t)=>$t->text('two_factor_secret')->nullable());
        if(!Schema::hasColumn('users','two_factor_recovery_codes'))
            Schema::table('users',fn(Blueprint $t)=>$t->text('two_factor_recovery_codes')->nullable());
        if(!Schema::hasColumn('users','two_factor_confirmed_at'))
            Schema::table('users',fn(Blueprint $t)=>$t->timestamp('two_factor_confirmed_at')->nullable());
    }
    public function down(): void
    {
        Schema::table('users',function(Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropColumn(['username','role','avatar_url','bio','profile_visibility','is_active','deleted_at']);
        });
    }
};

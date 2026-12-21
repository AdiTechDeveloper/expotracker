<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 60)->nullable()->unique()->after('name');
            $table->string('mobile', 20)->nullable()->after('email');
            $table->string('role', 20)->default('exhibitor')->index()->after('mobile');
            $table->unsignedBigInteger('exhibitor_id')->nullable()->index()->after('role');
            $table->boolean('is_active')->default(true)->after('exhibitor_id');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        // Users that existed before ExpoTrack get a username; they stay role=exhibitor
        // without an exhibitor, so they cannot log in until an admin sets them up.
        foreach (DB::table('users')->whereNull('username')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['username' => 'user'.$id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropIndex(['exhibitor_id']);
            $table->dropColumn(['username', 'mobile', 'role', 'exhibitor_id', 'is_active', 'must_change_password', 'last_login_at', 'last_login_ip']);
        });
    }
};

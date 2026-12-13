<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('google_id')->nullable()->unique()->after('email');
            $table->string('avatar', 2048)->nullable()->after('google_id');
            $table->unsignedInteger('login_count')->default(0)->after('remember_token');
            $table->timestamp('last_login_at')->nullable()->after('login_count');
            $table->timestamp('last_active_at')->nullable()->after('last_login_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn([
                'google_id',
                'avatar',
                'login_count',
                'last_login_at',
                'last_active_at',
            ]);
            $table->string('password')->nullable(false)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A JWT can't be revoked one by one, so signing an account out of every device records the moment: tokens issued
 * before it are refused (App\Http\Middleware\EnsureAccountCanUseToken).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->timestamp('tokens_invalidated_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('tokens_invalidated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('tokens_invalidated_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tokens_invalidated_at');
        });
    }
};

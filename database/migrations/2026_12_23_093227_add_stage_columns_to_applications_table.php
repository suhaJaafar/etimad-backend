<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When the application reached its current status, which tells how long it has been waiting, and the approver's
 * decision at the end of the process.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('status_changed_at')->nullable()->after('status');
            $table->foreignId('decided_by_admin_id')->nullable()->after('submitted_at')->constrained('admins')->nullOnDelete();
            $table->timestamp('decided_at')->nullable()->after('decided_by_admin_id');
            $table->text('decision_note')->nullable()->after('decided_at');

            $table->index(['status', 'status_changed_at']);
        });

        // The applications that already exist have been in their status since their last change, as far as we know.
        DB::table('applications')->update(['status_changed_at' => DB::raw('updated_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex(['status', 'status_changed_at']);
            $table->dropConstrainedForeignId('decided_by_admin_id');
            $table->dropColumn(['status_changed_at', 'decided_at', 'decision_note']);
        });
    }
};

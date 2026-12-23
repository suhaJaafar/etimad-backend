<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The site inspection of an application: when the staff set it and who goes, then the inspector's report, which is
 * a set of photos with an optional note and whether the inspector recommends approving.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('inspector_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('scheduled_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('scheduled_at')->index();
            $table->boolean('recommended')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};

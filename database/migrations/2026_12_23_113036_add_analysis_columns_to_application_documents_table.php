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
        Schema::table('application_documents', function (Blueprint $table) {
            $table->unsignedTinyInteger('analysis_status')->nullable()->after('reviewed_at');
            $table->unsignedTinyInteger('analysis_verdict')->nullable()->after('analysis_status');
            $table->json('analysis')->nullable()->after('analysis_verdict');
            $table->timestamp('analyzed_at')->nullable()->after('analysis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('application_documents', function (Blueprint $table) {
            $table->dropColumn(['analysis_status', 'analysis_verdict', 'analysis', 'analyzed_at']);
        });
    }
};

<?php

use App\ApplicationStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A company or an office applying to join. An applicant account has at most one; one the staff recorded may have none.
 * search_key is the name and owner in a spelling-proof form (App\Support\ArabicText), kept up to date by the model.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('type');
            $table->unsignedTinyInteger('source');
            $table->unsignedTinyInteger('status')->default(ApplicationStatusEnum::Draft->value)->index();
            $table->string('name');
            $table->string('owner_name');
            $table->string('phone', 20);
            $table->foreignId('governorate_id')->constrained();
            $table->string('address');
            $table->string('landmark')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->text('search_key');
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};

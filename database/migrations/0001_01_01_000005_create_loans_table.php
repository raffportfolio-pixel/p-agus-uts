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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('purpose', 200);
            $table->string('course_or_organization', 150)->nullable();
            $table->string('lecturer_or_pic', 120)->nullable();
            $table->timestamp('requested_at')->index();
            $table->date('planned_pickup_date')->index();
            $table->date('due_date')->index();
            $table->timestamp('actual_handover_at')->nullable();
            $table->timestamp('completed_return_at')->nullable();
            // Status transaksi: 'menunggu', 'disetujui', 'dipinjam', 'dikembalikan', 'ditolak', 'dibatalkan'
            $table->string('status', 30)->default('menunggu')->index();
            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('handed_over_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};


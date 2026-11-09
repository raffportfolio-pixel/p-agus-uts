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
        Schema::create('loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->string('condition_on_handover', 30)->nullable();
            $table->string('handover_notes', 255)->nullable();
            // Bernilai 1 saat unit sedang direservasi ('disetujui') atau dipinjam ('dipinjam') dan belum dikembalikan.
            // Bernilai NULL pada status lainnya. Di SQLite, UNIQUE(equipment_id, active_lock) menjamin
            // satu unit alat tidak pernah memiliki >1 reservasi/peminjaman aktif secara bersamaan.
            $table->unsignedTinyInteger('active_lock')->nullable();
            $table->timestamps();

            $table->unique(['loan_id', 'equipment_id'], 'loan_items_loan_equipment_unique');
            $table->unique(['equipment_id', 'active_lock'], 'loan_items_active_reservation_unique');
            $table->index('equipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_items');
    }
};


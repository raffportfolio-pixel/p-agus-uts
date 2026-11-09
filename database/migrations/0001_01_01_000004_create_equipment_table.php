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
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('inventory_code', 40)->unique();
            $table->string('name', 150)->index();
            $table->string('brand', 80)->nullable();
            $table->string('specifications', 255)->nullable();
            $table->string('location', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            // Kondisi fisik: 'baik', 'rusak_ringan', 'rusak_berat'
            $table->string('condition', 30)->default('baik')->index();
            // Status operasional: 'tersedia', 'direservasi', 'dipinjam', 'perawatan', 'nonaktif'
            $table->string('operational_status', 30)->default('tersedia')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['category_id', 'operational_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};


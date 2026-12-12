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
        Schema::create('item_claims', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id();
            $table->foreignId('item_id')->constrained('lost_found_items')->restrictOnDelete();
            $table->foreignId('claimant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('secret_proof_description');
            $table->string('ownership_proof_photo')->nullable();
            $table->enum('status', [
                'menunggu_verifikasi',
                'disetujui',
                'ditolak',
            ])->default('menunggu_verifikasi');
            $table->text('admin_verification_note')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['item_id', 'status']);
            $table->index(['claimant_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_claims');
    }
};

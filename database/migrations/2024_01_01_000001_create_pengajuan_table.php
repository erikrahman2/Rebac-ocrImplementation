<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengajuan')->unique(); // Auto-generated: PA-2024-00001
            $table->string('token')->unique()->index(); // 12-char random token
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('tracking_expires_at')->nullable();
            
            // Pasangan Data
            $table->string('nik_suami', 16);
            $table->string('nama_suami');
            $table->string('tempat_lahir_suami')->nullable();
            $table->date('tanggal_lahir_suami')->nullable();
            $table->text('alamat_suami')->nullable();
            $table->string('pekerjaan_suami')->nullable();
            $table->string('kewarganegaraan_suami')->default('WNI');
            
            $table->string('nik_istri', 16);
            $table->string('nama_istri');
            $table->string('tempat_lahir_istri')->nullable();
            $table->date('tanggal_lahir_istri')->nullable();
            $table->text('alamat_istri')->nullable();
            $table->string('pekerjaan_istri')->nullable();
            $table->string('kewarganegaraan_istri')->default('WNI');
            
            // Pernikahan Data
            $table->date('tanggal_nikah')->nullable();
            $table->string('tempat_nikah')->nullable();
            $table->string('nomor_surat_nikah')->nullable();
            $table->string('pa_penerbit')->nullable(); // PA yang menerbitkan surat nikah
            
            // Contact
            $table->string('phone_number', 20); // For WhatsApp
            $table->string('email')->nullable();
            
            // State Machine
            $table->string('state')->default('draft');
            $table->string('previous_state')->nullable();
            
            // Metadata
            $table->json('metadata')->nullable(); // Additional data
            $table->text('notes')->nullable(); // Admin notes
            $table->text('rejection_reason')->nullable();
            $table->text('revision_notes')->nullable();
            
            // Tracking
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users');
            $table->foreignId('reviewed_by_pa_user_id')->nullable()->constrained('users');
            $table->foreignId('validated_by_disdukcapil_user_id')->nullable()->constrained('users');
            
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('pa_reviewed_at')->nullable();
            $table->timestamp('disdukcapil_validated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            // Rate Limiting
            $table->string('submission_ip')->nullable();
            $table->string('submission_user_agent')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('nik_suami');
            $table->index('nik_istri');
            $table->index('phone_number');
            $table->index('state');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan');
    }
};

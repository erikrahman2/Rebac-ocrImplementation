<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akta_pernikahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            
            // Akta Identity
            $table->string('nomor_akta')->unique(); // AP-2024-00001
            $table->date('tanggal_terbit');
            $table->string('tempat_terbit');
            
            // PDF Generation
            $table->string('pdf_filename')->nullable();
            $table->string('pdf_path')->nullable();
            $table->unsignedBigInteger('pdf_size')->nullable();
            $table->string('pdf_hash')->nullable(); // SHA-256
            
            // QR Code
            $table->boolean('qr_enabled')->default(true);
            $table->string('qr_code_data')->nullable(); // URL or verification code
            $table->string('qr_image_path')->nullable();
            
            // Digital Signature (optional)
            $table->boolean('digitally_signed')->default(false);
            $table->string('signature_name')->nullable();
            $table->string('signature_title')->nullable();
            $table->string('signature_nip')->nullable();
            $table->text('signature_data')->nullable(); // Digital signature blob
            
            // Generation Info
            $table->foreignId('generated_by_user_id')->constrained('users');
            $table->timestamp('generated_at');
            $table->integer('generation_time_ms')->nullable();
            $table->integer('generation_attempt')->default(1);
            
            // Publication
            $table->boolean('published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users');
            
            // Download Tracking
            $table->integer('download_count')->default(0);
            $table->timestamp('first_downloaded_at')->nullable();
            $table->timestamp('last_downloaded_at')->nullable();
            
            // Validity
            $table->boolean('is_valid')->default(true);
            $table->text('invalidation_reason')->nullable();
            $table->timestamp('invalidated_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('nomor_akta');
            $table->index('tanggal_terbit');
            $table->index('published');
            $table->index('is_valid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akta_pernikahan');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ocr_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            
            // OCR Engine Info
            $table->string('engine')->default('tesseract'); // tesseract, google_vision, etc.
            $table->string('engine_version')->nullable();
            $table->string('language')->default('ind+eng');
            
            // Raw OCR Output
            $table->longText('raw_text')->nullable();
            $table->json('raw_data')->nullable(); // Complete engine response
            
            // Extracted Fields (dynamic based on document type)
            $table->json('extracted_fields')->nullable(); // { "nik": "value", "nama": "value", ... }
            $table->json('field_confidences')->nullable(); // { "nik": 95.5, "nama": 88.3, ... }
            $table->json('bounding_boxes')->nullable(); // Coordinates for each field
            
            // Overall Confidence
            $table->decimal('overall_confidence', 5, 2)->default(0); // 0-100
            $table->string('confidence_level')->default('low'); // OcrConfidence enum
            
            // Processing Info
            $table->boolean('preprocessing_applied')->default(false);
            $table->json('preprocessing_steps')->nullable(); // ['grayscale', 'sharpen', ...]
            $table->integer('processing_time_ms')->nullable();
            
            // Review Status
            $table->boolean('reviewed')->default(false);
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->json('manual_corrections')->nullable(); // Fields corrected by PA staff
            
            // Error Handling
            $table->boolean('has_errors')->default(false);
            $table->text('error_message')->nullable();
            $table->integer('attempt_number')->default(1);
            
            $table->timestamps();
            
            // Indexes
            $table->index('confidence_level');
            $table->index('reviewed');
            $table->index('has_errors');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocr_results');
    }
};

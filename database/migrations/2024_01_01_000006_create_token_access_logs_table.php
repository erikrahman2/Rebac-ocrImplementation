<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->string('token');
            
            // Access Info
            $table->string('action'); // view, download, edit
            $table->string('resource')->nullable(); // timeline, documents, akta
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            
            // Geolocation (optional)
            $table->string('country_code', 2)->nullable();
            $table->string('city')->nullable();
            
            // Phase
            $table->string('access_phase'); // input, tracking
            $table->boolean('is_valid_phase')->default(true);
            
            // Timestamp
            $table->timestamp('accessed_at');
            
            // Indexes
            $table->index('pengajuan_id');
            $table->index('token');
            $table->index('action');
            $table->index('accessed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_access_logs');
    }
};

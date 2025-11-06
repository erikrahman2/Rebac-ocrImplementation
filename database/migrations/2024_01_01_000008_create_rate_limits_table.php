<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_limits', function (Blueprint $table) {
            $table->id();
            $table->string('identifier'); // NIK, IP, token
            $table->string('type'); // submission, ocr, download
            $table->integer('hits')->default(1);
            $table->integer('max_hits');
            $table->timestamp('window_start');
            $table->timestamp('window_end');
            $table->timestamp('reset_at');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['identifier', 'type', 'window_start']);
            $table->index('reset_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_limits');
    }
};

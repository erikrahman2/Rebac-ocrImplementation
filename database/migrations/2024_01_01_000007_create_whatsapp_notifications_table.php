<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->nullable()->constrained('pengajuan')->cascadeOnDelete();
            
            // Recipient
            $table->string('phone_number', 20);
            
            // Message
            $table->string('type'); // token_delivery, status_update, akta_ready, etc.
            $table->text('message');
            $table->json('template_data')->nullable(); // Variables for template
            
            // Delivery Status
            $table->string('status')->default('pending'); // pending, sent, delivered, failed
            $table->string('provider')->default('fonnte'); // fonnte, wablas
            $table->string('provider_message_id')->nullable();
            $table->text('provider_response')->nullable();
            
            // Error Handling
            $table->integer('attempt_count')->default(0);
            $table->integer('max_attempts')->default(3);
            $table->text('error_message')->nullable();
            
            // Timestamps
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('phone_number');
            $table->index('type');
            $table->index('status');
            $table->index('scheduled_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_notifications');
    }
};

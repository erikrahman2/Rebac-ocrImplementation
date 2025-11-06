<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('state_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            
            // Transition Info
            $table->string('from_state')->nullable(); // null for initial state
            $table->string('to_state');
            $table->string('event'); // PengajuanEvent enum
            
            // Actor
            $table->string('actor_type')->default('system'); // system, user, guest
            $table->foreignId('actor_user_id')->nullable()->constrained('users');
            $table->string('actor_name')->nullable(); // For display
            
            // Metadata
            $table->json('metadata')->nullable(); // Context data for the transition
            $table->text('notes')->nullable(); // Reason, comments
            
            // Timestamp
            $table->timestamp('transitioned_at');
            
            // Indexes
            $table->index('pengajuan_id');
            $table->index('from_state');
            $table->index('to_state');
            $table->index('event');
            $table->index('transitioned_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('state_transitions');
    }
};

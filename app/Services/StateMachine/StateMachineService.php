<?php

namespace App\Services\StateMachine;

use App\Models\Pengajuan;
use App\Models\User;
use App\Models\StateTransition;
use App\Enums\PengajuanState;
use App\Enums\PengajuanEvent;
use App\Events\PengajuanStateChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StateMachineService
{
    /**
     * Define state transition rules
     * Format: [from_state => [event => to_state]]
     */
    private const TRANSITIONS = [
        PengajuanState::DRAFT->value => [
            PengajuanEvent::SUBMIT_FOR_OCR->value => PengajuanState::PENDING_OCR->value,
        ],
        PengajuanState::PENDING_OCR->value => [
            PengajuanEvent::START_OCR->value => PengajuanState::OCR_PROCESSING->value,
        ],
        PengajuanState::OCR_PROCESSING->value => [
            PengajuanEvent::COMPLETE_OCR->value => PengajuanState::OCR_COMPLETED->value,
            PengajuanEvent::FAIL_OCR->value => PengajuanState::OCR_FAILED->value,
        ],
        PengajuanState::OCR_FAILED->value => [
            PengajuanEvent::RETRY_OCR->value => PengajuanState::PENDING_OCR->value,
            PengajuanEvent::CANCEL->value => PengajuanState::CANCELLED->value,
        ],
        PengajuanState::OCR_COMPLETED->value => [
            PengajuanEvent::SUBMIT_TO_PA->value => PengajuanState::SUBMITTED_TO_PA->value,
        ],
        PengajuanState::SUBMITTED_TO_PA->value => [
            PengajuanEvent::PA_START_REVIEW->value => PengajuanState::PA_REVIEWING->value,
        ],
        PengajuanState::PA_REVIEWING->value => [
            PengajuanEvent::PA_APPROVE->value => PengajuanState::PA_APPROVED->value,
            PengajuanEvent::PA_REJECT->value => PengajuanState::PA_REJECTED->value,
            PengajuanEvent::PA_REQUEST_REVISION->value => PengajuanState::PA_REVISION_REQUESTED->value,
        ],
        PengajuanState::PA_REVISION_REQUESTED->value => [
            PengajuanEvent::RESUBMIT_AFTER_REVISION->value => PengajuanState::SUBMITTED_TO_PA->value,
            PengajuanEvent::CANCEL->value => PengajuanState::CANCELLED->value,
        ],
        PengajuanState::PA_APPROVED->value => [
            PengajuanEvent::SUBMIT_TO_DISDUKCAPIL->value => PengajuanState::SUBMITTED_TO_DISDUKCAPIL->value,
        ],
        PengajuanState::SUBMITTED_TO_DISDUKCAPIL->value => [
            PengajuanEvent::DISDUKCAPIL_START_VALIDATION->value => PengajuanState::DISDUKCAPIL_VALIDATING->value,
        ],
        PengajuanState::DISDUKCAPIL_VALIDATING->value => [
            PengajuanEvent::DISDUKCAPIL_APPROVE->value => PengajuanState::AKTA_GENERATING->value,
            PengajuanEvent::DISDUKCAPIL_REQUEST_REVISION->value => PengajuanState::PA_REVISION_REQUESTED->value,
        ],
        PengajuanState::AKTA_GENERATING->value => [
            PengajuanEvent::COMPLETE_AKTA_GENERATION->value => PengajuanState::AKTA_READY->value,
            PengajuanEvent::FAIL_AKTA_GENERATION->value => PengajuanState::DISDUKCAPIL_VALIDATING->value,
        ],
        PengajuanState::AKTA_READY->value => [
            PengajuanEvent::PUBLISH->value => PengajuanState::PUBLISHED->value,
        ],
        PengajuanState::PUBLISHED->value => [
            PengajuanEvent::COMPLETE->value => PengajuanState::COMPLETED->value,
        ],
        // Global transitions
        '*' => [
            PengajuanEvent::REJECT->value => PengajuanState::REJECTED->value,
            PengajuanEvent::CANCEL->value => PengajuanState::CANCELLED->value,
        ],
    ];

    /**
     * Check if a transition is allowed
     */
    public function canTransition(Pengajuan $pengajuan, string $event): bool
    {
        $currentState = $pengajuan->state->value;
        
        // Check specific state transitions
        if (isset(self::TRANSITIONS[$currentState][$event])) {
            return true;
        }
        
        // Check global transitions
        if (isset(self::TRANSITIONS['*'][$event])) {
            return true;
        }
        
        return false;
    }

    /**
     * Execute a state transition
     */
    public function transition(
        Pengajuan $pengajuan,
        string $event,
        ?User $actor = null,
        ?array $metadata = null,
        ?string $notes = null
    ): bool {
        if (!$this->canTransition($pengajuan, $event)) {
            Log::warning("Invalid transition attempted", [
                'pengajuan_id' => $pengajuan->id,
                'current_state' => $pengajuan->state->value,
                'event' => $event,
            ]);
            return false;
        }

        $fromState = $pengajuan->state;
        $toState = $this->getTargetState($pengajuan, $event);

        // Before transition hook
        $this->beforeTransition($pengajuan, $fromState, $toState, $event);

        DB::beginTransaction();
        try {
            // Update pengajuan state
            $pengajuan->previous_state = $fromState;
            $pengajuan->state = PengajuanState::from($toState);
            $pengajuan->save();

            // Record transition
            StateTransition::create([
                'pengajuan_id' => $pengajuan->id,
                'from_state' => $fromState->value,
                'to_state' => $toState,
                'event' => $event,
                'actor_type' => $actor ? 'user' : 'system',
                'actor_user_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'System',
                'metadata' => $metadata,
                'notes' => $notes,
                'transitioned_at' => now(),
            ]);

            // After transition hook
            $this->afterTransition($pengajuan, $fromState, PengajuanState::from($toState), $event);

            DB::commit();

            // Dispatch event
            event(new PengajuanStateChanged($pengajuan, $fromState, PengajuanState::from($toState), $event));

            Log::info("State transition successful", [
                'pengajuan_id' => $pengajuan->id,
                'from' => $fromState->value,
                'to' => $toState,
                'event' => $event,
            ]);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("State transition failed", [
                'pengajuan_id' => $pengajuan->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get the target state for a given event
     */
    private function getTargetState(Pengajuan $pengajuan, string $event): string
    {
        $currentState = $pengajuan->state->value;
        
        // Check specific state transitions first
        if (isset(self::TRANSITIONS[$currentState][$event])) {
            return self::TRANSITIONS[$currentState][$event];
        }
        
        // Check global transitions
        if (isset(self::TRANSITIONS['*'][$event])) {
            return self::TRANSITIONS['*'][$event];
        }
        
        throw new \Exception("No target state found for event: {$event}");
    }

    /**
     * Hook executed before transition
     */
    private function beforeTransition(
        Pengajuan $pengajuan,
        PengajuanState $from,
        string $to,
        string $event
    ): void {
        // Add custom logic before specific transitions
        // Example: validation, cleanup, etc.
    }

    /**
     * Hook executed after transition
     */
    private function afterTransition(
        Pengajuan $pengajuan,
        PengajuanState $from,
        PengajuanState $to,
        string $event
    ): void {
        // Update timestamps based on state
        match($to) {
            PengajuanState::SUBMITTED_TO_PA => $pengajuan->update(['submitted_at' => now()]),
            PengajuanState::PA_APPROVED => $pengajuan->update(['pa_reviewed_at' => now()]),
            PengajuanState::DISDUKCAPIL_VALIDATING => $pengajuan->update(['disdukcapil_validated_at' => now()]),
            PengajuanState::COMPLETED => $pengajuan->update(['completed_at' => now()]),
            default => null,
        };
    }
}

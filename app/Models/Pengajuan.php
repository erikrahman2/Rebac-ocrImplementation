<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\PengajuanState;
use App\Services\StateMachine\StateMachineService;

class Pengajuan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pengajuan';

    protected $fillable = [
        'nomor_pengajuan',
        'token',
        'token_expires_at',
        'tracking_expires_at',
        'nik_suami',
        'nama_suami',
        'tempat_lahir_suami',
        'tanggal_lahir_suami',
        'alamat_suami',
        'pekerjaan_suami',
        'kewarganegaraan_suami',
        'nik_istri',
        'nama_istri',
        'tempat_lahir_istri',
        'tanggal_lahir_istri',
        'alamat_istri',
        'pekerjaan_istri',
        'kewarganegaraan_istri',
        'tanggal_nikah',
        'tempat_nikah',
        'nomor_surat_nikah',
        'pa_penerbit',
        'phone_number',
        'email',
        'state',
        'previous_state',
        'metadata',
        'notes',
        'rejection_reason',
        'revision_notes',
        'submitted_by_user_id',
        'reviewed_by_pa_user_id',
        'validated_by_disdukcapil_user_id',
        'submitted_at',
        'pa_reviewed_at',
        'disdukcapil_validated_at',
        'completed_at',
        'submission_ip',
        'submission_user_agent',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'tracking_expires_at' => 'datetime',
        'tanggal_lahir_suami' => 'date',
        'tanggal_lahir_istri' => 'date',
        'tanggal_nikah' => 'date',
        'state' => PengajuanState::class,
        'previous_state' => PengajuanState::class,
        'metadata' => 'array',
        'submitted_at' => 'datetime',
        'pa_reviewed_at' => 'datetime',
        'disdukcapil_validated_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // Relationships
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function ocrResults(): HasMany
    {
        return $this->hasMany(OcrResult::class);
    }

    public function stateTransitions(): HasMany
    {
        return $this->hasMany(StateTransition::class)->orderBy('transitioned_at', 'desc');
    }

    public function aktaPernikahan(): HasOne
    {
        return $this->hasOne(AktaPernikahan::class);
    }

    public function tokenAccessLogs(): HasMany
    {
        return $this->hasMany(TokenAccessLog::class);
    }

    public function whatsappNotifications(): HasMany
    {
        return $this->hasMany(WhatsappNotification::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function reviewedByPA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_pa_user_id');
    }

    public function validatedByDisdukcapil(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by_disdukcapil_user_id');
    }

    // Scopes
    public function scopeByToken($query, string $token)
    {
        return $query->where('token', $token);
    }

    public function scopeByState($query, PengajuanState $state)
    {
        return $query->where('state', $state);
    }

    public function scopeInInputPhase($query)
    {
        return $query->where('token_expires_at', '>', now());
    }

    public function scopeInTrackingPhase($query)
    {
        return $query->where('tracking_expires_at', '>', now());
    }

    // Helper Methods
    public function isInInputPhase(): bool
    {
        return $this->token_expires_at && $this->token_expires_at->isFuture();
    }

    public function isInTrackingPhase(): bool
    {
        return $this->tracking_expires_at && $this->tracking_expires_at->isFuture();
    }

    public function isTokenValid(): bool
    {
        return $this->isInInputPhase() || $this->isInTrackingPhase();
    }

    public function canTransition(string $event): bool
    {
        return app(StateMachineService::class)->canTransition($this, $event);
    }

    public function transition(string $event, ?User $actor = null, ?array $metadata = null): bool
    {
        return app(StateMachineService::class)->transition($this, $event, $actor, $metadata);
    }

    public function getTimeline(): array
    {
        return $this->stateTransitions()
            ->with('actorUser')
            ->orderBy('transitioned_at', 'asc')
            ->get()
            ->toArray();
    }
}

<?php

namespace App\Enums;

enum PengajuanState: string
{
    case DRAFT = 'draft';
    case PENDING_OCR = 'pending_ocr';
    case OCR_PROCESSING = 'ocr_processing';
    case OCR_COMPLETED = 'ocr_completed';
    case OCR_FAILED = 'ocr_failed';
    case SUBMITTED_TO_PA = 'submitted_to_pa';
    case PA_REVIEWING = 'pa_reviewing';
    case PA_REVISION_REQUESTED = 'pa_revision_requested';
    case PA_APPROVED = 'pa_approved';
    case PA_REJECTED = 'pa_rejected';
    case SUBMITTED_TO_DISDUKCAPIL = 'submitted_to_disdukcapil';
    case DISDUKCAPIL_VALIDATING = 'disdukcapil_validating';
    case AKTA_GENERATING = 'akta_generating';
    case AKTA_READY = 'akta_ready';
    case PUBLISHED = 'published';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft',
            self::PENDING_OCR => 'Menunggu Pemrosesan OCR',
            self::OCR_PROCESSING => 'Sedang Memproses OCR',
            self::OCR_COMPLETED => 'OCR Selesai',
            self::OCR_FAILED => 'OCR Gagal',
            self::SUBMITTED_TO_PA => 'Diajukan ke PA',
            self::PA_REVIEWING => 'PA Sedang Meninjau',
            self::PA_REVISION_REQUESTED => 'PA Meminta Revisi',
            self::PA_APPROVED => 'Disetujui PA',
            self::PA_REJECTED => 'Ditolak PA',
            self::SUBMITTED_TO_DISDUKCAPIL => 'Diajukan ke Disdukcapil',
            self::DISDUKCAPIL_VALIDATING => 'Disdukcapil Sedang Memvalidasi',
            self::AKTA_GENERATING => 'Sedang Membuat Akta',
            self::AKTA_READY => 'Akta Siap',
            self::PUBLISHED => 'Dipublikasikan',
            self::REJECTED => 'Ditolak',
            self::CANCELLED => 'Dibatalkan',
            self::COMPLETED => 'Selesai',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::DRAFT, self::PENDING_OCR => 'gray',
            self::OCR_PROCESSING, self::PA_REVIEWING, self::DISDUKCAPIL_VALIDATING, self::AKTA_GENERATING => 'blue',
            self::OCR_COMPLETED, self::PA_APPROVED, self::AKTA_READY => 'green',
            self::PA_REVISION_REQUESTED => 'yellow',
            self::OCR_FAILED, self::PA_REJECTED, self::REJECTED => 'red',
            self::CANCELLED => 'orange',
            self::PUBLISHED, self::COMPLETED => 'emerald',
            default => 'gray',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::COMPLETED,
            self::REJECTED,
            self::CANCELLED,
        ]);
    }
}

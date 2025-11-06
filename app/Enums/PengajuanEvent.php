<?php

namespace App\Enums;

enum PengajuanEvent: string
{
    case CREATE_DRAFT = 'create_draft';
    case SUBMIT_FOR_OCR = 'submit_for_ocr';
    case START_OCR = 'start_ocr';
    case COMPLETE_OCR = 'complete_ocr';
    case FAIL_OCR = 'fail_ocr';
    case RETRY_OCR = 'retry_ocr';
    case SUBMIT_TO_PA = 'submit_to_pa';
    case PA_START_REVIEW = 'pa_start_review';
    case PA_REQUEST_REVISION = 'pa_request_revision';
    case PA_APPROVE = 'pa_approve';
    case PA_REJECT = 'pa_reject';
    case RESUBMIT_AFTER_REVISION = 'resubmit_after_revision';
    case SUBMIT_TO_DISDUKCAPIL = 'submit_to_disdukcapil';
    case DISDUKCAPIL_START_VALIDATION = 'disdukcapil_start_validation';
    case DISDUKCAPIL_REQUEST_REVISION = 'disdukcapil_request_revision';
    case DISDUKCAPIL_APPROVE = 'disdukcapil_approve';
    case START_AKTA_GENERATION = 'start_akta_generation';
    case COMPLETE_AKTA_GENERATION = 'complete_akta_generation';
    case FAIL_AKTA_GENERATION = 'fail_akta_generation';
    case PUBLISH = 'publish';
    case REJECT = 'reject';
    case CANCEL = 'cancel';
    case COMPLETE = 'complete';

    public function label(): string
    {
        return match($this) {
            self::CREATE_DRAFT => 'Buat Draft',
            self::SUBMIT_FOR_OCR => 'Kirim untuk OCR',
            self::START_OCR => 'Mulai OCR',
            self::COMPLETE_OCR => 'OCR Selesai',
            self::FAIL_OCR => 'OCR Gagal',
            self::RETRY_OCR => 'Ulangi OCR',
            self::SUBMIT_TO_PA => 'Kirim ke PA',
            self::PA_START_REVIEW => 'PA Mulai Tinjau',
            self::PA_REQUEST_REVISION => 'PA Minta Revisi',
            self::PA_APPROVE => 'PA Setujui',
            self::PA_REJECT => 'PA Tolak',
            self::RESUBMIT_AFTER_REVISION => 'Kirim Ulang Setelah Revisi',
            self::SUBMIT_TO_DISDUKCAPIL => 'Kirim ke Disdukcapil',
            self::DISDUKCAPIL_START_VALIDATION => 'Disdukcapil Mulai Validasi',
            self::DISDUKCAPIL_REQUEST_REVISION => 'Disdukcapil Minta Revisi',
            self::DISDUKCAPIL_APPROVE => 'Disdukcapil Setujui',
            self::START_AKTA_GENERATION => 'Mulai Buat Akta',
            self::COMPLETE_AKTA_GENERATION => 'Akta Selesai',
            self::FAIL_AKTA_GENERATION => 'Gagal Buat Akta',
            self::PUBLISH => 'Publikasikan',
            self::REJECT => 'Tolak',
            self::CANCEL => 'Batalkan',
            self::COMPLETE => 'Selesaikan',
        };
    }
}

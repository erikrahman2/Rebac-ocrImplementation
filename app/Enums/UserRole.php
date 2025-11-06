<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN = 'admin';
    case PA_MANAGEMENT = 'pa_management';
    case PA_ASSISTANT = 'pa_assistant';
    case DISDUKCAPIL_MANAGEMENT = 'disdukcapil_management';
    case DISDUKCAPIL_STAFF = 'disdukcapil_staff';

    public function label(): string
    {
        return match($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::PA_MANAGEMENT => 'PA Management',
            self::PA_ASSISTANT => 'PA Assistant',
            self::DISDUKCAPIL_MANAGEMENT => 'Disdukcapil Management',
            self::DISDUKCAPIL_STAFF => 'Disdukcapil Staff',
        };
    }

    public function permissions(): array
    {
        return match($this) {
            self::SUPER_ADMIN => ['*'],
            self::ADMIN => [
                'manage_users',
                'manage_content',
                'view_reports',
                'view_audit_logs',
            ],
            self::PA_MANAGEMENT => [
                'view_pengajuan',
                'review_pengajuan',
                'approve_pengajuan',
                'reject_pengajuan',
                'request_revision',
                'view_ocr_results',
                'edit_ocr_results',
            ],
            self::PA_ASSISTANT => [
                'view_pengajuan',
                'create_pengajuan',
                'view_ocr_results',
            ],
            self::DISDUKCAPIL_MANAGEMENT => [
                'view_pengajuan',
                'validate_pengajuan',
                'generate_akta',
                'publish_akta',
                'view_statistics',
            ],
            self::DISDUKCAPIL_STAFF => [
                'view_pengajuan',
                'validate_pengajuan',
            ],
        };
    }
}

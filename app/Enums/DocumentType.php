<?php

namespace App\Enums;

enum DocumentType: string
{
    case KTP_SUAMI = 'ktp_suami';
    case KTP_ISTRI = 'ktp_istri';
    case SURAT_NIKAH = 'surat_nikah';
    case AKTA_KELAHIRAN_SUAMI = 'akta_kelahiran_suami';
    case AKTA_KELAHIRAN_ISTRI = 'akta_kelahiran_istri';
    case KARTU_KELUARGA = 'kartu_keluarga';
    case SURAT_KETERANGAN_PA = 'surat_keterangan_pa';
    case OTHER = 'other';

    public function label(): string
    {
        return match($this) {
            self::KTP_SUAMI => 'KTP Suami',
            self::KTP_ISTRI => 'KTP Istri',
            self::SURAT_NIKAH => 'Surat Nikah',
            self::AKTA_KELAHIRAN_SUAMI => 'Akta Kelahiran Suami',
            self::AKTA_KELAHIRAN_ISTRI => 'Akta Kelahiran Istri',
            self::KARTU_KELUARGA => 'Kartu Keluarga',
            self::SURAT_KETERANGAN_PA => 'Surat Keterangan PA',
            self::OTHER => 'Lainnya',
        };
    }

    public function requiresOcr(): bool
    {
        return in_array($this, [
            self::KTP_SUAMI,
            self::KTP_ISTRI,
            self::SURAT_NIKAH,
            self::AKTA_KELAHIRAN_SUAMI,
            self::AKTA_KELAHIRAN_ISTRI,
        ]);
    }
}

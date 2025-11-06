# 🏛️ SIDALINMAS - Sistem Disdukcapil ReBAC dengan OCR Terintegrasi

> **Akselerasi Pelayanan Akta Pernikahan** - Digitalisasi workflow antara Pengadilan Agama dan Disdukcapil

## 📋 Overview

SIDALINMAS adalah sistem web untuk mempercepat penerbitan **Akta Pernikahan** melalui:
- ✅ **Token-based access** (no registration required)
- ✅ **OCR automation** (auto-extract data dari dokumen)
- ✅ **Multi-institution workflow** (PA → Disdukcapil)
- ✅ **Real-time tracking** via WhatsApp
- ✅ **ReBAC authorization** (granular permissions)

## 🚀 Quick Start

### Prerequisites
```bash
- PHP 8.2+
- MySQL 8.0
- Redis 7.0
- Composer 2.6+
- Node.js 20+
- Tesseract OCR 5.x
```

### Installation

```bash
# 1. Clone repository
git clone <repository-url> sidalinmas
cd sidalinmas

# 2. Install dependencies
composer install
npm install

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Setup database
php artisan migrate --seed

# 5. Install Tesseract OCR
# Ubuntu:
sudo apt-get install tesseract-ocr tesseract-ocr-ind

# 6. Start services
php artisan serve
php artisan queue:work
npm run dev
```

## 🏗️ Architecture

### Tech Stack
- **Backend**: Laravel 11 (PHP 8.2)
- **Database**: MySQL 8.0 + Redis 7.0
- **Frontend**: Blade + Tailwind CSS + Alpine.js
- **OCR**: Tesseract 5.x
- **Notifications**: WhatsApp API (Fonnte/Wablas)
- **Build**: Vite

### Core Modules

```
┌─────────────────────────────────────────────────────┐
│  1. Guest Submission (Token-based)                  │
│  2. OCR Processing Pipeline (Background)            │
│  3. PA Review System (Manual Verification)          │
│  4. ReBAC Authorization (Relationship-based)        │
│  5. State Machine Workflow (15 states)              │
│  6. Disdukcapil Dashboard (Akta Generation)         │
│  7. Token Tracking Portal (30-day access)           │
│  8. WhatsApp Integration (Notifications)            │
│  9. Admin CMS (Content Management)                  │
│ 10. Reporting & Analytics                           │
└─────────────────────────────────────────────────────┘
```

## 📂 Project Structure

```
sidalinmas/
├── app/
│   ├── Console/Commands/          # Artisan commands
│   ├── Enums/                     # State, Event, OCR enums
│   ├── Events/                    # Domain events
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Guest/            # Public submission
│   │   │   ├── PA/               # PA dashboards
│   │   │   ├── Disdukcapil/      # Disdukcapil dashboard
│   │   │   ├── Admin/            # CMS & user management
│   │   │   └── Tracking/         # Token tracking
│   │   ├── Middleware/           # ReBAC, rate limiting
│   │   └── Requests/             # Form validations
│   ├── Jobs/                     # Background jobs (OCR, notifications)
│   ├── Models/                   # Eloquent models
│   ├── Observers/                # Model events
│   ├── Policies/                 # ReBAC policies
│   ├── Services/
│   │   ├── OCR/                 # OCR engine & parsers
│   │   ├── ReBAC/               # Authorization logic
│   │   ├── StateMachine/        # Workflow engine
│   │   ├── WhatsApp/            # Notification service
│   │   ├── Akta/                # PDF generation
│   │   └── Token/               # Token management
│   └── View/Components/          # Blade components
├── database/
│   ├── migrations/               # Schema definitions
│   ├── seeders/                  # Sample data
│   └── factories/                # Test data generators
├── resources/
│   ├── views/
│   │   ├── guest/               # Public pages
│   │   ├── pa/                  # PA interfaces
│   │   ├── disdukcapil/         # Disdukcapil pages
│   │   ├── admin/               # CMS
│   │   ├── tracking/            # Tracking portal
│   │   └── components/          # Blade components
│   ├── css/                     # Tailwind styles
│   └── js/                      # Alpine.js components
├── routes/
│   ├── web.php                  # Web routes
│   ├── api.php                  # API routes (future)
│   └── console.php              # CLI commands
├── storage/
│   ├── app/
│   │   ├── uploads/             # Uploaded documents
│   │   ├── ocr_results/         # OCR outputs
│   │   └── akta/                # Generated PDFs
│   └── logs/                    # Application logs
├── tests/
│   ├── Feature/                 # Integration tests
│   └── Unit/                    # Unit tests
├── .env.example                 # Environment template
├── composer.json                # PHP dependencies
├── package.json                 # JS dependencies
└── vite.config.js              # Build configuration
```

## 🔄 Workflow

```
1. PASANGAN (Guest)
   ↓ Submit form + upload documents (no registration)
   ↓ Get token via WhatsApp (3-day input window)
   
2. OCR SYSTEM
   ↓ Auto-extract data from KTP, Surat Nikah
   ↓ Confidence scoring (High/Medium/Low)
   
3. PA STAFF
   ↓ Review OCR results
   ↓ Correct low-confidence fields
   ↓ Approve/Reject/Request Revision
   
4. DISDUKCAPIL
   ↓ Final validation
   ↓ Generate Akta PDF with QR code
   ↓ Publish for download
   
5. PASANGAN (Tracking)
   ↓ Track status via token (30-day window)
   ↓ Download Akta when ready
```

## 🔐 Security Features

- **ReBAC Authorization**: Relationship-based access control
- **Token-based Access**: No password management for citizens
- **Rate Limiting**: 3 submissions per NIK/24h
- **CSRF Protection**: Built-in Laravel protection
- **XSS Prevention**: Blade auto-escaping
- **SQL Injection**: Eloquent ORM
- **Audit Trail**: Complete action logging

## 🎯 Key Commands

```bash
# Development
php artisan serve              # Start dev server
php artisan queue:work         # Process background jobs
npm run dev                    # Watch assets

# Database
php artisan migrate:fresh --seed   # Reset database
php artisan db:seed --class=DemoDataSeeder

# OCR
php artisan ocr:process {pengajuan_id}     # Manual OCR
php artisan ocr:retry-failed               # Retry failed jobs

# Cleanup
php artisan tokens:expire      # Expire old tokens
php artisan cleanup:temp-files # Remove temp files

# Testing
php artisan test              # Run all tests
php artisan test --filter=OCR # Test specific feature
```

## 📊 State Machine

```
15 States:
  draft → pending_ocr → ocr_processing → ocr_completed →
  submitted_to_pa → pa_reviewing → pa_revision_requested →
  submitted_to_disdukcapil → disdukcapil_validating →
  akta_generating → akta_ready → published →
  rejected → cancelled → completed

25+ Transitions with guards and hooks
Real-time WhatsApp notifications on state changes
```

## 📱 WhatsApp Integration

```php
// Notifications sent:
- Token delivery (on submission)
- OCR completed (auto or manual)
- PA approval/rejection
- Revision requested
- Akta ready for download
- Token expiry warning (24h before)
```

## 🧪 Testing

```bash
# Run all tests
php artisan test

# With coverage
php artisan test --coverage

# Specific features
php artisan test --filter=TokenAccessTest
php artisan test --filter=OCRProcessingTest
php artisan test --filter=StateMachineTest
```

## 📦 Dependencies

### PHP Packages
```json
{
  "laravel/framework": "^11.0",
  "spatie/laravel-permission": "^6.0",
  "spatie/laravel-medialibrary": "^11.0",
  "spatie/laravel-activitylog": "^4.0",
  "intervention/image": "^3.0",
  "barryvdh/laravel-dompdf": "^2.0",
  "simplesoftwareio/simple-qrcode": "^4.0"
}
```

### JavaScript Packages
```json
{
  "tailwindcss": "^3.4",
  "alpinejs": "^3.13",
  "vite": "^5.0"
}
```

## 🚀 Deployment

### Production Checklist
- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false`
- [ ] Configure database credentials
- [ ] Set up Redis for cache & queues
- [ ] Install Tesseract OCR on server
- [ ] Configure WhatsApp API credentials
- [ ] Set up queue worker with Supervisor
- [ ] Configure cron for scheduled tasks
- [ ] Set up SSL certificate
- [ ] Configure backup strategy
- [ ] Enable OPcache for PHP
- [ ] Set up monitoring (logs, errors)

### Server Requirements
```
- Ubuntu 22.04 LTS
- Nginx 1.22+
- PHP 8.2+ (with extensions: gd, intl, zip, xml, mbstring)
- MySQL 8.0
- Redis 7.0
- Tesseract OCR 5.x
- Supervisor (queue management)
```

## 📝 License

Government Project - Pesisir Selatan Regency

## 👥 Contributors

- **Developer Team**: [Your Team]
- **Client**: Disdukcapil Pesisir Selatan
- **Partner**: Pengadilan Agama

## 📧 Contact

- **Email**: disdukcapil@pesisirselatankab.go.id
- **Website**: https://disdukcapil.pesisirselatankab.go.id
- **Support**: [Support contact]

---

**Built with ❤️ for better public services**
#   R e b a c - o c r I m p l e m e n t a t i o n  
 #   R e b a c - o c r I m p l e m e n t a t i o n  
 
# SIDALINMAS - Copilot Instructions

> **Sistem Disdukcapil ReBAC dengan OCR Terintegrasi** - AI Agent Guide for this Laravel-based government workflow system.

## 🎯 Project Context

This is a **token-based, multi-institution workflow system** for accelerating marriage certificate (`Akta Pernikahan`) issuance in Indonesia. The system coordinates between **Pengadilan Agama (PA)** and **Disdukcapil** using OCR automation, ReBAC authorization, and WhatsApp notifications.

**Key Architectural Principle**: No authentication for citizens—everything is token-based with dual-phase access (3-day input + 30-day tracking).

## 🏗️ Core Architecture Patterns

### 1. State Machine-Driven Workflow

**Location**: `app/Services/StateMachine/StateMachineService.php`

All `Pengajuan` (submission) records follow a strict **15-state state machine** with guarded transitions:

```php
// ALWAYS use the StateMachine service for state changes
$pengajuan->transition(PengajuanEvent::SUBMIT_TO_PA, $user, ['notes' => 'Approved']);

// NEVER manually update state field:
// ❌ $pengajuan->state = PengajuanState::PA_APPROVED; // WRONG!
```

**Critical States**:
- `draft` → User filling form
- `ocr_processing` → Background OCR job running
- `pa_reviewing` → PA staff reviewing OCR results
- `akta_generating` → PDF generation in queue
- `published` → Citizen can download

**When adding new states**: Update `PengajuanState` enum, `StateMachineService::TRANSITIONS`, and create migration for timeline tracking.

### 2. ReBAC Authorization System

**Location**: `app/Services/ReBAC/`

Access control is **relationship-based**, not role-based:

```php
// Token owner can view their own pengajuan in tracking phase
if ($pengajuan->isInTrackingPhase() && $token === $pengajuan->token) {
    // Allow access
}

// PA staff can review submissions assigned to their institution
if ($user->institution === 'PA' && $pengajuan->state->isReviewableByPA()) {
    // Allow review
}
```

**Key Relationships**:
- `token` → `pengajuan` (ownership during input/tracking phases)
- `user.institution` → `pengajuan` (institution-scoped access)
- `pengajuan.state` → `actions` (state-dependent permissions)

**Always check**:
1. Token validity (input vs tracking phase)
2. Institution match
3. Current state allows action
4. User role has permission

### 3. OCR Processing Pipeline

**Location**: `app/Services/OCR/`, `app/Jobs/ProcessOcrJob.php`

OCR is **always asynchronous** via queue:

```php
// Trigger OCR after document upload
ProcessOcrJob::dispatch($document);

// OCR Results have confidence scoring
if ($ocrResult->confidence_level === OcrConfidence::LOW) {
    // Flag for manual review by PA
}
```

**Document Types with OCR**:
- `KTP_SUAMI` / `KTP_ISTRI` → Extract NIK, nama, alamat, tanggal lahir
- `SURAT_NIKAH` → Extract nomor surat, tanggal nikah, PA penerbit
- `AKTA_KELAHIRAN_*` → Extract NIK, nama, tanggal lahir

**Confidence Thresholds**:
- `>80%` → HIGH (auto-fill, minimal review)
- `60-80%` → MEDIUM (highlight for review)
- `<60%` → LOW (require manual correction)

**Image Preprocessing** (before OCR):
1. Grayscale conversion
2. Contrast enhancement
3. Sharpening
4. Noise reduction

### 4. Token Lifecycle Management

**Location**: `app/Services/Token/TokenService.php`

Tokens have **dual-phase access**:

**Phase 1: Input Phase** (3 days)
- Can submit/edit data
- Upload documents
- Trigger OCR
- View real-time progress

**Phase 2: Tracking Phase** (30 days after submission)
- Read-only access
- View timeline
- Download akta (when ready)
- Cannot modify data

```php
// Always validate phase before allowing actions
if ($pengajuan->isInInputPhase() && request('action') === 'edit') {
    // Allow edit
} elseif ($pengajuan->isInTrackingPhase()) {
    // Read-only access
}
```

**Token Format**: 12-character alphanumeric (no ambiguous chars: 0, O, I, l)

### 5. WhatsApp Notification Strategy

**Location**: `app/Services/WhatsApp/WhatsappService.php`

All critical events send WhatsApp messages:

**Notification Types**:
1. **Token Delivery** (on submission) → Includes tracking URL
2. **OCR Completed** → Data extracted, review in progress
3. **PA Approval** → Forwarded to Disdukcapil
4. **Revision Requested** → What needs fixing
5. **Akta Ready** → Download link
6. **Token Expiry Warning** → 24h before expiration

```php
// Always queue notifications (don't block requests)
WhatsappNotificationJob::dispatch($pengajuan, 'akta_ready');
```

**Provider**: Configurable (`WHATSAPP_DRIVER=fonnte` or `wablas` in `.env`)

### 6. Background Job Architecture

**Critical Jobs** (all use Redis queue):

```php
// OCR Processing (can take 10-30 seconds per document)
ProcessOcrJob::dispatch($document)->onQueue('ocr');

// Akta PDF Generation (5-15 seconds)
GenerateAktaJob::dispatch($pengajuan)->onQueue('akta');

// WhatsApp Notifications (1-2 seconds, but external API)
WhatsappNotificationJob::dispatch($pengajuan, $type)->onQueue('notifications');

// Token Cleanup (scheduled daily via cron)
CleanupExpiredTokensJob::dispatch()->onQueue('maintenance');
```

**Never run these synchronously in controllers!**

## 📝 Development Guidelines

### Database Conventions

1. **Table Names**: Singular for main entities (`pengajuan`, not `pengajuans`)
2. **Foreign Keys**: Always `{entity}_id` (e.g., `pengajuan_id`, `user_id`)
3. **Timestamps**: Use Laravel's `timestamps()` + `softDeletes()` where applicable
4. **JSON Fields**: Use for dynamic data (`metadata`, `extracted_fields`, `field_confidences`)
5. **Indexes**: Always index foreign keys, enum fields (`state`, `type`), and date filters

### Controller Structure

```
app/Http/Controllers/
├── Guest/               # Public token-based access (no auth)
│   ├── SubmissionController.php
│   └── TrackingController.php
├── PA/
│   ├── AssistantController.php  # Help pasangan input data
│   └── ManagementController.php # Review OCR, approve/reject
├── Disdukcapil/
│   ├── ValidationController.php
│   └── AktaController.php
└── Admin/
    ├── CmsController.php
    └── UserController.php
```

### Validation Rules

**NIK Validation**:
```php
'nik_suami' => 'required|digits:16|unique:pengajuan,nik_suami',
'nik_istri' => 'required|digits:16|unique:pengajuan,nik_istri',
```

**Phone Number** (Indonesian format):
```php
'phone_number' => 'required|regex:/^(\+62|62|0)[0-9]{9,13}$/',
```

**Document Upload**:
```php
'document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240', // 10MB
```

### Blade Component Naming

Use **descriptive, context-aware names**:

```blade
<x-pengajuan.timeline :pengajuan="$pengajuan" />
<x-ocr.confidence-badge :level="$ocrResult->confidence_level" />
<x-state-badge :state="$pengajuan->state" />
<x-whatsapp-notification-status :notification="$notification" />
```

### Error Handling

**OCR Failures**:
```php
try {
    $result = $ocrService->process($document);
} catch (OcrException $e) {
    // Log error, increment retry count, notify admin
    Log::error('OCR failed', ['document_id' => $document->id, 'error' => $e->getMessage()]);
    $document->increment('ocr_retry_count');
    
    if ($document->ocr_retry_count >= 3) {
        // Flag for manual input
        $pengajuan->transition(PengajuanEvent::FAIL_OCR, null, [
            'error' => $e->getMessage()
        ]);
    }
}
```

**State Transition Failures**:
```php
if (!$pengajuan->transition(PengajuanEvent::PA_APPROVE, $user)) {
    return back()->with('error', 'Tidak dapat mengubah status pengajuan');
}
```

## 🚨 Common Pitfalls

### ❌ Don't Manually Update State
```php
// WRONG
$pengajuan->state = PengajuanState::PA_APPROVED;
$pengajuan->save();

// CORRECT
$pengajuan->transition(PengajuanEvent::PA_APPROVE, auth()->user());
```

### ❌ Don't Bypass Token Validation
```php
// WRONG - Direct access without phase check
$pengajuan = Pengajuan::where('token', $token)->first();
return view('tracking.show', compact('pengajuan'));

// CORRECT
$pengajuan = Pengajuan::byToken($token)->first();
if (!$pengajuan->isInTrackingPhase()) {
    abort(403, 'Token sudah kadaluarsa');
}
```

### ❌ Don't Run Heavy Tasks Synchronously
```php
// WRONG
$ocrResult = $ocrService->process($document); // Blocks request for 30s!

// CORRECT
ProcessOcrJob::dispatch($document);
return redirect()->back()->with('success', 'Dokumen sedang diproses');
```

### ❌ Don't Forget Rate Limiting
```php
// ALWAYS check submission rate limits
if ($rateLimiter->tooManyAttempts($nik, 3)) {
    return back()->with('error', 'Maksimal 3 pengajuan per 24 jam');
}
```

## 🧪 Testing Approach

### Feature Tests Priority

1. **State Machine Transitions** (critical path)
2. **Token Access Control** (security)
3. **OCR Confidence Scoring** (accuracy)
4. **Rate Limiting** (abuse prevention)
5. **WhatsApp Notification Queuing** (reliability)

### Test Data Factories

```php
Pengajuan::factory()
    ->withDocuments(['ktp_suami', 'ktp_istri', 'surat_nikah'])
    ->inState(PengajuanState::OCR_COMPLETED)
    ->create();
```

## 📚 Key Files Reference

**Must-read files for understanding the system**:

1. `app/Enums/PengajuanState.php` - All possible states
2. `app/Services/StateMachine/StateMachineService.php` - Transition logic
3. `app/Services/ReBAC/RebacService.php` - Authorization rules
4. `app/Services/OCR/TesseractOcrService.php` - OCR implementation
5. `database/migrations/*_create_pengajuan_table.php` - Core data model
6. `.env.example` - All configuration options

**Configuration**:
- OCR: `OCR_CONFIDENCE_THRESHOLD_HIGH=80`, `OCR_LANGUAGES=ind+eng`
- Tokens: `TOKEN_INPUT_PHASE_DAYS=3`, `TOKEN_TRACKING_PHASE_DAYS=30`
- Rate Limits: `RATE_LIMIT_SUBMISSIONS_PER_NIK=3`
- Queue: Use `redis` for all background jobs

## 🔄 Typical User Journeys

### Journey 1: Happy Path (Pasangan)
1. Visit website → Fill form → Upload KTP + Surat Nikah
2. Receive WhatsApp with token (3-day validity)
3. OCR auto-extracts data → PA reviews → Approves
4. Disdukcapil validates → Generates akta PDF
5. Receive WhatsApp → Download akta (30-day access)

### Journey 2: PA Assistant Helping Pasangan
1. PA staff creates submission on behalf of pasangan
2. Uploads documents → OCR processes
3. Reviews/corrects OCR results before submitting
4. Pasangan receives token for tracking

### Journey 3: Revision Requested
1. PA reviews OCR → Finds errors → Requests revision
2. Pasangan receives WhatsApp notification
3. If still in input phase → Can reupload documents
4. If expired → Must create new submission

## 🛠️ Command-Line Tools

```bash
# Process stuck OCR jobs
php artisan ocr:retry-failed

# Expire old tokens manually
php artisan tokens:expire

# Generate test pengajuan with realistic data
php artisan pengajuan:generate --count=50

# Check queue health
php artisan queue:work --once --queue=ocr,akta,notifications
```

## 🎨 UI/UX Patterns

- **State Colors**: Use `PengajuanState::color()` method for consistent badge colors
- **Confidence Indicators**: Green (high), Yellow (medium), Red (low) with percentage
- **Timeline**: Vertical, chronological, with actor names and timestamps
- **Mobile-First**: All forms must work on mobile browsers (Alpine.js + Tailwind)

## 🔐 Security Checklist

- [ ] Validate token phase before any action
- [ ] Check institution match for staff actions
- [ ] Rate limit all public endpoints
- [ ] Log all token access (for audit trail)
- [ ] Sanitize OCR results before display (XSS prevention)
- [ ] Verify file types server-side (don't trust MIME)
- [ ] Hash files to prevent duplicate uploads

---

**When in doubt**: Check existing state machine logic, follow ReBAC patterns, and always queue heavy operations.

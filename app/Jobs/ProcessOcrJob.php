<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\OcrResult;
use App\Services\OCR\TesseractOcrService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessOcrJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 120;
    public $backoff = [30, 60, 120];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Document $document
    ) {}

    /**
     * Execute the job.
     */
    public function handle(TesseractOcrService $ocrService): void
    {
        Log::info('Starting OCR processing', [
            'document_id' => $this->document->id,
            'type' => $this->document->type,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Mark document as processing
            $this->document->update([
                'ocr_processed' => false,
            ]);

            // Process OCR
            $result = $ocrService->process($this->document);

            // Mark document as processed
            $this->document->update([
                'ocr_processed' => true,
                'ocr_processed_at' => now(),
            ]);

            // Transition pengajuan state if all documents processed
            $this->checkAllDocumentsProcessed();

            Log::info('OCR processing completed', [
                'document_id' => $this->document->id,
                'confidence' => $result->overall_confidence,
            ]);

        } catch (\Exception $e) {
            $this->document->increment('ocr_retry_count');

            Log::error('OCR processing failed', [
                'document_id' => $this->document->id,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            // If max retries reached, create failed OCR result
            if ($this->attempts() >= $this->tries) {
                OcrResult::create([
                    'document_id' => $this->document->id,
                    'pengajuan_id' => $this->document->pengajuan_id,
                    'has_errors' => true,
                    'error_message' => $e->getMessage(),
                    'confidence_level' => 'failed',
                    'attempt_number' => $this->attempts(),
                ]);
            }

            throw $e;
        }
    }

    /**
     * Check if all documents are processed and transition state
     */
    private function checkAllDocumentsProcessed(): void
    {
        $pengajuan = $this->document->pengajuan;
        
        $allProcessed = $pengajuan->documents()
            ->where('requires_ocr', true)
            ->where('ocr_processed', false)
            ->count() === 0;

        if ($allProcessed) {
            $pengajuan->transition('complete_ocr', null, [
                'total_documents' => $pengajuan->documents()->count(),
            ]);
        }
    }
}

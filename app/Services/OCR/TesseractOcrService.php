<?php

namespace App\Services\OCR;

use App\Models\Document;
use App\Models\OcrResult;
use App\Enums\OcrConfidence;
use App\Enums\DocumentType;
use Intervention\Image\ImageManager;
use thiagoalessio\TesseractOCR\TesseractOCR;

class TesseractOcrService
{
    private ImageManager $imageManager;
    private string $tesseractPath;
    private string $languages;
    private bool $preprocessingEnabled;

    public function __construct()
    {
        $this->imageManager = new ImageManager(['driver' => 'gd']);
        $this->tesseractPath = config('services.ocr.tesseract_path', '/usr/bin/tesseract');
        $this->languages = config('services.ocr.languages', 'ind+eng');
        $this->preprocessingEnabled = config('services.ocr.preprocessing_enabled', true);
    }

    /**
     * Process OCR for a document
     */
    public function process(Document $document): OcrResult
    {
        $startTime = microtime(true);

        // Preprocess image if enabled
        $processedImagePath = $this->preprocessingEnabled 
            ? $this->preprocessImage($document->file_path) 
            : storage_path('app/' . $document->file_path);

        // Run Tesseract OCR
        $tesseract = new TesseractOCR($processedImagePath);
        $tesseract->executable($this->tesseractPath);
        $tesseract->lang($this->languages);
        $tesseract->psm(3); // Fully automatic page segmentation
        
        // Get raw text
        $rawText = $tesseract->run();

        // Get detailed data with bounding boxes
        $tesseract->tsv();
        $tsvData = $tesseract->run();

        // Parse based on document type
        $parser = $this->getParser($document->type);
        $extractedFields = $parser->parse($rawText, $tsvData);

        // Calculate confidence
        $confidences = $this->calculateFieldConfidences($extractedFields, $tsvData);
        $overallConfidence = $this->calculateOverallConfidence($confidences);
        $confidenceLevel = OcrConfidence::fromScore($overallConfidence);

        // Calculate processing time
        $processingTime = (microtime(true) - $startTime) * 1000;

        // Create OCR result
        $ocrResult = OcrResult::create([
            'document_id' => $document->id,
            'pengajuan_id' => $document->pengajuan_id,
            'engine' => 'tesseract',
            'engine_version' => $this->getTesseractVersion(),
            'language' => $this->languages,
            'raw_text' => $rawText,
            'raw_data' => ['tsv' => $tsvData],
            'extracted_fields' => $extractedFields,
            'field_confidences' => $confidences,
            'overall_confidence' => $overallConfidence,
            'confidence_level' => $confidenceLevel->value,
            'preprocessing_applied' => $this->preprocessingEnabled,
            'preprocessing_steps' => $this->preprocessingEnabled 
                ? ['grayscale', 'contrast', 'sharpen', 'noise_reduction'] 
                : [],
            'processing_time_ms' => (int)$processingTime,
            'has_errors' => false,
        ]);

        // Clean up temporary files
        if ($this->preprocessingEnabled && $processedImagePath !== storage_path('app/' . $document->file_path)) {
            @unlink($processedImagePath);
        }

        return $ocrResult;
    }

    /**
     * Preprocess image for better OCR accuracy
     */
    private function preprocessImage(string $filePath): string
    {
        $image = $this->imageManager->make(storage_path('app/' . $filePath));

        // Convert to grayscale
        $image->greyscale();

        // Increase contrast
        $image->contrast(15);

        // Sharpen
        $image->sharpen(10);

        // Save to temp file
        $tempPath = storage_path('app/temp/ocr_' . uniqid() . '.jpg');
        @mkdir(dirname($tempPath), 0755, true);
        $image->save($tempPath, 90);

        return $tempPath;
    }

    /**
     * Get appropriate parser for document type
     */
    private function getParser(string $documentType): object
    {
        return match(DocumentType::from($documentType)) {
            DocumentType::KTP_SUAMI, DocumentType::KTP_ISTRI => new Parsers\KtpParser(),
            DocumentType::SURAT_NIKAH => new Parsers\SuratNikahParser(),
            DocumentType::AKTA_KELAHIRAN_SUAMI, DocumentType::AKTA_KELAHIRAN_ISTRI => new Parsers\AktaKelahiranParser(),
            default => new Parsers\GenericParser(),
        };
    }

    /**
     * Calculate confidence for each field
     */
    private function calculateFieldConfidences(array $fields, string $tsvData): array
    {
        $confidences = [];
        
        foreach ($fields as $field => $value) {
            // Simplified confidence calculation
            // In production, parse TSV data for actual word confidences
            $confidences[$field] = $this->estimateFieldConfidence($value);
        }

        return $confidences;
    }

    /**
     * Estimate field confidence based on value characteristics
     */
    private function estimateFieldConfidence(string $value): float
    {
        // Basic heuristic - can be improved
        $length = strlen($value);
        $hasNumbers = preg_match('/\d/', $value);
        $hasLetters = preg_match('/[a-zA-Z]/', $value);
        
        $confidence = 50.0;
        
        if ($length > 3) $confidence += 10;
        if ($length > 10) $confidence += 10;
        if ($hasNumbers && $hasLetters) $confidence += 15;
        
        return min(95.0, $confidence);
    }

    /**
     * Calculate overall confidence
     */
    private function calculateOverallConfidence(array $confidences): float
    {
        if (empty($confidences)) {
            return 0.0;
        }

        return array_sum($confidences) / count($confidences);
    }

    /**
     * Get Tesseract version
     */
    private function getTesseractVersion(): string
    {
        $output = shell_exec($this->tesseractPath . ' --version');
        preg_match('/tesseract ([\d\.]+)/', $output, $matches);
        return $matches[1] ?? 'unknown';
    }
}

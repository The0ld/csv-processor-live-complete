<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Spatie\SimpleExcel\SimpleExcelReader;
use Exception;

class CsvProcessJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300;
    public $backoff = [30, 60, 120];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $filePath
    )
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $relativePath = 'csv_uploads/' . $this->filePath;
        $fullPath = Storage::path($relativePath);

        try {
            if (!file_exists($fullPath)) {
                throw new Exception("CSV file not found: {$fullPath}");
            }

            Log::info("Starting CSV processing", ['file' => $this->filePath]);

            $chunkCount = 0;
            SimpleExcelReader::create($fullPath)
                ->useDelimiter(';')
                ->useHeaders(['id', 'name', 'brand', 'score', 'probability'])
                ->getRows()
                ->chunk(1000)
                ->each(function ($chunk) use (&$chunkCount) {
                    $chunkCount++;
                    ChunkProcessJob::dispatch($chunk, $this->filePath, $chunkCount);
                });

            Log::info("CSV processing completed", [
                'file' => $this->filePath,
                'chunks_created' => $chunkCount
            ]);

        } catch (Exception $e) {
            Log::error("CSV processing failed", [
                'file' => $this->filePath,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        } finally {
            if (file_exists($fullPath)) {
                unlink($fullPath);
                Log::info("Cleaned up file", ['file' => $fullPath]);
            }
        }
    }

    /**
     * Handle job failure
     */
    public function failed(?Exception $exception): void
    {
        Log::error("CSV processing job failed permanently", [
            'file' => $this->filePath,
            'error' => $exception?->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}

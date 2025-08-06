<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class ChunkProcessJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $uniqueFor = 3600;
    public $tries = 3;
    public $timeout = 120;
    public $backoff = [10, 30, 60];
    public $pattern = '/([+-]?\d+(?:[.,]\d+)?)/';

    /**
     * Create a new job instance.
     */
    public function __construct(
        public $chunk,
        public string $fileName = '',
        public int $chunkNumber = 0
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info("Processing chunk", [
                'file' => $this->fileName,
                'chunk' => $this->chunkNumber,
                'rows' => $this->chunk->count()
            ]);

            $batchData = [];

            $this->chunk->each(function (array $row) use (&$batchData) {
                $matches = [];
                preg_match_all($this->pattern, $row['name'], $matches);

                $coefficientStr = $matches[0][0] ?? '1';
                $coefficientStr = str_replace(',', '.', $coefficientStr);
                $coefficient = (float) $coefficientStr;

                $batchData[] = [
                    'name' => $row['name'],
                    'brand' => $row['brand'],
                    'score' => $row['score'],
                    'probability' => $row['score'] * $coefficient
                ];
            });

            if (!empty($batchData)) {
                DB::table('csv_processed')->upsert(
                    $batchData,
                    ['name', 'brand'],
                    ['score', 'probability', 'updated_at']
                );
            }

            Log::info("Chunk processed successfully", [
                'file' => $this->fileName,
                'chunk' => $this->chunkNumber,
                'records_processed' => count($batchData)
            ]);

        } catch (Exception $e) {
            Log::error("Chunk processing failed", [
                'file' => $this->fileName,
                'chunk' => $this->chunkNumber,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    public function uniqueId(): string
    {
        return md5($this->fileName . '_chunk_' . $this->chunkNumber);
    }

    /**
     * Handle job failure
     */
    public function failed(?Exception $exception): void
    {
        Log::error("Chunk processing job failed permanently", [
            'file' => $this->fileName,
            'chunk' => $this->chunkNumber,
            'error' => $exception?->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportRequest;
use App\Jobs\CsvProcessJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CsvController extends Controller
{
    public function __construct(
    ) {}

    /**
     * Upload and process CSV file
     *
     * @param ImportRequest $request
     * @return JsonResponse
     */
    public function upload(ImportRequest $request): JsonResponse
    {
        try {
            /** @var UploadedFile $file */
            $file = $request->file('csv_file');

            if (!$file->isValid()) {
                return $this->error(message: 'Invalid file upload', statusCode: 400);
            }

            // Generate filename
            $filename = 'import_' . Carbon::now()->format('YmdHis') . '_' . uniqid() . '.csv';

            // Store the uploaded file
            $path = $file->storeAs('csv_uploads', $filename);

            if (!$path || !Storage::exists($path)) {
                return $this->error(message: 'Failed to store file');
            }

            // Dispatch the CSV processing job
            CsvProcessJob::dispatch($filename);

            return $this->success(message: 'CSV file uploaded and processing started');

        } catch (Exception $e) {
            Log::error($e->getMessage());
            return $this->error(message: 'Upload failed');
        }
    }
}

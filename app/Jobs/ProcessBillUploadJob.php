<?php

namespace App\Jobs;

use App\Enums\UploadStatus;
use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessBillUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Upload $upload
    ) {}

    /**
     * Execute the job.
     *
     * This is the critical hook for your FastAPI AI service integration.
     * For now, it simulates processing with a placeholder.
     */
    public function handle(): void
    {
        try {
            // Update status to Processing
            $this->upload->update(['status' => UploadStatus::Processing]);

            Log::info("Processing upload: {$this->upload->id}");

            // ========================================
            // PLACEHOLDER FOR AI PROCESSING
            // ========================================
            // In production, you would:
            // 1. Get the file from S3: Storage::disk('s3')->get($this->upload->storage_path)
            // 2. Call your FastAPI service with the file
            // 3. Receive structured data (vendor, date, line items, etc.)
            // 4. Create a Bill from the response
            // 5. Link the upload to the bill
            //
            // Example:
            // $fileContent = Storage::disk('s3')->get($this->upload->storage_path);
            // $response = Http::post('https://your-fastapi-service.com/process', [
            //     'file' => base64_encode($fileContent),
            //     'business_id' => $this->upload->business_id,
            // ]);
            //
            // $processedData = $response->json();
            // ========================================

            // Simulate AI processing delay
            sleep(5);

            // For now, mark as failed with dummy data
            // In production, this would be Completed with real data
            $this->upload->update([
                'status' => UploadStatus::Failed,
                'processed_data' => [
                    'message' => 'AI processing not yet implemented',
                    'note' => 'This is where the FastAPI integration will go',
                ],
            ]);

            Log::info("Upload processing completed: {$this->upload->id}");

        } catch (\Exception $e) {
            Log::error("Upload processing failed: {$this->upload->id} - " . $e->getMessage());

            $this->upload->update([
                'status' => UploadStatus::Failed,
                'processed_data' => [
                    'error' => $e->getMessage(),
                ],
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Job failed for upload: {$this->upload->id} - " . $exception->getMessage());

        $this->upload->update([
            'status' => UploadStatus::Failed,
            'processed_data' => [
                'error' => $exception->getMessage(),
            ],
        ]);
    }
}

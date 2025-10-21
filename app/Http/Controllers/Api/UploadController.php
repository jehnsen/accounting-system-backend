<?php

namespace App\Http\Controllers\Api;

use App\Enums\UploadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Upload\UploadBillRequest;
use App\Http\Resources\UploadResource;
use App\Jobs\ProcessBillUploadJob;
use App\Models\Upload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    /**
     * Upload a bill document for AI processing.
     */
    public function uploadBill(UploadBillRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $businessId = $request->current_business_id;

        // Generate storage path
        $path = Storage::disk('s3')->put(
            "business_{$businessId}/uploads",
            $file
        );

        // Create upload record
        $upload = Upload::create([
            'business_id' => $businessId,
            'user_id' => $request->user()->id,
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'status' => UploadStatus::Pending,
        ]);

        // Dispatch job to process the upload
        ProcessBillUploadJob::dispatch($upload);

        return response()->json([
            'message' => 'File uploaded successfully and queued for processing',
            'data' => new UploadResource($upload)
        ], 201);
    }

    /**
     * Get upload status.
     */
    public function show(Request $request, Upload $upload): JsonResponse
    {
        if ($upload->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'data' => new UploadResource($upload)
        ]);
    }

    /**
     * List all uploads for the business.
     */
    public function index(Request $request): JsonResponse
    {
        $uploads = Upload::where('business_id', $request->current_business_id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'data' => UploadResource::collection($uploads->items()),
            'meta' => [
                'current_page' => $uploads->currentPage(),
                'last_page' => $uploads->lastPage(),
                'per_page' => $uploads->perPage(),
                'total' => $uploads->total(),
            ],
        ]);
    }
}

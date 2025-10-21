<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UploadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'user_id' => $this->user_id,
            'original_filename' => $this->original_filename,
            'storage_path' => $this->storage_path,
            'status' => $this->status,
            'processed_data' => $this->processed_data,
            'related_model_type' => $this->related_model_type,
            'related_model_id' => $this->related_model_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

namespace App\Models;

use App\Enums\UploadStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Upload extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'original_filename',
        'storage_path',
        'status',
        'processed_data',
        'related_model_type',
        'related_model_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => UploadStatus::class,
            'processed_data' => 'array',
        ];
    }

    /**
     * Get the business that owns the upload.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the user who created the upload.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the related model (polymorphic).
     */
    public function relatedModel(): MorphTo
    {
        return $this->morphTo();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['activity_id', 'type', 'title', 'file_path', 'file_size', 'uploaded_by'])]
class ActivityDocument extends Model
{
    /** @use HasFactory<\Database\Factories\ActivityDocumentFactory> */
    use HasFactory;

    /**
     * User yang mengunggah dokumen ini.
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Kegiatan pemilik dokumen ini.
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'action', 'module', 'description', 'ip_address'])]
class ActivityLog extends Model
{
    /** @use HasFactory<\Database\Factories\ActivityLogFactory> */
    use HasFactory;

    /**
     * Tabel ini hanya memiliki created_at (tanpa updated_at).
     */
    public const UPDATED_AT = null;

    /**
     * User pelaku aktivitas (null jika login gagal).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

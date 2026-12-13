<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['transaction_id', 'user_id', 'action', 'old_data', 'new_data', 'note'])]
class TransactionLog extends Model
{
    /** @use HasFactory<\Database\Factories\TransactionLogFactory> */
    use HasFactory;

    /**
     * Tabel ini hanya memiliki created_at (tanpa updated_at).
     */
    public const UPDATED_AT = null;

    /**
     * Cast atribut.
     */
    protected function casts(): array
    {
        return [
            'old_data' => 'array',
            'new_data' => 'array',
        ];
    }

    /**
     * Transaksi yang dicatat.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * User yang melakukan perubahan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

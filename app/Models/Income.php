<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money a student received (allowance, gift, part-time pay...). */
class Income extends Model
{
    protected $fillable = ['user_id', 'amount', 'source', 'received_on'];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'received_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

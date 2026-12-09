<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student's own monthly amount for one category (overrides the suggested amount). */
class BudgetLimit extends Model
{
    protected $fillable = ['user_id', 'category_id', 'monthly_amount'];

    protected function casts(): array
    {
        return ['monthly_amount' => 'decimal:2'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}

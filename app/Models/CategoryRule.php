<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The transactions whose label contains the pattern (case insensitive) are put in the category
 */
class CategoryRule extends Model
{
    protected $fillable = [
        'user_id',
        'pattern',
        'category',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function matches(string $label): bool
    {
        return $this->pattern !== '' && mb_stripos($label, $this->pattern) !== false;
    }
}

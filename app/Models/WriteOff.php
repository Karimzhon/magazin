<?php

namespace App\Models;

use App\Enums\WriteOffReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WriteOff extends Model
{
    protected $fillable = [
        'reason',
        'comment',
        'total',
    ];

    protected $casts = [
        'reason' => WriteOffReason::class,
        'total' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(WriteOffItem::class);
    }
}

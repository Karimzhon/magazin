<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcessedOperation extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'result_id',
    ];
}

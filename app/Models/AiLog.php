<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'feature',
        'provider',
        'model',
        'input_summary',
        'output',
        'tokens_in',
        'tokens_out',
        'duration_ms',
    ];
}

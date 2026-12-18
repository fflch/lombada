<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TombosImport extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'status',
        'file_path',
        'total_bytes',
        'processed_bytes',
        'processed_rows',
        'imported_rows',
        'skipped_rows',
        'error',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }
}

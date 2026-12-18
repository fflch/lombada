<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TombosBff extends Model
{
    use HasFactory;

    protected $table = 'tombos_bff';

    protected $fillable = [
        'barcode',
        'tombo',
        'classificacao',
        'titulo',
    ];
}

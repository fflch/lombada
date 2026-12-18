<?php

namespace App\Models;

use Database\Factories\CollectedBarcodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CollectedBarcode extends Model
{
    /** @use HasFactory<CollectedBarcodeFactory> */
    use HasFactory;

    /**
     * A tabela associada ao modelo.
     * Corresponde à tabela 'coletados' do sistema legado.
     */
    protected $table = 'coletados';

    /**
     * Os atributos que podem ser atribuídos em massa.
     */
    protected $fillable = [
        'barcode',
        'data_coleta',
        'status',
        'setor',
        'user_id',
    ];

    /**
     * Os atributos que devem ser convertidos para tipos nativos.
     */
    protected function casts(): array
    {
        return [
            'data_coleta' => 'datetime',
        ];
    }

    /**
     * Relacionamento: um código coletado pertence a um usuário.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relacionamento: um código coletado pode ter um tombamento associado.
     */
    public function tombosBff()
    {
        return $this->belongsTo(TombosBff::class, 'barcode', 'barcode');
    }

    /**
     * Escopo: filtra por status.
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Escopo: filtra por setor.
     */
    public function scopeSetor($query, $setor)
    {
        return $query->where('setor', $setor);
    }
}

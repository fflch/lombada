<?php

namespace App\Models;

use Database\Factories\ClassificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classification extends Model
{
    /** @use HasFactory<ClassificationFactory> */
    use HasFactory;

    /**
     * A tabela associada ao modelo.
     * Corresponde à tabela 'tbclassificacao' do sistema legado.
     */
    protected $table = 'tbclassificacao';

    /**
     * A chave primária da tabela.
     */
    protected $primaryKey = 'id';

    /**
     * Os atributos que podem ser atribuídos em massa.
     */
    protected $fillable = [
        'barcode',
        'classificacao',
        'data_coleta',
        'data',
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
            'data' => 'datetime',
        ];
    }

    /**
     * Relacionamento: uma classificação pertence a um usuário.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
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

    /**
     * Escopo: filtra classificações que não são obras especiais.
     */
    public function scopeNaoEspecial($query)
    {
        return $query->where('classificacao', 'not like', '%ESP%');
    }

    /**
     * Escopo: filtra apenas obras especiais (ESP).
     */
    public function scopeEspecial($query)
    {
        return $query->where('classificacao', 'like', '%ESP%');
    }
}

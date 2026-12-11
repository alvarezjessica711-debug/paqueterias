<?php

namespace App\Models;

use Database\Factories\CasaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Casa extends Model
{
    /** @use HasFactory<CasaFactory> */
    use HasFactory;

    protected $table = 'casas';

    protected $attributes = ['activo' => true];

    protected $fillable = [
        'codigo',
        'activo',
    ];

    public function residentes(): BelongsToMany
    {
        return $this->belongsToMany(Residente::class, 'casa_residente', 'casa_id', 'residente_id');
    }

    public function paquetes(): HasMany
    {
        return $this->hasMany(Paquete::class, 'casa_id');
    }
}

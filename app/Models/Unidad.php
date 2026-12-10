<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unidad extends Model
{
    protected $table = 'unidades';
    protected $fillable = ['nombre', 'sigla', 'correo', 'activa'];
    protected function casts(): array { return ['activa' => 'boolean']; }
    public function funcionarios(): HasMany { return $this->hasMany(User::class, 'unidad_id'); }
}

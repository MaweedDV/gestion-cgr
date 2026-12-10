<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
    use HasFactory, Notifiable;
    protected $fillable = ['name','email','password','rol','unidad','unidad_id','activo'];
    public function unidadMunicipal(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Unidad::class, 'unidad_id'); }
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','activo'=>'boolean']; }
}

<?php
namespace App\Services;

use App\Models\Requerimiento;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ConsultaRequerimientos
{
    public static function visibles(User $usuario): Builder
    {
        $consulta = Requerimiento::query();
        if (!in_array($usuario->rol, ['administrador','direccion_control','direccion_juridica','oficina_partes'], true)) {
            $consulta->where(function (Builder $q) use ($usuario) {
                $q->where('creado_por',$usuario->id)->orWhere('responsable_id',$usuario->id);
            });
        }
        return $consulta;
    }
}

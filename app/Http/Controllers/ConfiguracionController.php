<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Configuracion;
use Illuminate\Http\Request;

class ConfiguracionController extends Controller
{
    public function edit()
    {
        $config = [
            'nombre_farmacia'          => Configuracion::obtener('nombre_farmacia', 'Botica Salud Integral'),
            'ruc_farmacia'             => Configuracion::obtener('ruc_farmacia', ''),
            'direccion_farmacia'       => Configuracion::obtener('direccion_farmacia', ''),
            'quimico_regente'          => Configuracion::obtener('quimico_regente', ''),
            'cqfp_regente'             => Configuracion::obtener('cqfp_regente', ''),
            'dias_alerta_vencimiento'  => Configuracion::obtener('dias_alerta_vencimiento', '60'),
        ];

        return view('configuracion.edit', compact('config'));
    }

    public function update(Request $request)
    {
        $datos = $request->validate([
            'nombre_farmacia'         => ['required', 'string', 'max:150'],
            'ruc_farmacia'            => ['required', 'digits:11'],
            'direccion_farmacia'      => ['required', 'string', 'max:200'],
            'quimico_regente'         => ['required', 'string', 'max:120'],
            'cqfp_regente'            => ['required', 'string', 'max:30'],
            'dias_alerta_vencimiento' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        foreach ($datos as $clave => $valor) {
            Configuracion::guardar($clave, (string) $valor);
        }

        Auditoria::registrar('actualizar_configuracion', 'configuraciones', null, $datos);

        return redirect()->route('configuracion.edit')
            ->with('ok', 'Configuración del establecimiento actualizada correctamente.');
    }
}
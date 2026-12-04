<?php

namespace App\Http\Requests;

use App\Models\Medicamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreDispensacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente_id'                => ['nullable', 'integer', 'exists:clientes,id'],
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.medicamento_id'    => ['required', 'integer', 'distinct', 'exists:medicamentos,id'],
            'items.*.cantidad'          => ['required', 'integer', 'min:1'],

            // Datos de receta médica (obligatorios si hay medicamentos con receta o controlados)
            'numero_receta'             => ['nullable', 'string', 'max:50'],
            'fecha_receta'              => ['nullable', 'date', 'before_or_equal:today'],
            'medico_nombre'             => ['nullable', 'string', 'max:120'],
            'medico_cmp'                => ['nullable', 'string', 'max:20'],

            // Datos adicionales para receta especial (medicamentos controlados)
            'receta_especial_numero'    => ['nullable', 'string', 'max:50'],
            'paciente_dni'              => ['nullable', 'digits:8'],
            'paciente_nombres'          => ['nullable', 'string', 'max:150'],
            'receta_retenida'           => ['nullable', 'boolean'],
            'referencia_archivo_receta' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ids = collect($this->input('items', []))->pluck('medicamento_id')->filter();
                $medicamentos = Medicamento::whereIn('id', $ids)->get();

                $requiereReceta = $medicamentos->contains(
                    fn (Medicamento $m) => in_array($m->condicion_venta, ['receta', 'controlado'], true) || $m->esControlado()
                );

                $tieneControlado = $medicamentos->contains(
                    fn (Medicamento $m) => $m->esControlado()
                );

                if ($requiereReceta) {
                    if (blank($this->input('numero_receta'))) {
                        $validator->errors()->add('numero_receta', 'El número de receta médica es obligatorio para los medicamentos seleccionados.');
                    }
                    if (blank($this->input('fecha_receta'))) {
                        $validator->errors()->add('fecha_receta', 'La fecha de emisión de la receta es obligatoria.');
                    }
                    if (blank($this->input('medico_nombre'))) {
                        $validator->errors()->add('medico_nombre', 'El nombre del médico prescriptor es obligatorio.');
                    }
                    if (blank($this->input('medico_cmp'))) {
                        $validator->errors()->add('medico_cmp', 'El código CMP del médico es obligatorio.');
                    }
                }

                if ($tieneControlado) {
                    if (blank($this->input('receta_especial_numero'))) {
                        $validator->errors()->add('receta_especial_numero', 'El número de receta especial es obligatorio para medicamentos controlados.');
                    }
                    if (blank($this->input('paciente_dni'))) {
                        $validator->errors()->add('paciente_dni', 'El DNI del paciente (8 dígitos) es obligatorio para medicamentos controlados.');
                    }
                    if (blank($this->input('paciente_nombres'))) {
                        $validator->errors()->add('paciente_nombres', 'Los nombres del paciente son obligatorios para medicamentos controlados.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'                  => 'Debes agregar al menos un medicamento a la dispensación.',
            'items.min'                       => 'Debes agregar al menos un medicamento a la dispensación.',
            'items.*.medicamento_id.distinct' => 'No repitas el mismo medicamento en dos filas; suma la cantidad en una sola línea.',
            'items.*.cantidad.min'            => 'La cantidad mínima a dispensar es 1 unidad.',
            'fecha_receta.before_or_equal'    => 'La fecha de la receta no puede ser futura.',
            'paciente_dni.digits'             => 'El DNI del paciente debe tener exactamente 8 dígitos.',
        ];
    }
}
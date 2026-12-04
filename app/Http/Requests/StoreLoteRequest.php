<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'medicamento_id'        => ['required', 'integer', 'exists:medicamentos,id'],
            'proveedor_id'          => ['required', 'integer', 'exists:proveedores,id'],
            'numero_lote'           => [
                'required',
                'string',
                'max:50',
                Rule::unique('lotes', 'numero_lote')
                    ->where(fn ($q) => $q->where('medicamento_id', $this->input('medicamento_id'))),
            ],
            'fecha_vencimiento'     => ['required', 'date', 'after:today'],
            'cantidad_inicial'      => ['required', 'integer', 'min:1'],
            'precio_compra'         => ['required', 'numeric', 'min:0'],
            'comprobante_proveedor' => ['required', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'medicamento_id.required'        => 'Selecciona un medicamento.',
            'proveedor_id.required'          => 'Selecciona un proveedor.',
            'numero_lote.required'           => 'El número de lote es obligatorio.',
            'numero_lote.unique'             => 'Ese número de lote ya está registrado para este medicamento.',
            'fecha_vencimiento.required'     => 'La fecha de vencimiento es obligatoria.',
            'fecha_vencimiento.after'        => 'La fecha de vencimiento debe ser posterior a hoy (RN03).',
            'cantidad_inicial.min'           => 'La cantidad inicial debe ser al menos 1 unidad.',
            'precio_compra.min'              => 'El precio de compra no puede ser negativo.',
            'comprobante_proveedor.required' => 'El comprobante del proveedor (factura/guía) es obligatorio.',
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProveedorRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $id = $this->route('proveedore')->id;

        return [
            'ruc'          => ['required', 'digits:11', Rule::unique('proveedores', 'ruc')->ignore($id)],
            'razon_social' => ['required', 'string', 'max:150'],
            'telefono'     => ['nullable', 'string', 'max:15'],
            'direccion'    => ['nullable', 'string', 'max:200'],
            'activo'       => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'ruc.required'          => 'El RUC es obligatorio.',
            'ruc.digits'            => 'El RUC debe tener exactamente 11 dígitos.',
            'ruc.unique'            => 'Ese RUC ya está registrado.',
            'razon_social.required' => 'La razón social es obligatoria.',
        ];
    }
}
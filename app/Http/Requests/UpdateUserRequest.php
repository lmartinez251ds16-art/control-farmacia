<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('usuario')->id;

        return [
            'name'            => ['required', 'string', 'max:100'],
            'email'           => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'dni'             => ['required', 'digits:8', Rule::unique('users', 'dni')->ignore($id)],
            'password'        => ['nullable', 'string', 'min:8', 'confirmed'],
            'rol'             => ['required', Rule::in(array_keys(User::ROLES))],
            'permiso_regente' => ['nullable', 'boolean'],
            'activo'          => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'El nombre completo es obligatorio.',
            'email.required'     => 'El correo electrónico es obligatorio.',
            'email.unique'       => 'Ese correo ya está registrado.',
            'dni.required'       => 'El DNI es obligatorio.',
            'dni.digits'         => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.unique'         => 'Ese DNI ya pertenece a otro usuario.',
            'password.min'       => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ];
    }
}
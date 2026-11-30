<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('administrador');
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9._-]+$/', 'unique:permissions,name'],
            'label' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:modulo,vista,accion'],
            'assign_to_coordinator' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'La clave solo puede contener minúsculas, números, puntos, guiones o guion bajo.',
            'name.unique' => 'Ya existe un permiso con esa clave.',
        ];
    }
}

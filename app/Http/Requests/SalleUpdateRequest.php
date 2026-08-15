<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalleUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && $user->role === \App\Models\User::ROLE_ADMIN;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'localisation' => ['required', 'string', 'max:255'],
            'capacite' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ];
    }
}


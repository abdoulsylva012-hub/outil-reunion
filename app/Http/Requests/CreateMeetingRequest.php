<?php

namespace App\Http\Requests;

use App\Models\Meeting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMeetingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Vérifier que l'utilisateur est admin ou organisateur
        return $this->user()?->can('create', Meeting::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:255'],
            'agenda' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'salle_id' => ['nullable', 'integer', Rule::exists('salle', 'id')],
            'members' => ['required', 'array', 'min:1'],
            'members.*' => ['integer', 'distinct', Rule::exists('users', 'id')],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'titre.required' => 'Le titre de la réunion est requis.',
            'titre.max' => 'Le titre ne peut pas dépasser 255 caractères.',
            'agenda.max' => 'L\'agenda ne peut pas dépasser 5000 caractères.',
            'duration_minutes.required' => 'La durée est requise.',
            'duration_minutes.integer' => 'La durée doit être un nombre entier.',
            'duration_minutes.min' => 'La durée minimale est 15 minutes.',
            'duration_minutes.max' => 'La durée maximale est 480 minutes (8 heures).',
            'salle_id.exists' => 'La salle sélectionnée n\'existe pas.',
            'members.required' => 'Vous devez sélectionner au moins un participant.',
            'members.array' => 'Les participants doivent être un tableau.',
            'members.min' => 'Vous devez sélectionner au moins un participant.',
            'members.*.exists' => 'Un ou plusieurs participants sélectionnés n\'existent pas.',
        ];
    }
}

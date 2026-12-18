<?php

namespace App\Http\Requests\Goals;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGoalProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('goal');

        return $this->user() !== null
            && $goal instanceof Goal
            && $goal->user_id === $this->user()->id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'current_value' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_value.required' => 'Nilai progres wajib diisi.',
            'current_value.numeric' => 'Nilai progres harus berupa angka.',
            'current_value.min' => 'Nilai progres tidak boleh negatif.',
        ];
    }
}

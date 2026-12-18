<?php

namespace App\Http\Requests\Goals;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;

class StoreGoalMilestoneRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'deadline' => ['nullable', 'date'],
            'is_completed' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama milestone wajib diisi.',
            'title.max' => 'Nama milestone maksimal 160 karakter.',
            'sort_order.integer' => 'Urutan milestone harus berupa angka.',
            'sort_order.min' => 'Urutan milestone minimal 1.',
        ];
    }
}

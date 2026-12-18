<?php

namespace App\Http\Requests\Goals;

use App\Models\GoalCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoalCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('goal_categories', 'name')->where('user_id', $this->user()->id),
            ],
            'color' => ['required', 'string', Rule::in(array_keys(GoalCategory::COLORS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Kategori dengan nama tersebut sudah ada.',
            'color.in' => 'Warna kategori yang dipilih tidak valid.',
        ];
    }
}

<?php

namespace App\Http\Requests\Goals;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGoalRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:2000'],
            'goal_category_id' => [
                'nullable',
                'integer',
                Rule::exists('goal_categories', 'id')->where('user_id', $this->user()->id),
            ],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:start_date'],
            'priority' => ['required', 'string', Rule::in(array_keys(Goal::PRIORITIES))],
            'status' => ['required', 'string', Rule::in(array_keys(Goal::STATUSES))],
            'target_type' => ['required', 'string', Rule::in(array_keys(Goal::TARGET_TYPES))],
            'target_value' => [
                'nullable',
                'required_if:target_type,numeric',
                'numeric',
                'gt:0',
                'max:9999999999.99',
            ],
            'current_value' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama target wajib diisi.',
            'title.max' => 'Nama target maksimal 160 karakter.',
            'goal_category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'deadline.after_or_equal' => 'Deadline tidak boleh lebih awal dari tanggal mulai.',
            'priority.in' => 'Prioritas yang dipilih tidak valid.',
            'status.in' => 'Status yang dipilih tidak valid.',
            'target_type.in' => 'Jenis target yang dipilih tidak valid.',
            'target_value.required_if' => 'Nilai target wajib diisi untuk jenis target Numeric.',
            'target_value.gt' => 'Nilai target harus lebih besar dari 0.',
            'current_value.min' => 'Nilai progres tidak boleh negatif.',
        ];
    }
}

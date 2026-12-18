<?php

namespace App\Http\Requests\Goals;

use App\Models\Goal;
use App\Models\GoalMilestone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGoalMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('goal');
        $milestone = $this->route('milestone');

        return $this->user() !== null
            && $goal instanceof Goal
            && $milestone instanceof GoalMilestone
            && $goal->user_id === $this->user()->id
            && $milestone->goal_id === $goal->id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:9999'],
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
            'sort_order.required' => 'Urutan milestone wajib diisi.',
            'sort_order.integer' => 'Urutan milestone harus berupa angka.',
            'sort_order.min' => 'Urutan milestone minimal 1.',
        ];
    }
}

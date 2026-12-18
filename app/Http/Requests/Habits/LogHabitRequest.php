<?php

namespace App\Http\Requests\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Http\FormRequest;

class LogHabitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $habit = $this->route('habit');

        return $this->user() !== null
            && $habit instanceof Habit
            && $habit->user_id === $this->user()->id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'log_date' => ['required', 'date'],
            'is_completed' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'log_date.required' => 'Tanggal pencatatan wajib diisi.',
            'log_date.date' => 'Format tanggal tidak valid.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}

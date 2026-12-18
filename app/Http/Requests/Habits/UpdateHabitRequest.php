<?php

namespace App\Http\Requests\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHabitRequest extends FormRequest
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
        $frequencyType = $this->input('frequency_type', Habit::FREQ_DAILY);

        $targetMax = match ($frequencyType) {
            Habit::FREQ_TIMES_PER_WEEK => 7,
            Habit::FREQ_TIMES_PER_MONTH => 31,
            default => 31,
        };

        return [
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:60'],
            'icon' => ['required', 'string', Rule::in(array_keys(Habit::ICONS))],
            'color' => ['required', 'string', Rule::in(array_keys(Habit::COLORS))],
            'frequency_type' => ['required', 'string', Rule::in(array_keys(Habit::FREQUENCY_TYPES))],
            'frequency_target' => [
                in_array($frequencyType, [Habit::FREQ_TIMES_PER_WEEK, Habit::FREQ_TIMES_PER_MONTH], true)
                    ? 'required'
                    : 'nullable',
                'integer',
                'min:1',
                "max:{$targetMax}",
            ],
            'schedule_days' => [
                $frequencyType === Habit::FREQ_SPECIFIC_DAYS ? 'required' : 'nullable',
                'array',
                'min:1',
            ],
            'schedule_days.*' => ['integer', 'between:1,7'],
            'schedule_time' => ['nullable', 'date_format:H:i'],
            'start_date' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kebiasaan wajib diisi.',
            'category.required' => 'Kategori kebiasaan wajib diisi.',
            'frequency_type.in' => 'Jenis frekuensi yang dipilih tidak valid.',
            'frequency_target.required' => 'Target frekuensi wajib diisi.',
            'frequency_target.max' => 'Target frekuensi melebihi batas maksimum untuk periode ini.',
            'schedule_days.required' => 'Pilih minimal satu hari dalam seminggu.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'duration_minutes.min' => 'Durasi minimal 1 menit.',
        ];
    }
}

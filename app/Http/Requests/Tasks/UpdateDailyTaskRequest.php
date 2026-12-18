<?php

namespace App\Http\Requests\Tasks;

use App\Models\DailyTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDailyTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user() !== null
            && $task instanceof DailyTask
            && $task->user_id === $this->user()->id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $goalId = $this->input('goal_id');

        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'goal_id' => [
                'nullable',
                'integer',
                Rule::exists('goals', 'id')->where('user_id', $this->user()->id),
            ],
            'goal_milestone_id' => [
                'nullable',
                'integer',
                $goalId
                    ? Rule::exists('goal_milestones', 'id')->where('goal_id', (int) $goalId)
                    : 'prohibited',
            ],
            'activity_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:activity_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'priority' => ['required', 'string', Rule::in(array_keys(DailyTask::PRIORITIES))],
            'status' => ['required', 'string', Rule::in(array_keys(DailyTask::STATUSES))],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama aktivitas wajib diisi.',
            'title.max' => 'Nama aktivitas maksimal 160 karakter.',
            'goal_id.exists' => 'Target yang dipilih tidak valid.',
            'goal_milestone_id.exists' => 'Milestone yang dipilih tidak sesuai dengan target.',
            'goal_milestone_id.prohibited' => 'Pilih target terlebih dahulu sebelum memilih milestone.',
            'activity_date.required' => 'Tanggal aktivitas wajib diisi.',
            'activity_date.date' => 'Format tanggal aktivitas tidak valid.',
            'deadline.after_or_equal' => 'Deadline tidak boleh lebih awal dari tanggal aktivitas.',
            'start_time.date_format' => 'Format waktu mulai harus HH:MM.',
            'end_time.date_format' => 'Format waktu selesai harus HH:MM.',
            'end_time.after' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            'priority.in' => 'Prioritas yang dipilih tidak valid.',
            'status.in' => 'Status yang dipilih tidak valid.',
        ];
    }
}

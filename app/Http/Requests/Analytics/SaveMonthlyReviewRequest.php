<?php

namespace App\Http\Requests\Analytics;

use Illuminate\Foundation\Http\FormRequest;

class SaveMonthlyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'review_month' => ['required', 'date_format:Y-m'],
            'best_achievement' => ['nullable', 'string', 'max:3000'],
            'next_month_improvements' => ['nullable', 'string', 'max:3000'],
            'summary_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'review_month.required' => 'Bulan evaluasi wajib diisi.',
            'review_month.date_format' => 'Format bulan harus YYYY-MM.',
        ];
    }
}

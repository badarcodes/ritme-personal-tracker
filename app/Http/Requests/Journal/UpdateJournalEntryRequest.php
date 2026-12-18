<?php

namespace App\Http\Requests\Journal;

use App\Models\JournalEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $journal = $this->route('journal');

        return $this->user() !== null
            && $journal instanceof JournalEntry
            && $journal->user_id === $this->user()->id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'content' => ['required', 'string', 'max:20000'],
            'entry_date' => ['required', 'date'],
            'mood' => ['required', 'string', Rule::in(array_keys(JournalEntry::MOODS))],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'category' => ['nullable', 'string', 'max:60'],
            'tags' => ['nullable', 'string', 'max:255'],
            'reflection_achievements' => ['nullable', 'string', 'max:3000'],
            'reflection_unachieved' => ['nullable', 'string', 'max:3000'],
            'reflection_challenges' => ['nullable', 'string', 'max:3000'],
            'reflection_gratitude' => ['nullable', 'string', 'max:3000'],
            'reflection_tomorrow' => ['nullable', 'string', 'max:3000'],
            'additional_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul jurnal wajib diisi.',
            'title.max' => 'Judul jurnal maksimal 180 karakter.',
            'content.required' => 'Isi catatan jurnal wajib diisi.',
            'entry_date.required' => 'Tanggal jurnal wajib diisi.',
            'entry_date.date' => 'Format tanggal jurnal tidak valid.',
            'mood.required' => 'Pilih mood Anda hari ini.',
            'mood.in' => 'Pilihan mood tidak valid.',
            'photo.image' => 'File dokumentasi harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}

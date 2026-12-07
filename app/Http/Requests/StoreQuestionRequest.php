<?php

namespace App\Http\Requests;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['super_admin', 'admin', 'guru'], true);
    }

    public function rules(): array
    {
        $type = $this->input('type');

        $rules = [
            'type' => ['required', Rule::in(Question::MVP_TYPES)],
            'content' => ['required', 'string', 'min:3'],
            'question_category_id' => ['nullable', 'exists:question_categories,id'],
            'difficulty' => ['nullable', Rule::in(Question::DIFFICULTIES)],
            'weight' => ['required', 'numeric', 'min:0.25', 'max:100'],
            'tags' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
        ];

        // Alasan revisi WAJIB saat mengubah soal (v5 §3.4).
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules['revision_reason'] = ['required', 'string', 'min:5', 'max:500'];
        }

        switch ($type) {
            case 'pilihan_ganda':
                $rules['options'] = ['required', 'array', 'min:2', 'max:6'];
                $rules['options.*.content'] = ['required', 'string', 'min:1'];
                $rules['correct_option'] = ['required', 'integer', 'min:0'];
                break;
            case 'pg_kompleks':
                $rules['options'] = ['required', 'array', 'min:2', 'max:6'];
                $rules['options.*.content'] = ['required', 'string', 'min:1'];
                $rules['correct_options'] = ['required', 'array', 'min:1'];
                $rules['correct_options.*'] = ['integer', 'min:0'];
                break;
            case 'menjodohkan':
                $rules['pairs'] = ['required', 'array', 'min:2', 'max:10'];
                $rules['pairs.*.left'] = ['required', 'string', 'min:1'];
                $rules['pairs.*.right'] = ['required', 'string', 'min:1'];
                break;
            case 'benar_salah':
                $rules['correct_bool'] = ['required', Rule::in(['true', 'false', '1', '0'])];
                break;
            case 'isian_singkat':
                $rules['answers'] = ['required', 'string', 'min:1'];
                break;
            case 'esai':
                $rules['rubric_id'] = ['nullable', 'exists:rubrics,id'];
                break;
            case 'numerik':
                $rules['numeric_value'] = ['required', 'numeric'];
                $rules['numeric_tolerance'] = ['nullable', 'numeric', 'min:0'];
                $rules['numeric_unit'] = ['nullable', 'string', 'max:20'];
                break;
            case 'kategorisasi':
                $rules['categories'] = ['required', 'string', 'min:1'];
                $rules['cat_items'] = ['required', 'array', 'min:2'];
                $rules['cat_items.*.text'] = ['required', 'string', 'min:1'];
                $rules['cat_items.*.category'] = ['required', 'string', 'min:1'];
                break;
            case 'mengurutkan':
                $rules['order_items'] = ['required', 'array', 'min:2', 'max:10'];
                $rules['order_items.*'] = ['required', 'string', 'min:1'];
                break;
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'revision_reason.required' => 'Alasan revisi wajib diisi (v5 §3.4) — setiap perubahan soal harus beralasan.',
            'revision_reason.min' => 'Alasan revisi terlalu pendek — jelaskan apa yang berubah dan mengapa.',
            'options.min' => 'Pilihan ganda butuh minimal 2 opsi jawaban.',
            'pairs.min' => 'Menjodohkan butuh minimal 2 pasangan.',
            'correct_options.min' => 'PG kompleks butuh minimal 1 opsi benar.',
            'cat_items.min' => 'Kategorisasi butuh minimal 2 item.',
            'order_items.min' => 'Mengurutkan butuh minimal 2 langkah.',
        ];
    }
}

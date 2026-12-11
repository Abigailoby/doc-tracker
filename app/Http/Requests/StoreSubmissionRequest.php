<?php

namespace App\Http\Requests;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubmissionRequest extends FormRequest
{
    /**
     * Hanya user yang sudah login (pengaju atau admin) yang boleh membuat pengajuan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Aturan validasi input pengajuan dokumen baru.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(Submission::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:2000'],
            // Maksimal 30MB (30720 KB), hanya format dokumen/gambar yang diizinkan
            'applicant_file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,png', 'max:30720'],
        ];

        // Jika dibuat oleh admin, wajib memilih user pengaju pemilik berkas
        if ($this->user()?->isAdmin()) {
            $rules['user_id'] = ['required', 'exists:users,id'];
        }

        return $rules;
    }

    /**
     * Pesan error validasi yang ramah dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Silakan pilih pengaju terlebih dahulu.',
            'title.required' => 'Judul pengajuan wajib diisi.',
            'category.required' => 'Kategori dokumen wajib dipilih.',
            'category.in' => 'Kategori yang dipilih tidak valid.',
            'applicant_file.required' => 'Berkas pengajuan wajib diunggah.',
            'applicant_file.mimes' => 'Format berkas harus berupa PDF, DOC, DOCX, JPG, atau PNG.',
            'applicant_file.max' => 'Ukuran berkas maksimal adalah 30 MB.',
        ];
    }
}

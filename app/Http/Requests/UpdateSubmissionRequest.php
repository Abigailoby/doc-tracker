<?php

namespace App\Http\Requests;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubmissionRequest extends FormRequest
{
    /**
     * Hanya admin yang berhak mengubah data, status, dan mengunggah berkas balasan.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Aturan validasi pembaruan pengajuan oleh admin.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(Submission::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(array_keys(Submission::STATUS_META))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'applicant_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,png', 'max:30720'],
            'reply_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,png', 'max:30720'],
        ];
    }

    /**
     * Pesan error validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Pengaju wajib dipilih.',
            'title.required' => 'Judul pengajuan wajib diisi.',
            'category.required' => 'Kategori dokumen wajib dipilih.',
            'status.required' => 'Status pengajuan wajib dipilih.',
            'applicant_file.mimes' => 'Format berkas pengaju harus PDF, DOC, DOCX, JPG, atau PNG.',
            'applicant_file.max' => 'Ukuran berkas pengaju maksimal 30 MB.',
            'reply_file.mimes' => 'Format berkas balasan harus PDF, DOC, DOCX, JPG, atau PNG.',
            'reply_file.max' => 'Ukuran berkas balasan maksimal 30 MB.',
        ];
    }
}

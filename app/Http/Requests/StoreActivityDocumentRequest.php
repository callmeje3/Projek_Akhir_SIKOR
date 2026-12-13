<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityDocumentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_active ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['photo', 'document'])],
            'title' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis dokumentasi wajib dipilih.',
            'type.in' => 'Jenis dokumentasi tidak valid.',
            'title.required' => 'Judul dokumentasi wajib diisi.',
            'title.max' => 'Judul dokumentasi maksimal 150 karakter.',
            'file.required' => 'Berkas dokumentasi wajib dipilih.',
            'file.file' => 'Dokumentasi harus berupa berkas.',
            'file.mimes' => 'Dokumentasi harus berformat jpg, png, webp, atau pdf.',
            'file.max' => 'Ukuran dokumentasi maksimal 2 MB.',
        ];
    }
}

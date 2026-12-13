<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonthlyReportFilterRequest extends FormRequest
{
    /**
     * Hanya pengguna yang sudah login yang boleh memakai filter laporan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Aturan validasi filter laporan bulanan.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'type' => ['nullable', Rule::in(['income', 'expense'])],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ];
    }

    /**
     * Nama atribut yang ramah untuk pesan validasi.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'month' => 'bulan',
            'year' => 'tahun',
            'type' => 'jenis laporan',
            'category_id' => 'kategori',
        ];
    }

    /**
     * Pesan validasi khusus.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'month.between' => 'Bulan harus berada di antara Januari dan Desember.',
            'year.between' => 'Tahun laporan tidak valid.',
        ];
    }

    /**
     * Ubah string kosong menjadi null agar filter dianggap tidak diisi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'month' => $this->filled('month') ? $this->input('month') : null,
            'year' => $this->filled('year') ? $this->input('year') : null,
            'type' => $this->filled('type') ? $this->input('type') : null,
            'category_id' => $this->filled('category_id') ? $this->input('category_id') : null,
        ]);
    }
}

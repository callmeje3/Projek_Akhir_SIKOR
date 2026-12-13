<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCashPeriodRequest extends FormRequest
{
    /**
     * Hanya pengguna aktif yang boleh mengatur nominal kas.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_active ?? false;
    }

    /**
     * Aturan validasi nominal uang kas per periode.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period_month' => ['required', 'integer', 'between:1,12'],
            'period_year' => ['required', 'integer', 'between:1900,2100'],
            'period_amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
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
            'period_month' => 'bulan',
            'period_year' => 'tahun',
            'period_amount' => 'nominal uang kas',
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
            'period_month.required' => 'Bulan wajib dipilih.',
            'period_month.between' => 'Bulan tidak valid.',
            'period_year.required' => 'Tahun wajib dipilih.',
            'period_year.between' => 'Tahun tidak valid.',
            'period_amount.required' => 'Nominal uang kas wajib diisi.',
            'period_amount.numeric' => 'Nominal uang kas harus berupa angka.',
            'period_amount.gt' => 'Nominal uang kas harus lebih dari nol.',
            'period_amount.decimal' => 'Nominal uang kas maksimal memiliki dua angka desimal.',
            'period_amount.max' => 'Nominal uang kas terlalu besar.',
        ];
    }
}

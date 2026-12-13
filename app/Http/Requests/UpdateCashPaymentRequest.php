<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCashPaymentRequest extends FormRequest
{
    /**
     * Hanya pengguna aktif yang boleh mengubah pembayaran.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_active ?? false;
    }

    /**
     * Aturan validasi perubahan pembayaran uang kas.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'period_month' => ['required', 'integer', 'between:1,12'],
            'period_year' => ['required', 'integer', 'between:1900,2100'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['paid', 'unpaid'])],
            'note' => ['nullable', 'string', 'max:500'],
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
            'member_id' => 'anggota',
            'period_month' => 'bulan',
            'period_year' => 'tahun',
            'amount' => 'nominal pembayaran',
            'paid_at' => 'tanggal pembayaran',
            'status' => 'status pembayaran',
            'note' => 'catatan',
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
            'member_id.required' => 'Anggota wajib dipilih.',
            'member_id.exists' => 'Anggota yang dipilih tidak valid.',
            'period_month.required' => 'Bulan pembayaran wajib dipilih.',
            'period_month.between' => 'Bulan pembayaran tidak valid.',
            'period_year.required' => 'Tahun pembayaran wajib dipilih.',
            'period_year.between' => 'Tahun pembayaran tidak valid.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.numeric' => 'Nominal pembayaran harus berupa angka.',
            'amount.gt' => 'Nominal pembayaran harus lebih dari nol.',
            'amount.decimal' => 'Nominal pembayaran maksimal memiliki dua angka desimal.',
            'amount.max' => 'Nominal pembayaran terlalu besar.',
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'paid_at.date' => 'Format tanggal pembayaran tidak valid.',
            'paid_at.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
            'status.required' => 'Status pembayaran wajib dipilih.',
            'status.in' => 'Status pembayaran tidak valid.',
            'note.max' => 'Catatan pembayaran maksimal 500 karakter.',
        ];
    }
}

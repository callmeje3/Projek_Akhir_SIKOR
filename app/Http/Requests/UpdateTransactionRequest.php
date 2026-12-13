<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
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
        $type = $this->transactionType();

        return [
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn (Builder $query) => $query->where('type', $type)),
            ],
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date' => 'Format tanggal transaksi tidak valid.',
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh di masa depan.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.numeric' => 'Nominal transaksi harus berupa angka.',
            'amount.gt' => 'Nominal transaksi harus lebih dari nol.',
            'amount.decimal' => 'Nominal transaksi maksimal memiliki dua angka desimal.',
            'amount.max' => 'Nominal transaksi terlalu besar.',
            'description.required' => 'Deskripsi transaksi wajib diisi.',
            'description.max' => 'Deskripsi transaksi maksimal 2000 karakter.',
            'category_id.required' => 'Kategori transaksi wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak sesuai dengan jenis transaksi.',
            'member_id.exists' => 'Anggota yang dipilih tidak valid.',
            'activity_id.exists' => 'Kegiatan yang dipilih tidak valid.',
            'proof.file' => 'Bukti transaksi harus berupa file.',
            'proof.mimes' => 'Bukti transaksi harus berformat jpg, png, webp, atau pdf.',
            'proof.max' => 'Ukuran bukti transaksi maksimal 2 MB.',
        ];
    }

    /**
     * Jenis transaksi ditentukan oleh route, bukan input pengguna.
     */
    private function transactionType(): string
    {
        return str_starts_with((string) $this->route()?->getName(), 'expense.') ? 'expense' : 'income';
    }
}

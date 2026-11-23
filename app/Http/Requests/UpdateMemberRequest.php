<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:20', Rule::unique('members', 'nim')->ignore($this->member()->getKey())],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'position' => ['required', 'string', 'max:50'],
            'join_date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM sudah digunakan.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'position.required' => 'Jabatan wajib diisi.',
            'join_date.before_or_equal' => 'Tanggal bergabung tidak boleh di masa depan.',
        ];
    }

    private function member(): Member
    {
        $member = $this->route('member');

        abort_unless($member instanceof Member, 404);

        return $member;
    }
}

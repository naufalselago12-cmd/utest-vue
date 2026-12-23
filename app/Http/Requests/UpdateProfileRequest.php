<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->user()->id_user;

        return [
            'username' => ['required', 'string', 'max:40', Rule::unique('tbl_user', 'username')->ignore($userId, 'id_user')],
            'nama' => ['required', 'string', 'max:255'],
            'tgl_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', 'in:Laki-Laki,Perempuan'],
            'email' => ['nullable', 'email', 'max:80', Rule::unique('tbl_user', 'email')->ignore($userId, 'id_user')],
            'no_telepon' => ['nullable', 'string', 'max:13'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'no_telepon.max' => 'Nomor telepon maksimal 13 karakter.',
        ];
    }
}

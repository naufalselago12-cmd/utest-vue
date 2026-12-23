<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'register-username' => ['required', 'string', 'max:40', 'unique:tbl_user,username'],
            'register-password' => ['required', 'string', 'min:6', 'max:100'],
            'register-nama-lengkap' => ['required', 'string', 'max:255'],
            'register-tgl-lahir' => ['required', 'date'],
            'register-jenis-kelamin' => ['required', 'in:Laki-Laki,Perempuan'],
            'register-email' => ['required', 'email', 'max:80', 'unique:tbl_user,email'],
            'register-no-telpon' => ['required', 'string', 'max:13'],
            'register-alamat' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'register-username.unique' => 'Username sudah digunakan. Silakan pilih username lain.',
            'register-email.unique' => 'Email sudah terdaftar.',
            'register-password.min' => 'Password minimal 6 karakter.',
            'register-no-telpon.max' => 'Nomor telepon maksimal 13 karakter.',
        ];
    }
}

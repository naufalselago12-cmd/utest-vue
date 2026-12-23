<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAdminSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->level === 'Admin';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->user()->id_user;

        return [
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:40', Rule::unique('tbl_user', 'username')->ignore($userId, 'id_user')],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'password.min' => 'Password baru minimal 6 karakter.',
        ];
    }
}

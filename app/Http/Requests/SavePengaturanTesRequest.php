<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePengaturanTesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->level === 'Admin';
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama_tes' => ['required', 'string', 'max:50'],
            'nilai_minimum' => ['required', 'numeric', 'min:0', 'max:100'],
            'peraturan' => ['nullable', 'string'],
            'waktu_12' => ['required', 'integer', 'min:1'],
            'waktu_2' => ['required', 'integer', 'min:1'],
            'waktu_3' => ['required', 'integer', 'min:1'],
            'waktu_4' => ['required', 'integer', 'min:1'],
        ];
    }
}

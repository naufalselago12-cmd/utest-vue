<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveSoalRequest extends FormRequest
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
        $page = (string) $this->query('s', '1');

        $rules = [
            'soal' => ['required', 'string'],
            'a' => ['required', 'string', 'max:500'],
            'b' => ['required', 'string', 'max:500'],
            'c' => ['required', 'string', 'max:500'],
            'file-0' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($page === '2') {
            $rules['poin_a'] = ['required', 'integer'];
            $rules['poin_b'] = ['required', 'integer'];
            $rules['poin_c'] = ['required', 'integer'];
        } else {
            $rules['d'] = ['required', 'string', 'max:500'];
            $rules['knc_jawaban'] = ['required', 'in:A,B,C,D'];
        }

        return $rules;
    }
}

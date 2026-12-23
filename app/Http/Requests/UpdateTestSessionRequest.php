<?php

namespace App\Http\Requests;

use App\Enums\AccessMethod;
use App\Models\TestSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTestSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var TestSession|null $session */
        $session = $this->route('testSession');

        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'access_method' => ['required', Rule::enum(AccessMethod::class)],
            'access_code' => [
                'nullable',
                'string',
                'max:32',
                'alpha_dash',
                Rule::unique('test_sessions', 'access_code')->ignore($session?->id),
            ],
            'quota' => [
                Rule::requiredIf(fn (): bool => $this->input('access_method') === AccessMethod::Code->value),
                'nullable',
                'integer',
                'min:1',
                'max:100000',
            ],
            'invitee_name' => [
                Rule::requiredIf(fn (): bool => $this->input('access_method') === AccessMethod::Invitation->value),
                'nullable',
                'string',
                'max:160',
            ],
            'invitee_email' => [
                Rule::requiredIf(fn (): bool => $this->input('access_method') === AccessMethod::Invitation->value),
                'nullable',
                'email',
                'max:160',
            ],
            'invitee_phone' => ['nullable', 'string', 'max:30'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'rules' => ['nullable', 'array'],
            'rules.require_camera' => ['boolean'],
            'rules.anti_tab_switch' => ['boolean'],
            'rules.show_result_to_participant' => ['boolean'],
            'rules.instructions' => ['nullable', 'string', 'max:5000'],
            'rules.consent_text' => ['nullable', 'string', 'max:5000'],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*.test_module_id' => ['required', 'integer', 'distinct', 'exists:test_modules,id'],
            'modules.*.duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'modules.*.min_score' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul sesi psikotes wajib diisi.',
            'quota.required' => 'Kuota peserta wajib diisi untuk metode By Code.',
            'invitee_name.required' => 'Nama peserta wajib diisi untuk metode By Invitation.',
            'invitee_email.required' => 'Email peserta wajib diisi untuk metode By Invitation.',
            'invitee_email.email' => 'Format email peserta tidak valid.',
            'ends_at.after' => 'Waktu berakhir harus lebih lambat dari waktu mulai.',
            'modules.required' => 'Minimal pilih 1 modul psikotes untuk sesi ini.',
            'modules.min' => 'Minimal pilih 1 modul psikotes untuk sesi ini.',
        ];
    }
}

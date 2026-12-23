<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Psikotes Online</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:#4f46e5;padding:24px 32px;color:#ffffff;">
                            <div style="font-size:12px;letter-spacing:0.08em;text-transform:uppercase;opacity:0.85;">{{ config('app.name', 'Psikotes Online') }}</div>
                            <h1 style="margin:6px 0 0;font-size:20px;font-weight:700;">Undangan Sesi Psikotes</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <p style="margin:0 0 14px;font-size:15px;">Halo <strong>{{ $invitation->name }}</strong>,</p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
                                Anda diundang untuk mengikuti sesi psikotes online berikut:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;padding:16px;margin-bottom:22px;">
                                <tr>
                                    <td style="font-size:14px;font-weight:700;color:#111827;padding-bottom:6px;">
                                        {{ $session?->title }}
                                    </td>
                                </tr>
                                @if($session?->starts_at && $session?->ends_at)
                                <tr>
                                    <td style="font-size:13px;color:#4b5563;padding-bottom:4px;">
                                        <strong>Jadwal:</strong>
                                        {{ $session->starts_at->format('d M Y, H:i') }} &ndash; {{ $session->ends_at->format('d M Y, H:i') }}
                                    </td>
                                </tr>
                                @endif
                                @if($session && $session->sessionModules->isNotEmpty())
                                <tr>
                                    <td style="font-size:13px;color:#4b5563;padding-top:4px;">
                                        <strong>Rangkaian Tes:</strong>
                                        {{ $session->sessionModules->map(fn ($sm) => $sm->module?->name)->filter()->implode(', ') }}
                                    </td>
                                </tr>
                                @endif
                            </table>

                            <div style="text-align:center;margin:26px 0;">
                                <a href="{{ $inviteUrl }}" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 28px;border-radius:10px;">
                                    Buka Link Psikotes
                                </a>
                            </div>

                            <p style="margin:0 0 10px;font-size:12px;color:#6b7280;line-height:1.5;">
                                Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin:0 0 18px;font-size:12px;word-break:break-all;color:#4f46e5;">
                                {{ $inviteUrl }}
                            </p>

                            <p style="margin:0;font-size:12px;color:#9ca3af;border-top:1px solid #f3f4f6;padding-top:16px;">
                                Tautan ini bersifat pribadi dan hanya berlaku untuk email <strong>{{ $invitation->email }}</strong>. Jangan bagikan tautan ini kepada orang lain.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

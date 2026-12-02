<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kode Verifikasi Email SIM Lab</title>
</head>
<body style="margin:0;padding:0;background:#f3f6fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6fb;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:12px;padding:28px 24px;">
                    <tr>
                        <td>
                            <p style="margin:0 0 8px;font-size:13px;color:#6b7280;">SIM Lab — JTIK FT UNM</p>
                            <h1 style="margin:0 0 16px;font-size:20px;line-height:1.3;color:#1e314e;">Verifikasi email akun Anda</h1>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                Masukkan kode berikut untuk menyelesaikan pendaftaran akun SIM Lab:
                            </p>

                            <p style="margin:0 0 16px;text-align:center;font-size:32px;letter-spacing:8px;font-weight:bold;color:#2b4770;">
                                {{ $kode }}
                            </p>

                            <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#4b5563;">
                                Kode berlaku selama {{ $masaBerlakuMenit }} menit. Jangan bagikan kode ini kepada siapa pun.
                            </p>

                            <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:#9ca3af;">
                                Jika Anda tidak merasa melakukan pendaftaran, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

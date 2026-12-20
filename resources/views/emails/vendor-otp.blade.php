<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($purpose ?? 'registration') === 'email_change' ? 'Kode Verifikasi Perubahan Email Akun Vendor' : 'Kode Verifikasi Pendaftaran Vendor' }}</title>
</head>
<body style="margin:0;padding:24px 16px;background:#f4f6fa;font-family:Inter,Arial,Helvetica,sans-serif;color:#0f2347;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e4e8f0;">
        <tr>
            <td style="background:#0b2a5b;padding:22px 28px;border-bottom:4px solid #ffd21f;">
                <div style="color:#ffd21f;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">
                    Portal Pengadaan · Fakultas Psikologi UI
                </div>
                <div style="color:#ffffff;font-size:20px;font-weight:700;margin-top:4px;">
                    SIMPEL
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <h1 style="margin:0 0 12px;font-size:19px;color:#0b2a5b;">
                    {{ ($purpose ?? 'registration') === 'email_change' ? 'Verifikasi Perubahan Email Akun Vendor' : 'Verifikasi Email Pendaftaran Akun Vendor' }}
                </h1>
                <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#33415c;">
                    Halo <strong>{{ $picName }}</strong>,
                </p>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#33415c;">
                    @if (($purpose ?? 'registration') === 'email_change')
                        Anda menerima email ini karena mengajukan perubahan email perusahaan dan email akun untuk
                        <strong>{{ $companyName }}</strong> pada portal SIMPEL Fakultas Psikologi Universitas Indonesia.
                        Masukkan kode verifikasi berikut untuk menyelesaikan perubahan alamat email:
                    @else
                        Anda menerima email ini karena mengajukan pendaftaran akun vendor untuk
                        <strong>{{ $companyName }}</strong> pada portal SIMPEL Fakultas Psikologi Universitas Indonesia.
                        Masukkan kode verifikasi berikut pada halaman verifikasi:
                    @endif
                </p>

                <div style="margin:22px 0;padding:18px;background:#f4f7fd;border:1px dashed #9bb8eb;border-radius:10px;text-align:center;">
                    <div style="font-size:11px;font-weight:600;color:#647087;letter-spacing:0.06em;text-transform:uppercase;margin-bottom:6px;">
                        Kode OTP Verifikasi Email
                    </div>
                    <div style="font-size:32px;font-weight:800;letter-spacing:0.28em;color:#0b2a5b;padding-left:0.28em;">
                        {{ $otpCode }}
                    </div>
                </div>

                <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#647087;">
                    Kode ini berlaku selama <strong>{{ $expiresMinutes }} menit</strong>.
                    @if (($purpose ?? 'registration') === 'email_change')
                        Email perusahaan dan email akun Anda baru akan berubah setelah verifikasi OTP berhasil diselesaikan.
                    @else
                        Akun vendor baru akan dibuat setelah verifikasi email berhasil diselesaikan.
                    @endif
                </p>
                <p style="margin:0;font-size:12.5px;line-height:1.6;color:#647087;">
                    @if (($purpose ?? 'registration') === 'email_change')
                        Abaikan email ini apabila Anda tidak merasa mengajukan perubahan email akun vendor SIMPEL.
                    @else
                        Abaikan email ini apabila Anda tidak merasa melakukan pendaftaran akun vendor SIMPEL.
                    @endif
                </p>
            </td>
        </tr>
        <tr>
            <td style="background:#f7f9fc;padding:16px 28px;border-top:1px solid #e4e8f0;font-size:12px;color:#647087;">
                SIMPEL · Sistem Informasi Manajemen Pengadaan Elektronik Langsung<br>
                Fakultas Psikologi Universitas Indonesia
            </td>
        </tr>
    </table>
</body>
</html>

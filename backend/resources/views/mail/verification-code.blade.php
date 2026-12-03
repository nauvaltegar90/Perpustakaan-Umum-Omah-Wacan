<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Kode verifikasi Omah Wacan</title>
</head>
{{-- Gaya ditulis inline: banyak aplikasi email membuang tag <style>. --}}
<body style="margin:0;padding:0;background:#f4efe4;font-family:Arial,Helvetica,sans-serif;color:#1f2a24;">
<span style="display:none;max-height:0;overflow:hidden;">Kode verifikasi Anda: {{ $code }}. Berlaku {{ $minutes }} menit.</span>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4efe4;padding:24px 12px;">
  <tr>
    <td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:12px;overflow:hidden;">
        <tr>
          <td style="background:#245b45;padding:18px 28px;">
            <span style="font-family:Georgia,'Times New Roman',serif;font-size:20px;font-weight:bold;color:#ffffff;">Omah Wacan</span>
          </td>
        </tr>
        <tr>
          <td style="padding:28px;">
            <p style="margin:0 0 14px;font-size:16px;">Halo, {{ $user->name }}.</p>
            <p style="margin:0 0 20px;font-size:15px;line-height:1.5;">Masukkan kode ini di halaman Verifikasi Email untuk menyelesaikan pendaftaran anggota:</p>
            <div style="margin:0 0 20px;padding:16px;border-radius:10px;background:#e2ede7;text-align:center;">
              <span style="font-family:'Courier New',Courier,monospace;font-size:34px;font-weight:bold;letter-spacing:10px;color:#1a4434;">{{ $code }}</span>
            </div>
            <p style="margin:0 0 10px;font-size:14px;line-height:1.5;">Kode berlaku {{ $minutes }} menit dan hanya bisa dipakai sekali. Jangan berikan kode ini kepada siapa pun, termasuk petugas.</p>
            <p style="margin:0;font-size:14px;line-height:1.5;color:#5b665f;">Tidak merasa mendaftar? Abaikan email ini; akun tidak akan bisa dipakai tanpa kode.</p>
          </td>
        </tr>
        <tr>
          <td style="padding:16px 28px;border-top:1px solid #e6e1d6;font-size:12px;color:#5b665f;">
            Perpustakaan Umum Omah Wacan
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>

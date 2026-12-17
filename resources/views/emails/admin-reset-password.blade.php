<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pemulihan Kata Sandi Administrator</title>
</head>
<body style="margin:0;padding:0;background:#f2f5f9;color:#1e3351;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f2f5f9;border-collapse:collapse;">
    <tr><td align="center" style="padding:32px 14px;">
      <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px;border-collapse:separate;border-spacing:0;background:#ffffff;border:1px solid #e5eaf1;border-radius:14px;">
        <tr><td align="center" style="padding:32px 24px 22px;">
          @if(is_file(public_path('images/logo-kpu.png')))
            <img src="{{ $message->embed(public_path('images/logo-kpu.png')) }}" alt="Logo KPU" width="60" style="width:60px;height:auto;border:0;display:block;margin:0 auto 14px;">
          @endif
          <div style="font-weight:700;font-size:19px;line-height:26px;color:#193352;">SIMPKL KPU Provinsi Banten</div>
          <div style="margin-top:5px;font-size:11px;line-height:18px;letter-spacing:.6px;color:#8191a8;">SISTEM INFORMASI MAGANG &amp; PKL</div>
        </td></tr>
        <tr><td bgcolor="#b20c22" style="height:3px;font-size:0;line-height:0;background:#b20c22;">&nbsp;</td></tr>
        <tr><td style="padding:30px 30px 32px;">
          <div style="font-size:21px;line-height:29px;font-weight:700;color:#193352;">Pemulihan Kata Sandi</div>
          <p style="font-size:14px;line-height:23px;color:#344862;margin:20px 0 8px;">Yth. {{ $recipientName }},</p>
          <p style="font-size:14px;line-height:23px;color:#52647c;margin:0 0 23px;">Kami menerima permintaan untuk mengatur ulang kata sandi akun administrator SIMPKL. Silakan klik tombol berikut untuk melanjutkan.</p>
          <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;border-spacing:0;margin:0 0 25px;"><tr><td bgcolor="#b20c22" style="background:#b20c22;border-radius:7px;">
            <a href="{{ $resetUrl }}" style="display:inline-block;padding:14px 24px;color:#ffffff;text-decoration:none;font-size:14px;line-height:20px;font-weight:700;border-radius:7px;">Atur Ulang Kata Sandi</a>
          </td></tr></table>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f5f7fa;border-collapse:collapse;border-left:3px solid #b20c22;">
            <tr><td style="padding:13px 16px;color:#52647c;font-size:12px;line-height:20px;">
              <strong style="color:#193352;">Informasi keamanan</strong><br>
              Tautan berlaku <strong>30 menit</strong> dan hanya dapat digunakan <strong>satu kali</strong>. Jangan membagikannya kepada siapa pun.
            </td></tr>
          </table>
          <p style="font-size:12px;line-height:20px;color:#6c7d92;margin:18px 0 0;">Jika Anda tidak meminta pemulihan ini, abaikan email ini. Kata sandi Anda tidak akan berubah.</p>
          <div style="margin-top:19px;color:#8794a5;font-size:11px;line-height:18px;">Jika tombol tidak dapat dibuka, salin tautan berikut ke browser:</div>
          <div style="margin-top:5px;font-size:11px;line-height:18px;word-break:break-all;overflow-wrap:anywhere;">
            <a href="{{ $resetUrl }}" style="color:#456d9a;text-decoration:underline;">{{ $resetUrl }}</a>
          </div>
        </td></tr>
      </table>
      <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px;border-collapse:collapse;">
        <tr><td align="center" style="padding:20px 16px 0;color:#8795a8;font-size:11px;line-height:19px;">
          SIMPKL KPU Provinsi Banten<br>
          Email ini dikirim otomatis oleh sistem. Mohon tidak membalas.<br>
          &copy; {{ date('Y') }} SIMPKL KPU Provinsi Banten
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>

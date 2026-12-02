<!doctype html>
<html lang="id"><body style="font-family:Arial,sans-serif;color:#222;line-height:1.6">
    <h2>Aktivasi akun Orange Dance Academy</h2>
    <p>Halo {{ $user->name }},</p>
    <p>Klik tombol berikut untuk mengaktifkan akun Anda. Tautan berlaku selama 24 jam.</p>
    <p><a href="{{ $activationUrl }}" style="display:inline-block;padding:12px 20px;background:#f2c83f;color:#111;text-decoration:none;border-radius:8px">Aktifkan akun</a></p>
    <p>Jika tombol tidak berfungsi, salin tautan ini ke browser:</p>
    <p><a href="{{ $activationUrl }}">{{ $activationUrl }}</a></p>
    <p>Jika Anda tidak membuat akun ini, abaikan email ini.</p>
</body></html>

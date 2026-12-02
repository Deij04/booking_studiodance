<!doctype html>
<html lang="id"><body style="font-family:Arial,sans-serif;color:#222;line-height:1.6">
    <h2>Pembayaran berhasil diverifikasi</h2>
    <p>Halo {{ $details['customer'] }},</p>
    <p>Pembayaran untuk {{ $details['type'] }} Anda telah diterima dan diverifikasi oleh admin.</p>
    <table style="border-collapse:collapse;width:100%;max-width:600px">
        <tr><td style="padding:8px;border-bottom:1px solid #ddd">Detail</td><td style="padding:8px;border-bottom:1px solid #ddd">{{ $details['item'] }}</td></tr>
        <tr><td style="padding:8px;border-bottom:1px solid #ddd">Nominal pembayaran ini</td><td style="padding:8px;border-bottom:1px solid #ddd">Rp {{ number_format($details['amount'], 0, ',', '.') }}</td></tr>
        <tr><td style="padding:8px;border-bottom:1px solid #ddd">Total harga</td><td style="padding:8px;border-bottom:1px solid #ddd">Rp {{ number_format($details['total'], 0, ',', '.') }}</td></tr>
        <tr><td style="padding:8px;border-bottom:1px solid #ddd">Total terbayar</td><td style="padding:8px;border-bottom:1px solid #ddd">Rp {{ number_format($details['paid'], 0, ',', '.') }}</td></tr>
        <tr><td style="padding:8px;border-bottom:1px solid #ddd">Sisa pembayaran</td><td style="padding:8px;border-bottom:1px solid #ddd">Rp {{ number_format($details['remaining'], 0, ',', '.') }}</td></tr>
    </table>
    <p>Silakan login ke website untuk melihat detail reservasi Anda.</p>
</body></html>

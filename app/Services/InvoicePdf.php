<?php

namespace App\Services;

class InvoicePdf
{
    public static function render(array $details): string
    {
        $plain = static fn ($value) => iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $value) ?: (string) $value;
        $lines = [
            'INVOICE PEMBAYARAN',
            'ORANGE DANCE ACADEMY',
            '',
            'Nomor invoice: '.$details['code'].'-'.$details['payment_id'],
            'Tanggal pembayaran: '.$details['date'].' WITA',
            'Customer: '.$details['customer'],
            'Email: '.$details['email'],
            'Reservasi: '.$details['title'],
            'Status pembayaran: Terverifikasi',
            'Tahap: '.$details['stage'],
            'Metode: '.$details['method'],
            '',
            'Total harga booking/kelas: Rp '.number_format((float) $details['total'], 0, ',', '.'),
            'Pembayaran terverifikasi: Rp '.number_format((float) $details['paid'], 0, ',', '.'),
            'Sisa pembayaran: Rp '.number_format((float) $details['remaining'], 0, ',', '.'),
            'Nominal pembayaran ini: Rp '.number_format((float) $details['amount'], 0, ',', '.'),
            '',
            'Invoice ini merupakan bukti pembayaran yang telah diverifikasi oleh admin.',
        ];

        $commands = "0.08 0.08 0.08 rg\n";
        $y = 790;
        foreach ($lines as $index => $line) {
            $line = $plain($line);
            $wrapped = $line === '' ? [''] : explode("\n", wordwrap($line, 82, "\n", true));
            foreach ($wrapped as $part) {
                $size = $index === 0 ? 20 : ($index === 1 ? 13 : 11);
                $commands .= "BT /F1 {$size} Tf 50 {$y} Td (".strtr($part, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']).") Tj ET\n";
                $y -= $index === 0 ? 34 : 25;
            }
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($commands)." >>\nstream\n{$commands}endstream",
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $number = $index + 1;
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
        $pdf .= 'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }
}

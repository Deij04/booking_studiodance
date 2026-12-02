<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class PaymentImageController extends Controller
{
    public function show(string $filename)
    {
        abort_unless(preg_match('/\A[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp)\z/i', $filename), 404);
        $path = 'payment-methods/'.$filename;
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

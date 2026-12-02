<?php

namespace App\Services;

use App\Mail\PaymentAcceptedMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentAcceptanceNotifier
{
    public function send(User $user, string $type, string $item, float $amount, float $total, float $paid): void
    {
        try {
            Mail::to($user->email)->send(new PaymentAcceptedMail([
                'customer' => $user->name,
                'type' => $type,
                'item' => $item,
                'amount' => $amount,
                'total' => $total,
                'paid' => $paid,
                'remaining' => max(0, $total - $paid),
            ]));
        } catch (\Throwable $exception) {
            Log::warning('Payment acceptance email could not be sent.', [
                'user_id' => $user->id,
                'type' => $type,
                'exception' => $exception::class,
            ]);
        }
    }
}

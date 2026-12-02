<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = ['bank_name', 'bank_account_number', 'bank_account_name', 'qris_image'];

    public static function current(): self
    {
        return static::query()->first() ?? new self([
            'bank_name' => config('booking.bank_name'),
            'bank_account_number' => config('booking.bank_account_number'),
            'bank_account_name' => config('booking.bank_account_name'),
            'qris_image' => config('booking.qris_image'),
        ]);
    }
}

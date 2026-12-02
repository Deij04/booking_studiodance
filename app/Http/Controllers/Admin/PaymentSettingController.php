<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentSettingController extends Controller
{
    public function edit()
    {
        return view('admin.payment-settings.edit', ['settings' => PaymentSetting::current()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $settings = PaymentSetting::query()->first() ?? new PaymentSetting();
        if ($request->hasFile('qris_image')) {
            $oldImage = $settings->qris_image;
            $data['qris_image'] = $request->file('qris_image')->store('payment-methods', 'public');
            if ($oldImage && str_starts_with($oldImage, 'payment-methods/')) Storage::disk('public')->delete($oldImage);
        }
        $settings->fill($data)->save();

        return to_route('admin.payment-settings.edit')->with('success', 'Informasi rekening dan QRIS berhasil diperbarui.');
    }
}

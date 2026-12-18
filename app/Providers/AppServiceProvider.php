<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => in_array($user->role, ['admin', 'super_admin'], true));
        Gate::define('manage-payment-settings', fn (User $user): bool => $user->role === 'super_admin');
        try {
            if (Schema::hasTable('payment_settings') && ($settings = \App\Models\PaymentSetting::query()->first())) {
                config(['booking.bank_name' => $settings->bank_name, 'booking.bank_account_number' => $settings->bank_account_number,
                    'booking.bank_account_name' => $settings->bank_account_name,
                    'booking.qris_image' => $settings->qris_image && str_starts_with($settings->qris_image, 'payment-methods/')
                        ? url('/payment-image/'.rawurlencode(basename($settings->qris_image)))
                        : $settings->qris_image]);
            }
        } catch (\Throwable) {
            // Keep environment defaults available during initial setup and migrations.
        }
    }
}

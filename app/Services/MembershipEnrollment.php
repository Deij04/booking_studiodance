<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MembershipEnrollment
{
    public function create(array $data): Membership
    {
        return DB::transaction(function () use ($data) {
            $user = User::lockForUpdate()->findOrFail($data['user_id']);
            $plan = MembershipPlan::lockForUpdate()->findOrFail($data['membership_plan_id']);
            if ($user->role !== 'customer' || $user->status !== 'active' || $plan->status !== 'active') {
                throw ValidationException::withMessages(['membership_plan_id' => 'Pilih customer dan paket yang masih aktif.']);
            }
            if ($user->memberships()->where(fn ($query) => $query
                ->where('status', 'pending')
                ->orWhere(fn ($active) => $active->where('status', 'active')
                    ->where(fn ($period) => $period->whereNull('end_date')->orWhereDate('end_date', '>=', today()))))
                ->exists()) {
                throw ValidationException::withMessages(['membership_plan_id' => 'Customer masih memiliki pengajuan tertunda atau membership aktif. Pengajuan baru hanya dapat dibuat setelah membership sebelumnya dibatalkan atau berakhir.']);
            }
            if (empty($data['start_date'])) {
                return Membership::create([
                    'user_id' => $user->id, 'membership_plan_id' => $plan->id,
                    'studio_id' => $plan->studio_id, 'quota_minutes' => ($plan->quota_hours ?? 0) * 60, 'free_classes' => $plan->free_classes, 'class_quota' => $plan->class_quota,
                    'start_date' => null, 'end_date' => null,
                    'price' => $plan->price, 'payment_status' => 'unpaid', 'status' => 'pending',
                ]);
            }
            $end = Carbon::parse($data['start_date'])->addDays($plan->duration_days - 1)->toDateString();
            return Membership::create([
                'user_id' => $user->id, 'membership_plan_id' => $plan->id,
                    'studio_id' => $plan->studio_id, 'quota_minutes' => ($plan->quota_hours ?? 0) * 60, 'free_classes' => $plan->free_classes, 'class_quota' => $plan->class_quota,
                'start_date' => $data['start_date'], 'end_date' => $end,
                'price' => $plan->price, 'payment_status' => 'unpaid', 'status' => 'pending',
            ]);
        });
    }
}

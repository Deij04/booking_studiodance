<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ClassRegistration;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentSummary;
use App\Services\InvoicePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HistoryReservationController extends Controller
{
    private function owned(Request $request, string $type, int $id): Booking|ClassRegistration
    {
        abort_unless(in_array($type, ['studio', 'class']), 404);
        $query = $type === 'studio' ? Booking::query() : ClassRegistration::query();
        return $query->where('user_id', $request->user()->id)->findOrFail($id);
    }

    public function show(Request $request, string $type, int $id)
    {
        $record = $this->owned($request, $type, $id);
        $record->load($type === 'studio' ? ['studio', 'payment', 'settlement'] : ['classSchedule.danceClass', 'classSchedule.studio', 'payment', 'settlement']);
        $schedule = $type === 'studio' ? $record : $record->classSchedule;
        $title = $type === 'studio' ? $schedule?->studio?->name : $schedule?->danceClass?->name;
        $summary = app(PaymentSummary::class)->for($record);
        return view('user.account.reservation-detail', compact('record', 'type', 'schedule', 'title', 'summary'));
    }

    public function invoice(Request $request, Payment $payment)
    {
        abort_unless($payment->verification_status === 'verified', 404);
        $payment->load(['booking.user', 'booking.studio', 'classRegistration.user', 'classRegistration.classSchedule.danceClass', 'classRegistration.classSchedule.studio']);
        $record = $payment->booking ?? $payment->classRegistration;
        abort_unless($record && $record->user_id === $request->user()->id, 404);
        $title = $payment->booking?->studio?->name ?? $payment->classRegistration?->classSchedule?->danceClass?->name ?? 'Reservasi';
        $code = $payment->booking?->booking_code ?? ('CLS-'.$payment->class_registration_id);
        $total = (float) ($payment->booking?->total_price ?? $payment->classRegistration?->price ?? 0);
        $paid = (float) $record->payments()->where('verification_status', 'verified')->sum('amount');
        $pdf = InvoicePdf::render([
            'code' => $code,
            'payment_id' => $payment->id,
            'date' => ($payment->verified_at ?? $payment->updated_at)->timezone('Asia/Makassar')->format('d/m/Y H:i'),
            'customer' => $record->user->name,
            'email' => $record->user->email,
            'title' => $title,
            'stage' => Payment::STAGES[$payment->payment_stage] ?? $payment->payment_stage,
            'method' => Booking::PAYMENT_METHODS[$payment->payment_method] ?? $payment->payment_method,
            'amount' => $payment->amount,
            'total' => $total,
            'paid' => $paid,
            'remaining' => max(0, $total - $paid),
        ]);

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="invoice-'.$code.'-'.$payment->id.'.pdf"']);
    }

    public function settle(Request $request, string $type, int $id)
    {
        $this->owned($request, $type, $id);
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Booking::ONLINE_PAYMENT_METHODS))],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ]);
        $path = $request->file('payment_proof')->store('settlement-proofs', 'local');
        abort_if(!$path, 500, 'Bukti pembayaran gagal disimpan.');
        try {
            $oldPath = DB::transaction(function () use ($request, $type, $id, $data, $path) {
                $record = $this->owned($request, $type, $id);
                $record = $record->newQuery()->lockForUpdate()->findOrFail($record->id);
                $summary = app(PaymentSummary::class)->for($record);
                if (!$summary['canSettle']) throw ValidationException::withMessages(['payment_proof' => 'Pelunasan hanya dapat diajukan setelah DP diverifikasi dan reservasi dikonfirmasi. Periksa apakah pelunasan sudah diajukan.']);
                $values = [
                    'amount' => $summary['remaining'], 'payment_method' => $data['payment_method'], 'payment_proof' => $path,
                    'verification_status' => 'pending', 'payment_stage' => 'settlement', 'verified_by' => null, 'verified_by_name' => null, 'verified_at' => null,
                ];
                $record->settlements()->create($values);
                return null;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($oldPath && str_starts_with($oldPath, 'settlement-proofs/')) Storage::disk('local')->delete($oldPath);
        return back()->with('success', 'Pelunasan diajukan. Pembayaran sebelumnya tetap tercatat, pelunasan menunggu verifikasi admin.');
    }
}

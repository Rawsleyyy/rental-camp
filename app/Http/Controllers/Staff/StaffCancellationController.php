<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Cancellation;
use App\Services\ActivityLogger;
use App\Services\BookingExpirationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffCancellationController extends Controller
{
    /**
     * List all cancellation requests ordered by pending status first.
     */
    public function index(): View
    {
        BookingExpirationService::cancelExpired();

        $cancellations = Cancellation::with(['booking.user', 'booking.bookingItems.item', 'user'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('staff.cancellations.index', compact('cancellations'));
    }

    /**
     * Confirm and process a pending cancellation request (no rejection allowed to avoid looping).
     */
    public function approve(Request $request, Cancellation $cancellation): RedirectResponse
    {
        if ($cancellation->status !== 'pending') {
            return back()->with('error', 'Pengajuan pembatalan ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'refund_amount' => ['nullable', 'integer', 'min:0'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $booking = $cancellation->booking;
        $refundAmount = (int) ($validated['refund_amount'] ?? 0);

        DB::transaction(function () use ($cancellation, $booking, $refundAmount, $validated) {
            $cancellation->update([
                'status' => 'approved',
                'refund_amount' => $refundAmount,
                'admin_notes' => $validated['admin_notes'] ?: 'Pembatalan dikonfirmasi oleh Staff.',
            ]);

            if ($booking) {
                $booking->update([
                    'status' => 'cancelled',
                    'payment_deadline_at' => null,
                ]);
            }
        });

        $code = $booking?->booking_code ?? "#{$cancellation->booking_id}";
        ActivityLogger::log(
            'APPROVE_CANCELLATION',
            "Mengonfirmasi pembatalan booking {$code} dengan refund Rp " . number_format($refundAmount, 0, ',', '.') . '.'
        );

        return back()->with('success', "Pembatalan booking {$code} telah dikonfirmasi.");
    }
}

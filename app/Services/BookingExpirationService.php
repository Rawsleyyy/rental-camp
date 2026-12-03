<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Cancellation;
use Illuminate\Support\Facades\DB;

class BookingExpirationService
{
    public const DEFAULT_PAYMENT_MINUTES = 20;

    /**
     * Allowed selectable payment deadline durations (minutes).
     *
     * @var array<int, int>
     */
    public const ALLOWED_PAYMENT_MINUTES = [10, 20];

    /**
     * Auto-cancel approved bookings whose payment deadline has elapsed,
     * including legacy approved bookings with no deadline older than default window.
     */
    public static function cancelExpired(): int
    {
        $now = now();
        $legacyCutoff = $now->copy()->subMinutes(self::DEFAULT_PAYMENT_MINUTES);
        $todayString = today()->toDateString();

        $expiredIds = Booking::query()
            ->where('status', 'approved')
            ->where(function ($query) use ($now, $legacyCutoff, $todayString) {
                $query->where(function ($q) use ($now) {
                    $q->whereNotNull('payment_deadline_at')
                        ->where('payment_deadline_at', '<=', $now);
                })->orWhere(function ($q) use ($legacyCutoff, $todayString) {
                    $q->whereNull('payment_deadline_at')
                        ->where(function ($legacyQuery) use ($legacyCutoff, $todayString) {
                            $legacyQuery->where('updated_at', '<=', $legacyCutoff)
                                ->orWhereDate('end_date', '<', $todayString);
                        });
                });
            })
            ->pluck('id')
            ->all();

        if ($expiredIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($expiredIds) {
            $updated = Booking::query()
                ->whereIn('id', $expiredIds)
                ->where('status', 'approved')
                ->update([
                    'status' => 'cancelled',
                    'payment_deadline_at' => null,
                    'rejection_reason' => 'Dibatalkan otomatis oleh sistem karena melewati batas waktu pembayaran.',
                ]);

            Cancellation::query()
                ->whereIn('booking_id', $expiredIds)
                ->where('status', 'pending')
                ->update([
                    'status' => 'approved',
                    'refund_amount' => 0,
                    'admin_notes' => 'Booking dibatalkan otomatis karena melewati batas waktu pembayaran.',
                ]);

            return $updated;
        });
    }
}

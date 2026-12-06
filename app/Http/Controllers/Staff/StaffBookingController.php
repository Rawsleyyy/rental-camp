<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\DamageReport;
use App\Models\Item;
use App\Services\ActivityLogger;
use App\Services\BookingExpirationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffBookingController extends Controller
{
    /**
     * List bookings with status tabs and search filter.
     */
    public function index(Request $request): View
    {
        BookingExpirationService::cancelExpired();

        $status = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('q', ''));

        $counts = [
            'all' => Booking::count(),
            'pending' => Booking::where('status', 'pending')->count(),
            'waiting_verification' => Booking::where('status', 'waiting_verification')->count(),
            'approved' => Booking::where('status', 'approved')->count(),
            'confirmed' => Booking::where('status', 'confirmed')->count(),
            'ongoing' => Booking::where('status', 'ongoing')->count(),
            'returned' => Booking::where('status', 'returned')->count(),
            'closed' => Booking::whereIn('status', ['rejected', 'cancelled'])->count(),
        ];

        $query = Booking::with(['user', 'bookingItems.item'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($status === 'closed') {
            $query->whereIn('status', ['rejected', 'cancelled']);
        } elseif ($status !== 'all' && $status !== '') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->paginate(12)->withQueryString();

        return view('staff.bookings.index', compact('bookings', 'status', 'search', 'counts'));
    }

    /**
     * Basecamp QR Scanner & Quick Booking Lookup (/staff/scan).
     */
    public function scan(Request $request): View|RedirectResponse
    {
        BookingExpirationService::cancelExpired();

        $rawCode = trim((string) $request->input('booking_code', ''));
        $code = ltrim($rawCode, '#');
        $notFoundCode = null;

        if ($code !== '') {
            $booking = Booking::where('booking_code', $code)->first();

            if ($booking) {
                return redirect()
                    ->route('staff.bookings.show', $booking)
                    ->with('success', "QR Code {$booking->booking_code} berhasil dipindai! Silakan cek daftar perlengkapan & proses transaksi.");
            }

            $notFoundCode = $code;
        }

        $readyBookings = Booking::with(['user', 'bookingItems.item'])
            ->where('status', 'confirmed')
            ->orderBy('start_date')
            ->take(10)
            ->get();

        $ongoingBookings = Booking::with(['user', 'bookingItems.item'])
            ->where('status', 'ongoing')
            ->orderBy('end_date')
            ->take(10)
            ->get();

        return view('staff.scan', compact('readyBookings', 'ongoingBookings', 'notFoundCode', 'code'));
    }

    /**
     * Display detailed view of a booking and Staff action panels.
     */
    public function show(Booking $booking): View
    {
        BookingExpirationService::cancelExpired();
        $booking->refresh();
        $booking->load(['user', 'handoverStaff', 'bookingItems.item', 'cancellations', 'damageReports.item']);

        return view('staff.bookings.show', compact('booking'));
    }

    /**
     * Approve a pending booking, generate a 3-digit unique code, and set 10/20 minute payment deadline.
     */
    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'Hanya booking berstatus Pending yang dapat disetujui.');
        }

        $validated = $request->validate([
            'payment_duration' => ['nullable', 'integer', 'in:10,20'],
        ]);

        $duration = (int) ($validated['payment_duration'] ?? BookingExpirationService::DEFAULT_PAYMENT_MINUTES);
        $uniqueCode = random_int(100, 999);

        $booking->update([
            'status' => 'approved',
            'unique_code' => $uniqueCode,
            'payment_deadline_at' => now()->addMinutes($duration),
            'rejection_reason' => null,
        ]);

        ActivityLogger::log(
            'ACC_BOOKING',
            "Menyetujui pengajuan sewa {$booking->booking_code} dengan kode unik {$uniqueCode} (batas bayar {$duration} menit)."
        );

        return back()->with('success', "Booking {$booking->booking_code} disetujui (ACC) dengan kode unik {$uniqueCode}. Batas waktu bayar: {$duration} menit.");
    }

    /**
     * Reject a pending booking with mandatory reason.
     */
    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'Hanya booking berstatus Pending yang dapat ditolak.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $booking->update([
            'status' => 'rejected',
            'payment_deadline_at' => null,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        ActivityLogger::log(
            'REJECT_BOOKING',
            "Menolak pengajuan sewa {$booking->booking_code}. Alasan: {$validated['rejection_reason']}"
        );

        return back()->with('success', "Booking {$booking->booking_code} telah ditolak.");
    }

    /**
     * Manually cancel an approved booking ONLY after its payment deadline has elapsed (prevents staff human error).
     */
    public function cancelUnpaid(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'approved') {
            return back()->with('error', 'Hanya booking berstatus Menunggu Pembayaran (Belum Bayar) yang dapat dibatalkan melalui aksi ini.');
        }

        $stillWithinWindow = $booking->payment_deadline_at
            ? ! $booking->isPaymentExpired()
            : ($booking->updated_at && $booking->updated_at->greaterThan(now()->subMinutes(BookingExpirationService::DEFAULT_PAYMENT_MINUTES))
                && (! $booking->end_date || ! $booking->end_date->copy()->startOfDay()->lt(today())));

        if ($stillWithinWindow) {
            return back()->with('error', 'Transaksi belum dapat dibatalkan oleh Staff selama batas waktu pembayaran penyewa masih berlangsung. Tunggu hingga penyewa membayar atau melewati batas waktu.');
        }

        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            $reason = 'Dibatalkan oleh Staff karena melewati batas waktu pembayaran.';
        }

        $booking->update([
            'status' => 'cancelled',
            'payment_deadline_at' => null,
            'rejection_reason' => $reason,
        ]);

        ActivityLogger::log(
            'CANCEL_UNPAID_BOOKING',
            "Membatalkan transaksi belum bayar kedaluwarsa {$booking->booking_code}. Alasan: {$reason}"
        );

        return back()->with('success', "Transaksi {$booking->booking_code} berhasil dibatalkan dan stok alat kembali tersedia.");
    }

    /**
     * Verify uploaded payment proof as valid -> status becomes confirmed.
     */
    public function verifyPayment(Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'waiting_verification') {
            return back()->with('error', 'Booking ini tidak sedang menunggu verifikasi pembayaran.');
        }

        $booking->update([
            'status' => 'confirmed',
            'paid_at' => now(),
            'payment_deadline_at' => null,
            'payment_rejection_reason' => null,
        ]);

        ActivityLogger::log(
            'VERIFY_PAYMENT',
            "Memverifikasi pembayaran booking {$booking->booking_code} (Pengirim: {$booking->payment_sender_name}, Metode: {$booking->payment_method})."
        );

        return back()->with('success', "Pembayaran {$booking->booking_code} dinyatakan valid. Status kini Confirmed.");
    }

    /**
     * Reject uploaded payment proof -> return status to approved with a fresh payment window.
     */
    public function rejectPayment(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'waiting_verification') {
            return back()->with('error', 'Booking ini tidak sedang menunggu verifikasi pembayaran.');
        }

        $validated = $request->validate([
            'payment_rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'payment_rejection_reason.required' => 'Alasan penolakan bukti pembayaran wajib diisi.',
        ]);

        $booking->update([
            'status' => 'approved',
            'payment_deadline_at' => now()->addMinutes(BookingExpirationService::DEFAULT_PAYMENT_MINUTES),
            'payment_rejection_reason' => $validated['payment_rejection_reason'],
        ]);

        ActivityLogger::log(
            'REJECT_PAYMENT',
            "Menolak bukti pembayaran {$booking->booking_code}. Alasan: {$validated['payment_rejection_reason']}"
        );

        return back()->with('success', "Bukti pembayaran {$booking->booking_code} ditolak dan dikembalikan ke penyewa dengan batas upload ulang 20 menit.");
    }

    /**
     * Check-out / hand over gear at basecamp -> status becomes ongoing & persists handover checklist.
     */
    public function checkoutGear(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'confirmed') {
            return back()->with('error', 'Hanya booking berstatus Confirmed yang siap diserahkan.');
        }

        $booking->load('bookingItems');
        $now = now();

        if ($request->boolean('from_checklist')) {
            $validated = $request->validate([
                'checked_items' => ['required', 'array'],
                'checked_items.*' => ['integer'],
                'item_notes' => ['nullable', 'array'],
                'item_notes.*' => ['nullable', 'string', 'max:255'],
            ], [
                'checked_items.required' => 'Semua item pada checklist wajib dicentang sebelum diserahkan ke penyewa.',
            ]);

            $checkedIds = collect($validated['checked_items'])->map(fn ($id) => (int) $id)->all();
            $requiredIds = $booking->bookingItems->pluck('id')->all();
            $missingIds = array_diff($requiredIds, $checkedIds);

            if ($missingIds !== []) {
                return back()
                    ->withInput()
                    ->with('error', 'Harap centang semua item perlengkapan pada checklist serah terima sebelum menyerahkan alat.');
            }

            $itemNotes = $validated['item_notes'] ?? [];

            DB::transaction(function () use ($booking, $itemNotes, $now) {
                foreach ($booking->bookingItems as $bookingItem) {
                    $note = trim((string) ($itemNotes[$bookingItem->id] ?? ''));
                    $bookingItem->update([
                        'is_handover_checked' => true,
                        'handover_notes' => $note !== '' ? $note : 'Kondisi fisik, kelengkapan & kebersihan oke',
                        'handover_checked_at' => $now,
                    ]);
                }

                $booking->update([
                    'status' => 'ongoing',
                    'picked_up_at' => $now,
                    'handover_staff_id' => Auth::id(),
                ]);
            });
        } else {
            DB::transaction(function () use ($booking, $now) {
                foreach ($booking->bookingItems as $bookingItem) {
                    $bookingItem->update([
                        'is_handover_checked' => true,
                        'handover_notes' => $bookingItem->handover_notes ?: 'Dicek & diserahkan petugas basecamp',
                        'handover_checked_at' => $now,
                    ]);
                }

                $booking->update([
                    'status' => 'ongoing',
                    'picked_up_at' => $now,
                    'handover_staff_id' => Auth::id(),
                ]);
            });
        }

        $checkedCount = $booking->bookingItems->count();
        ActivityLogger::log(
            'CHECKOUT_GEAR',
            "Menyerahkan alat sewa di basecamp untuk booking {$booking->booking_code} ({$checkedCount} item terverifikasi checklist)."
        );

        return back()->with('success', "Alat untuk {$booking->booking_code} lolos checklist ({$checkedCount} item) dan resmi diserahkan ke penyewa.");
    }

    /**
     * Process return of ongoing rental with per-item damage inspection, stock deduction, and late fees.
     */
    public function processReturn(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'ongoing') {
            return back()->with('error', 'Hanya booking berstatus Sedang Disewa (Ongoing) yang dapat diproses pengembaliannya.');
        }

        $booking->load('bookingItems.item');

        $returnedAtRaw = $request->validate([
            'returned_at' => ['required', 'date'],
        ])['returned_at'];

        $returnedDate = Carbon::parse($returnedAtRaw)->startOfDay();
        $endDate = $booking->end_date->copy()->startOfDay();

        $isLate = false;
        $lateDays = 0;
        $lateFee = 0;

        if ($returnedDate->gt($endDate)) {
            $isLate = true;
            $lateDays = (int) $endDate->diffInDays($returnedDate);
            $dailyAverage = (float) $booking->total_price / max(1, (int) $booking->total_days);
            $lateFee = (int) round($dailyAverage * $lateDays);
        }

        $severityRank = [
            'baik' => 0,
            'rusak_ringan' => 1,
            'rusak_berat' => 2,
            'hilang' => 3,
        ];

        if ($request->has('return_items')) {
            $validated = $request->validate([
                'returned_at' => ['required', 'date'],
                'damage_is_paid' => ['nullable', 'boolean'],
                'return_items' => ['required', 'array'],
                'return_items.*.condition' => ['required', 'in:baik,rusak_ringan,rusak_berat,hilang'],
                'return_items.*.damaged_quantity' => ['nullable', 'integer', 'min:1'],
                'return_items.*.damage_fee' => ['nullable', 'integer', 'min:0'],
                'return_items.*.damage_notes' => ['nullable', 'string', 'max:1000'],
                'return_items.*.deduct_stock' => ['nullable', 'boolean'],
            ]);

            $returnItemsInput = $validated['return_items'];
            $itemErrors = [];
            $preparedReports = [];
            $totalDamageFee = 0;
            $overallCondition = 'baik';

            foreach ($booking->bookingItems as $bi) {
                $entry = $returnItemsInput[$bi->id] ?? ['condition' => 'baik'];
                $itemCondition = $entry['condition'] ?? 'baik';

                if (($severityRank[$itemCondition] ?? 0) > ($severityRank[$overallCondition] ?? 0)) {
                    $overallCondition = $itemCondition;
                }

                if ($itemCondition === 'baik') {
                    continue;
                }

                $damagedQty = (int) ($entry['damaged_quantity'] ?? 1);
                if ($damagedQty < 1 || $damagedQty > $bi->quantity) {
                    $itemErrors["return_items.{$bi->id}.damaged_quantity"] = "Jumlah unit bermasalah untuk {$bi->item?->name} harus antara 1 dan {$bi->quantity} unit.";
                }

                $notes = trim((string) ($entry['damage_notes'] ?? ''));
                if (mb_strlen($notes) < 3) {
                    $itemErrors["return_items.{$bi->id}.damage_notes"] = "Keterangan kerusakan/kehilangan wajib diisi untuk {$bi->item?->name} (minimal 3 karakter).";
                }

                $fee = max(0, (int) ($entry['damage_fee'] ?? 0));
                $shouldDeduct = array_key_exists('deduct_stock', $entry)
                    ? filter_var($entry['deduct_stock'], FILTER_VALIDATE_BOOLEAN)
                    : in_array($itemCondition, ['rusak_berat', 'hilang'], true);

                $totalDamageFee += $fee;

                $preparedReports[] = [
                    'item_id' => $bi->item_id,
                    'condition' => $itemCondition,
                    'damaged_quantity' => $damagedQty,
                    'stock_deducted' => $shouldDeduct,
                    'description' => $notes,
                    'penalty_fee' => $fee,
                ];
            }

            if ($itemErrors !== []) {
                throw ValidationException::withMessages($itemErrors);
            }

            $isPaid = $totalDamageFee > 0 && $request->boolean('damage_is_paid');

            DB::transaction(function () use ($booking, $returnedAtRaw, $overallCondition, $isLate, $lateDays, $lateFee, $totalDamageFee, $preparedReports, $isPaid) {
                $now = now();

                $booking->update([
                    'status' => 'returned',
                    'returned_at' => Carbon::parse($returnedAtRaw)->setTimeFrom($now),
                    'return_condition' => $overallCondition,
                    'is_late' => $isLate,
                    'late_days' => $lateDays,
                    'late_fee' => $lateFee,
                    'damage_fee' => $totalDamageFee,
                ]);

                foreach ($preparedReports as $report) {
                    if ($report['stock_deducted']) {
                        $item = Item::lockForUpdate()->find($report['item_id']);
                        if ($item) {
                            $item->update([
                                'total_stock' => max(0, (int) $item->total_stock - $report['damaged_quantity']),
                            ]);
                        }
                    }

                    $conditionLabel = match ($report['condition']) {
                        'rusak_berat' => 'Rusak Berat',
                        'hilang' => 'Hilang',
                        default => 'Rusak Ringan',
                    };

                    DamageReport::create([
                        'booking_id' => $booking->id,
                        'item_id' => $report['item_id'],
                        'condition' => $report['condition'],
                        'damaged_quantity' => $report['damaged_quantity'],
                        'stock_deducted' => $report['stock_deducted'],
                        'description' => "Kondisi: {$conditionLabel} ({$report['damaged_quantity']} unit). Catatan: {$report['description']}",
                        'penalty_fee' => $report['penalty_fee'],
                        'is_paid' => $isPaid,
                        'paid_at' => $isPaid ? $now : null,
                    ]);
                }
            });

            $condition = $overallCondition;
            $damageFee = $totalDamageFee;
        } else {
            // Backward-compatible single-item payload handling
            $validated = $request->validate([
                'returned_at' => ['required', 'date'],
                'return_condition' => ['required', 'in:baik,rusak_ringan,rusak_berat,hilang'],
                'damage_fee' => ['nullable', 'integer', 'min:0'],
                'damage_notes' => ['nullable', 'string', 'max:1000'],
                'damaged_item_id' => ['nullable', 'exists:items,id'],
                'damaged_quantity' => ['nullable', 'integer', 'min:1'],
                'damage_is_paid' => ['nullable', 'boolean'],
            ]);

            $condition = $validated['return_condition'];
            $damageFee = $condition === 'baik' ? 0 : (int) ($validated['damage_fee'] ?? 0);
            $notes = trim((string) ($validated['damage_notes'] ?? ''));
            $damagedQty = (int) ($validated['damaged_quantity'] ?? 1);
            $isPaid = $damageFee > 0 && $request->boolean('damage_is_paid');

            DB::transaction(function () use ($booking, $validated, $isLate, $lateDays, $lateFee, $damageFee, $condition, $notes, $damagedQty, $isPaid) {
                $now = now();

                $booking->update([
                    'status' => 'returned',
                    'returned_at' => Carbon::parse($validated['returned_at'])->setTimeFrom($now),
                    'return_condition' => $condition,
                    'is_late' => $isLate,
                    'late_days' => $lateDays,
                    'late_fee' => $lateFee,
                    'damage_fee' => $damageFee,
                ]);

                if ($condition !== 'baik') {
                    $targetItemId = $validated['damaged_item_id']
                        ?? $booking->bookingItems()->value('item_id');

                    if ($targetItemId) {
                        $bookingItem = $booking->bookingItems->firstWhere('item_id', (int) $targetItemId);
                        $maxQty = $bookingItem ? max(1, (int) $bookingItem->quantity) : $damagedQty;
                        $qty = min($damagedQty, $maxQty);
                        $shouldDeduct = in_array($condition, ['rusak_berat', 'hilang'], true);

                        if ($shouldDeduct) {
                            $item = Item::lockForUpdate()->find($targetItemId);
                            if ($item) {
                                $item->update([
                                    'total_stock' => max(0, (int) $item->total_stock - $qty),
                                ]);
                            }
                        }

                        $conditionLabel = str_replace('_', ' ', ucfirst($condition));
                        $description = "Kondisi kembali: {$conditionLabel} ({$qty} unit)." . ($notes !== '' ? " Catatan: {$notes}" : '');

                        DamageReport::create([
                            'booking_id' => $booking->id,
                            'item_id' => $targetItemId,
                            'condition' => $condition,
                            'damaged_quantity' => $qty,
                            'stock_deducted' => $shouldDeduct,
                            'description' => $description,
                            'penalty_fee' => $damageFee,
                            'is_paid' => $isPaid,
                            'paid_at' => $isPaid ? $now : null,
                        ]);
                    }
                }
            });
        }

        $totalPenalty = $lateFee + $damageFee;

        ActivityLogger::log(
            'RETURN_GEAR',
            "Memproses pengembalian {$booking->booking_code} (Kondisi: {$condition}, Terlambat: {$lateDays} hari, Total Denda: Rp " . number_format($totalPenalty, 0, ',', '.') . ').'
        );

        return redirect()
            ->route('staff.bookings.show', $booking)
            ->with('success', "Pengembalian {$booking->booking_code} berhasil dicatat. Total denda: Rp " . number_format($totalPenalty, 0, ',', '.') . '.');
    }

    /**
     * Mark a damage report penalty as paid/settled.
     */
    public function markDamagePaid(DamageReport $damageReport): RedirectResponse
    {
        if ($damageReport->is_paid) {
            return back()->with('error', 'Denda kerusakan ini sudah berstatus Lunas.');
        }

        $damageReport->load(['booking', 'item']);
        $damageReport->update([
            'is_paid' => true,
            'paid_at' => now(),
        ]);

        $code = $damageReport->booking?->booking_code ?? "#{$damageReport->booking_id}";
        $itemName = $damageReport->item?->name ?? 'Alat Camping';

        ActivityLogger::log(
            'PAY_DAMAGE_PENALTY',
            "Mencatat pelunasan denda kerusakan {$itemName} untuk booking {$code} sebesar Rp " . number_format((int) $damageReport->penalty_fee, 0, ',', '.') . '.'
        );

        return back()->with('success', "Denda kerusakan untuk {$itemName} ({$code}) berhasil ditandai Lunas.");
    }
}

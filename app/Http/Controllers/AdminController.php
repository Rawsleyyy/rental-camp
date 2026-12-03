<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Booking;
use App\Models\DamageReport;
use App\Models\Item;
use App\Models\StaffEvaluation;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BookingExpirationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Display the Admin workspace dashboard.
     */
    public function dashboard(): View
    {
        BookingExpirationService::cancelExpired();

        return view('admin.dashboard', [
            'totalAvailableTools' => (int) Item::sum('total_stock'),
            'pendingApprovals' => Booking::where('status', 'pending')->count(),
            'activeRentals' => Booking::whereIn('status', ['confirmed', 'ongoing'])->count(),
            'damageReports' => DamageReport::count(),
            'itemCount' => Item::count(),
            'articleCount' => Article::count(),
            'staffCount' => User::where('role', 'staff')->count(),
            'evaluationCount' => StaffEvaluation::count(),
            'userCount' => User::count(),
            'recentItems' => Item::with('category')->latest()->take(6)->get(),
        ]);
    }

    /**
     * Display rental and cancellation transactions.
     */
    public function bookings(): View
    {
        BookingExpirationService::cancelExpired();

        return view('admin.bookings.index', [
            'bookings' => Booking::with(['user', 'bookingItems.item'])->latest()->paginate(10),
        ]);
    }

    /**
     * Display equipment damage reports.
     */
    public function damageReports(): View
    {
        return view('admin.damage-reports.index', [
            'damageReports' => DamageReport::with(['booking.user', 'item'])->latest()->paginate(10),
        ]);
    }

    /**
     * Mark a damage report penalty as paid/settled from Admin panel.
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

    /**
     * Display staff and admin activity logs.
     */
    public function activityLogs(): View
    {
        return view('admin.activity-logs.index', [
            'activityLogs' => ActivityLog::with('user')->latest()->paginate(12),
        ]);
    }
}

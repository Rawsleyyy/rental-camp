<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\StaffEvaluation;
use App\Services\BookingExpirationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StaffController extends Controller
{
    /**
     * Display the Staff workspace dashboard with real-time operational metrics and admin evaluations.
     */
    public function dashboard(): View
    {
        BookingExpirationService::cancelExpired();

        $today = today();

        $pendingCount = Booking::where('status', 'pending')->count();
        $waitingVerificationCount = Booking::where('status', 'waiting_verification')->count();
        $ongoingCount = Booking::where('status', 'ongoing')->count();
        $overdueCount = Booking::where('status', 'ongoing')
            ->whereDate('end_date', '<', $today)
            ->count();

        $ongoingBookings = Booking::with(['user', 'bookingItems.item'])
            ->where('status', 'ongoing')
            ->orderBy('end_date')
            ->get();

        $evaluationQuery = StaffEvaluation::query()
            ->with('admin')
            ->where('staff_id', Auth::id());

        $totalEvaluationsCount = (clone $evaluationQuery)->count();
        $averageEvaluationScore = $totalEvaluationsCount > 0
            ? round((float) (clone $evaluationQuery)->avg('overall_rating'), 2)
            : null;
        $latestEvaluations = $evaluationQuery->latest()->take(5)->get();

        return view('staff.dashboard', compact(
            'pendingCount',
            'waitingVerificationCount',
            'ongoingCount',
            'overdueCount',
            'ongoingBookings',
            'latestEvaluations',
            'averageEvaluationScore',
            'totalEvaluationsCount'
        ));
    }

    /**
     * Display overdue/active unreturned bookings and completed return history.
     */
    public function returns(): View
    {
        $ongoingBookings = Booking::with(['user', 'bookingItems.item'])
            ->where('status', 'ongoing')
            ->orderBy('end_date')
            ->get();

        $returnedBookings = Booking::with(['user', 'bookingItems.item', 'damageReports'])
            ->where('status', 'returned')
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('staff.returns', compact('ongoingBookings', 'returnedBookings'));
    }
}

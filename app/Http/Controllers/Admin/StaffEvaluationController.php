<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffEvaluation;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffEvaluationController extends Controller
{
    public function index(): View
    {
        $staffMembers = User::query()
            ->where('role', 'staff')
            ->withCount('staffEvaluations')
            ->withAvg('staffEvaluations', 'overall_rating')
            ->with(['staffEvaluations' => fn ($q) => $q->latest()->limit(1)])
            ->orderBy('name')
            ->get();

        $evaluations = StaffEvaluation::with(['staff', 'admin'])
            ->latest()
            ->paginate(10);

        return view('admin.staff-evaluations.index', compact('staffMembers', 'evaluations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'staff')),
            ],
            'period' => ['required', 'string', 'max:60'],
            'discipline_score' => ['required', 'integer', 'min:1', 'max:5'],
            'service_score' => ['required', 'integer', 'min:1', 'max:5'],
            'accuracy_score' => ['required', 'integer', 'min:1', 'max:5'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'staff_id.required' => 'Pilih anggota Staff yang akan dinilai.',
            'staff_id.exists' => 'Akun yang dipilih bukan anggota Staff.',
            'period.required' => 'Periode penilaian wajib diisi.',
        ]);

        $overallRating = round(
            ((int) $validated['discipline_score']
            + (int) $validated['service_score']
            + (int) $validated['accuracy_score']) / 3,
            2
        );

        $evaluation = StaffEvaluation::create([
            'staff_id' => $validated['staff_id'],
            'admin_id' => Auth::id(),
            'period' => $validated['period'],
            'discipline_score' => (int) $validated['discipline_score'],
            'service_score' => (int) $validated['service_score'],
            'accuracy_score' => (int) $validated['accuracy_score'],
            'overall_rating' => $overallRating,
            'notes' => $validated['notes'] ?? null,
        ]);

        $staffUser = User::find($validated['staff_id']);

        ActivityLogger::log(
            'EVALUATE_STAFF',
            "Memberikan penilaian kinerja untuk {$staffUser?->name} (Periode: {$evaluation->period}, Skor: {$overallRating}/5)."
        );

        return redirect()
            ->route('admin.staff-evaluations.index')
            ->with('success', "Penilaian kinerja untuk {$staffUser?->name} ({$overallRating}/5.00) berhasil disimpan dan langsung tampil di dashboard Staff.");
    }

    public function destroy(StaffEvaluation $staffEvaluation): RedirectResponse
    {
        $staffEvaluation->load('staff');
        $staffName = $staffEvaluation->staff?->name ?? 'Staff';
        $period = $staffEvaluation->period;

        $staffEvaluation->delete();

        ActivityLogger::log(
            'DELETE_STAFF_EVALUATION',
            "Menghapus penilaian kinerja {$staffName} periode {$period}."
        );

        return redirect()
            ->route('admin.staff-evaluations.index')
            ->with('success', "Penilaian untuk {$staffName} periode {$period} berhasil dihapus.");
    }
}

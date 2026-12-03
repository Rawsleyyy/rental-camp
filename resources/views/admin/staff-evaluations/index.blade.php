<x-app-layout>
    <x-admin-hero
        eyebrow="Pack & Pitch / Penilaian Kinerja"
        title="Penilaian Kinerja Staff"
        subtitle="Berikan evaluasi berkala kepada tim Staff operasional basecamp; skor dan catatan langsung tampil pada dashboard masing-masing Staff."
        actionLabel="← Kembali ke Dashboard"
        :actionHref="route('admin.dashboard')"
    />

    <x-admin-flash />

    <div
        x-data="{
            selectedStaffId: @js(old('staff_id', $staffMembers->first()?->id)),
            discipline: {{ (int) old('discipline_score', 5) }},
            service: {{ (int) old('service_score', 5) }},
            accuracy: {{ (int) old('accuracy_score', 5) }},
            get avgRating() {
                return ((Number(this.discipline) + Number(this.service) + Number(this.accuracy)) / 3).toFixed(2);
            }
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-8"
    >
        <!-- Left: Staff Summary Cards -->
        <div data-aos="fade-up" class="lg:col-span-5 space-y-4">
            <div class="bg-white rounded-3xl border border-canvas-border shadow-sm p-6">
                <h2 class="font-display text-lg font-bold text-ink">Ringkasan Performa Tim Staff</h2>
                <p class="text-xs text-ink-muted mt-0.5">Klik kartu Staff untuk langsung memilih target penilaian di sebelah kanan.</p>

                <div class="mt-4 space-y-3">
                    @forelse ($staffMembers as $staff)
                        @php
                            $avg = $staff->staff_evaluations_avg_overall_rating
                                ? number_format((float) $staff->staff_evaluations_avg_overall_rating, 2)
                                : null;
                            $latest = $staff->staffEvaluations->first();
                        @endphp
                        <button
                            type="button"
                            @click="selectedStaffId = '{{ $staff->id }}'"
                            :class="String(selectedStaffId) === '{{ $staff->id }}' ? 'border-meadow-500 bg-meadow-50/70 ring-1 ring-meadow-500/30' : 'border-canvas-border bg-canvas-warm/50 hover:border-meadow-300'"
                            class="w-full text-left rounded-2xl border p-4 transition flex items-center justify-between gap-4"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ink truncate">{{ $staff->name }}</p>
                                <p class="text-xs text-ink-muted truncate">{{ $staff->email }}</p>
                                @if ($latest)
                                    <p class="text-[11px] text-earth-700 font-medium mt-1">
                                        Terakhir: {{ $latest->period }} ({{ number_format($latest->overall_rating, 2) }}/5)
                                    </p>
                                @else
                                    <p class="text-[11px] text-ink-muted mt-1">Belum pernah dinilai</p>
                                @endif
                            </div>
                            <div class="text-right shrink-0">
                                @if ($avg !== null)
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-meadow-500 text-white text-xs font-bold">
                                        &#9733; {{ $avg }}
                                    </span>
                                    <span class="block text-[10px] text-ink-muted mt-1">{{ $staff->staff_evaluations_count }} ulasan</span>
                                @else
                                    <span class="inline-flex px-3 py-1 rounded-full bg-white border border-canvas-border text-[11px] font-semibold text-ink-muted">
                                        Baru
                                    </span>
                                @endif
                            </div>
                        </button>
                    @empty
                        <div class="rounded-2xl border border-canvas-border bg-canvas-warm p-6 text-center text-xs text-ink-muted">
                            Belum ada akun dengan role Staff. Tambahkan Staff di menu Manajemen Akun.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right: Submit Evaluation Form -->
        <div data-aos="fade-up" data-aos-delay="80" class="lg:col-span-7 bg-white rounded-3xl border border-canvas-border shadow-sm p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-canvas-border/70">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-earth-600">Formulir Evaluasi</p>
                    <h2 class="font-display text-xl font-bold text-ink mt-0.5">Input Penilaian Kinerja Staff</h2>
                </div>
                <div class="rounded-2xl bg-meadow-50 border border-meadow-200 px-4 py-2 text-right">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-meadow-700">Rata-Rata Skor</p>
                    <p class="font-display text-xl font-bold text-meadow-700">
                        &#9733; <span x-text="avgRating"></span> <span class="text-xs font-normal text-ink-muted">/ 5.00</span>
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.staff-evaluations.store') }}" class="mt-6 space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="staff_id" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Pilih Anggota Staff <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="staff_id"
                            name="staff_id"
                            x-model="selectedStaffId"
                            required
                            class="w-full rounded-xl border-canvas-border bg-canvas-warm/60 text-sm text-ink focus:bg-white focus:border-meadow-500 focus:ring-meadow-500"
                        >
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->email }})</option>
                            @endforeach
                        </select>
                        @error('staff_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="period" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Periode Penilaian <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="period"
                            name="period"
                            value="{{ old('period', now()->translatedFormat('F Y')) }}"
                            required
                            placeholder="Contoh: Desember 2026"
                            class="w-full rounded-xl border-canvas-border bg-canvas-warm/60 text-sm text-ink focus:bg-white focus:border-meadow-500 focus:ring-meadow-500"
                        >
                        @error('period')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl bg-canvas-warm border border-canvas-border p-4">
                        <label for="discipline_score" class="block text-xs font-bold text-ink mb-2">Kedisiplinan (1&ndash;5)</label>
                        <select id="discipline_score" name="discipline_score" x-model.number="discipline" class="w-full rounded-xl border-canvas-border bg-white text-sm text-ink focus:border-meadow-500 focus:ring-meadow-500">
                            <option value="5">5 - Sangat Disiplin</option>
                            <option value="4">4 - Disiplin</option>
                            <option value="3">3 - Cukup</option>
                            <option value="2">2 - Kurang</option>
                            <option value="1">1 - Sangat Kurang</option>
                        </select>
                    </div>

                    <div class="rounded-2xl bg-canvas-warm border border-canvas-border p-4">
                        <label for="service_score" class="block text-xs font-bold text-ink mb-2">Pelayanan Penyewa (1&ndash;5)</label>
                        <select id="service_score" name="service_score" x-model.number="service" class="w-full rounded-xl border-canvas-border bg-white text-sm text-ink focus:border-meadow-500 focus:ring-meadow-500">
                            <option value="5">5 - Sangat Ramah</option>
                            <option value="4">4 - Baik</option>
                            <option value="3">3 - Cukup</option>
                            <option value="2">2 - Kurang</option>
                            <option value="1">1 - Sangat Kurang</option>
                        </select>
                    </div>

                    <div class="rounded-2xl bg-canvas-warm border border-canvas-border p-4">
                        <label for="accuracy_score" class="block text-xs font-bold text-ink mb-2">Ketelitian Cek Alat (1&ndash;5)</label>
                        <select id="accuracy_score" name="accuracy_score" x-model.number="accuracy" class="w-full rounded-xl border-canvas-border bg-white text-sm text-ink focus:border-meadow-500 focus:ring-meadow-500">
                            <option value="5">5 - Sangat Teliti</option>
                            <option value="4">4 - Teliti</option>
                            <option value="3">3 - Cukup</option>
                            <option value="2">2 - Kurang</option>
                            <option value="1">1 - Sangat Kurang</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                        Catatan &amp; Masukan Evaluasi <span class="text-ink-muted/70 font-normal normal-case">(opsional)</span>
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        placeholder="Tuliskan apresiasi atau catatan perbaikan kinerja untuk Staff..."
                        class="w-full rounded-xl border-canvas-border bg-canvas-warm/60 text-sm text-ink focus:bg-white focus:border-meadow-500 focus:ring-meadow-500"
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        @disabled($staffMembers->isEmpty())
                        class="px-7 py-2.5 rounded-full bg-meadow-500 text-white text-sm font-semibold hover:bg-meadow-600 disabled:opacity-50 transition shadow-sm shadow-meadow-500/20"
                    >
                        Simpan Penilaian Staff
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Evaluation History Table -->
    <div data-aos="fade-up" data-aos-delay="120" class="bg-white rounded-3xl border border-canvas-border shadow-sm overflow-hidden">
        <div class="px-7 py-5 border-b border-canvas-border/70">
            <h2 class="font-display text-xl text-ink">Riwayat Penilaian Staff</h2>
            <p class="text-xs text-ink-muted mt-0.5">{{ $evaluations->total() }} evaluasi kinerja tercatat</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-canvas-border/60">
                <thead class="bg-canvas-warm/80">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-widest text-ink-muted">Staff &amp; Periode</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-widest text-ink-muted">Rincian Skor</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-widest text-ink-muted">Rata-Rata</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-widest text-ink-muted">Catatan Admin</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-semibold uppercase tracking-widest text-ink-muted">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-canvas-border/60 bg-white">
                    @forelse ($evaluations as $evaluation)
                        <tr class="hover:bg-canvas-warm/60 transition">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-ink">{{ $evaluation->staff?->name ?? '-' }}</p>
                                <p class="text-xs text-earth-700 font-medium">{{ $evaluation->period }}</p>
                                <p class="text-[11px] text-ink-muted">Oleh: {{ $evaluation->admin?->name ?? 'Admin' }} &middot; {{ $evaluation->created_at?->format('d M Y') }}</p>
                            </td>
                            <td class="px-6 py-4 text-xs text-ink-muted space-y-0.5">
                                <p>Kedisiplinan: <strong class="text-ink">{{ $evaluation->discipline_score }}/5</strong></p>
                                <p>Pelayanan: <strong class="text-ink">{{ $evaluation->service_score }}/5</strong></p>
                                <p>Ketelitian: <strong class="text-ink">{{ $evaluation->accuracy_score }}/5</strong></p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-meadow-50 border border-meadow-200 text-meadow-700 text-xs font-bold">
                                    &#9733; {{ number_format($evaluation->overall_rating, 2) }}
                                </span>
                                <span class="block text-[11px] text-ink-muted mt-1">{{ $evaluation->grade_label }}</span>
                            </td>
                            <td class="px-6 py-4 text-xs text-ink-muted max-w-sm">
                                {{ $evaluation->notes ?: '-' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <form method="POST" action="{{ route('admin.staff-evaluations.destroy', $evaluation) }}" onsubmit="return confirm('Hapus catatan penilaian ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full border border-red-200 text-red-600 text-xs font-semibold hover:bg-red-50 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-ink-muted">
                                Belum ada penilaian kinerja Staff yang disimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($evaluations->hasPages())
            <div class="px-6 py-4 border-t border-canvas-border/70">
                {{ $evaluations->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

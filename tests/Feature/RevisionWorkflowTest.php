<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Cancellation;
use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Item;
use App\Models\StaffEvaluation;
use App\Models\User;
use App\Services\BookingExpirationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_deadline_and_auto_cancellation_of_expired_and_legacy_stuck_bookings(): void
    {
        Storage::fake('public');

        $staff = User::factory()->create(['role' => 'staff']);
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Tenda', 'slug' => 'tenda']);
        $item = Item::create([
            'category_id' => $category->id,
            'name' => 'Tenda Explorer 4P',
            'slug' => 'tenda-explorer-4p',
            'description' => 'Tenda 4 orang.',
            'type' => 'equipment',
            'is_package' => false,
            'total_stock' => 2,
            'daily_rate' => 100000,
        ]);

        // 1. Staff ACC booking with 10-minute payment window
        $booking10 = Booking::create([
            'user_id' => $user->id,
            'booking_code' => 'RWL-TIMER-10M',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'total_days' => 2,
            'total_price' => 200000,
            'status' => 'pending',
        ]);

        BookingItem::create([
            'booking_id' => $booking10->id,
            'item_id' => $item->id,
            'quantity' => 1,
            'price_at_booking' => 100000,
        ]);

        $this->actingAs($staff)->post(route('staff.bookings.approve', $booking10), [
            'payment_duration' => 10,
        ])->assertRedirect();

        $booking10->refresh();
        $this->assertSame('approved', $booking10->status);
        $this->assertNotNull($booking10->payment_deadline_at);
        $this->assertTrue($booking10->payment_deadline_at->between(now()->addMinutes(9), now()->addMinutes(11)));

        // Simulate deadline elapsed -> auto-cancelled & payment attempt blocked & stock released
        $booking10->update(['payment_deadline_at' => now()->subMinute()]);

        $stockService = app(StockService::class);
        $this->assertSame(2, $stockService->getAvailableStock($item->id, now()->addDays(2)->toDateString(), now()->addDays(3)->toDateString()));

        $booking10->refresh();
        $this->assertSame('cancelled', $booking10->status);

        // User cannot pay after expiration
        $this->actingAs($user)
            ->post(route('bookings.pay', $booking10), [
                'payment_method' => 'QRIS',
                'payment_sender_name' => 'Test User',
                'payment_proof' => UploadedFile::fake()->image('proof.jpg'),
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'rentals']))
            ->assertSessionHas('error');

        // 2. Legacy stuck approved booking (unique_code 302, no payment_deadline_at, old date/updated_at) is auto-cancelled
        $legacyStuck = Booking::create([
            'user_id' => $user->id,
            'booking_code' => 'RWL-20261122-2760',
            'start_date' => '2026-11-22',
            'end_date' => '2026-11-23',
            'total_days' => 2,
            'total_price' => 100000,
            'unique_code' => 302,
            'status' => 'approved',
            'payment_deadline_at' => null,
        ]);

        BookingExpirationService::cancelExpired();
        $legacyStuck->refresh();
        $this->assertSame('cancelled', $legacyStuck->status);

        // 3. Staff CANNOT cancel an active unpaid approved booking while user payment window is still running
        $activeUnpaid = Booking::create([
            'user_id' => $user->id,
            'booking_code' => 'RWL-UNPAID-ACTIVE',
            'start_date' => now()->addDays(4)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'total_days' => 2,
            'total_price' => 200000,
            'unique_code' => 415,
            'payment_deadline_at' => now()->addMinutes(20),
            'status' => 'approved',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.bookings.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('RWL-UNPAID-ACTIVE')
            ->assertDontSee('>Batalkan<', false);

        $this->actingAs($staff)
            ->post(route('staff.bookings.cancel-unpaid', $activeUnpaid), [
                'reason' => 'Coba batal sebelum tenggat habis.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $activeUnpaid->refresh();
        $this->assertSame('approved', $activeUnpaid->status);

        // Once expired, Staff fallback cancel-unpaid (or auto-expiration) is allowed
        $activeUnpaid->update(['payment_deadline_at' => now()->subMinute()]);
        $this->actingAs($staff)
            ->post(route('staff.bookings.cancel-unpaid', $activeUnpaid), [
                'reason' => 'Penyewa melewati batas waktu pembayaran.',
            ])
            ->assertRedirect();

        $activeUnpaid->refresh();
        $this->assertSame('cancelled', $activeUnpaid->status);
    }

    public function test_cancellation_restrictions_and_no_staff_rejection_loop(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $user = User::factory()->create(['role' => 'user']);

        // Disallowed once in payment verification, confirmed, or ongoing
        foreach (['waiting_verification', 'confirmed', 'ongoing'] as $blockedStatus) {
            $booking = Booking::create([
                'user_id' => $user->id,
                'booking_code' => 'RWL-BLK-' . strtoupper($blockedStatus),
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(3)->toDateString(),
                'total_days' => 2,
                'total_price' => 100000,
                'status' => $blockedStatus,
            ]);

            $this->actingAs($user)
                ->post(route('bookings.cancel', $booking), ['reason' => 'Ingin batal mendadak.'])
                ->assertRedirect(route('profile.edit', ['tab' => 'cancellations']))
                ->assertSessionHas('error');

            $this->assertDatabaseMissing('cancellations', ['booking_id' => $booking->id]);
        }

        // Approved (unpaid) booking can submit once, and duplicate is blocked
        $approvedBooking = Booking::create([
            'user_id' => $user->id,
            'booking_code' => 'RWL-CANCEL-OK',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'total_days' => 2,
            'total_price' => 100000,
            'status' => 'approved',
            'payment_deadline_at' => now()->addMinutes(20),
        ]);

        $this->actingAs($user)
            ->post(route('bookings.cancel', $approvedBooking), ['reason' => 'Berubah rencana perjalanan.'])
            ->assertRedirect(route('profile.edit', ['tab' => 'cancellations']));

        $this->actingAs($user)
            ->post(route('bookings.cancel', $approvedBooking), ['reason' => 'Coba kirim ulang.'])
            ->assertSessionHas('error');

        $this->assertSame(1, Cancellation::where('booking_id', $approvedBooking->id)->count());

        // Reject route is removed so Staff cannot reject back into a loop
        $cancellation = Cancellation::where('booking_id', $approvedBooking->id)->firstOrFail();
        $this->actingAs($staff)
            ->post("/staff/cancellations/{$cancellation->id}/reject", ['admin_notes' => 'Ditolak'])
            ->assertNotFound();

        $this->actingAs($staff)
            ->get(route('staff.cancellations.index'))
            ->assertOk()
            ->assertDontSee('Tolak Pembatalan');
    }

    public function test_admin_master_kategori_removed_and_staff_evaluation_visible_on_staff_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Super Admin']);
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Raka Staff']);
        $user = User::factory()->create(['role' => 'user']);

        // Master Kategori removed from sidebar & route
        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('Master Kategori')
            ->assertSee('Penilaian Staff');
        $this->actingAs($admin)->get('/admin/categories')->assertNotFound();

        // Non-admin blocked from Staff Evaluations
        $this->actingAs($staff)->get('/admin/staff-evaluations')->assertForbidden();
        $this->actingAs($user)->get('/admin/staff-evaluations')->assertForbidden();

        // Admin creates Staff Evaluation
        $this->actingAs($admin)
            ->post(route('admin.staff-evaluations.store'), [
                'staff_id' => $staff->id,
                'period' => 'Desember 2026',
                'discipline_score' => 5,
                'service_score' => 4,
                'accuracy_score' => 5,
                'notes' => 'Sangat cekatan dalam pengecekan tenda dan pelayanan QR.',
            ])
            ->assertRedirect(route('admin.staff-evaluations.index'));

        $this->assertDatabaseHas('staff_evaluations', [
            'staff_id' => $staff->id,
            'admin_id' => $admin->id,
            'period' => 'Desember 2026',
            'discipline_score' => 5,
            'service_score' => 4,
            'accuracy_score' => 5,
        ]);

        // Evaluation immediately appears on Staff Dashboard
        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Hasil Penilaian Staff dari Admin')
            ->assertSee('Desember 2026')
            ->assertSee('4.67')
            ->assertSee('Sangat cekatan dalam pengecekan tenda dan pelayanan QR.');

        $evaluation = StaffEvaluation::firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.staff-evaluations.destroy', $evaluation))
            ->assertRedirect(route('admin.staff-evaluations.index'));

        $this->assertDatabaseMissing('staff_evaluations', ['id' => $evaluation->id]);
    }

    public function test_per_item_damaged_return_deducts_stock_enforces_notes_and_allows_marking_paid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Peralatan', 'slug' => 'peralatan']);

        $tenda = Item::create([
            'category_id' => $category->id,
            'name' => 'Tenda Dome 6P',
            'slug' => 'tenda-dome-6p',
            'description' => 'Tenda besar.',
            'type' => 'equipment',
            'total_stock' => 5,
            'daily_rate' => 115000,
        ]);

        $headlamp = Item::create([
            'category_id' => $category->id,
            'name' => 'Headlamp LED',
            'slug' => 'headlamp-led',
            'description' => 'Headlamp outdoor.',
            'type' => 'equipment',
            'total_stock' => 10,
            'daily_rate' => 20000,
        ]);

        $booking = Booking::create([
            'user_id' => $user->id,
            'booking_code' => 'RWL-RET-DMG',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->toDateString(),
            'total_days' => 3,
            'total_price' => 465000,
            'status' => 'ongoing',
        ]);

        $biTenda = BookingItem::create([
            'booking_id' => $booking->id,
            'item_id' => $tenda->id,
            'quantity' => 1,
            'price_at_booking' => 115000,
        ]);

        $biHeadlamp = BookingItem::create([
            'booking_id' => $booking->id,
            'item_id' => $headlamp->id,
            'quantity' => 2,
            'price_at_booking' => 20000,
        ]);

        // Damaged item without notes fails validation
        $this->actingAs($staff)
            ->post(route('staff.bookings.return', $booking), [
                'returned_at' => now()->toDateString(),
                'return_items' => [
                    $biTenda->id => ['condition' => 'rusak_berat', 'damaged_quantity' => 1, 'damage_fee' => 250000, 'damage_notes' => ''],
                    $biHeadlamp->id => ['condition' => 'baik', 'damaged_quantity' => 1, 'damage_fee' => 50000],
                ],
            ])
            ->assertSessionHasErrors("return_items.{$biTenda->id}.damage_notes");

        // Proper per-item return: Tenda rusak_berat (deduct stock), Headlamp baik (fee forced 0)
        $this->actingAs($staff)
            ->post(route('staff.bookings.return', $booking), [
                'returned_at' => now()->toDateString(),
                'return_items' => [
                    $biTenda->id => [
                        'condition' => 'rusak_berat',
                        'damaged_quantity' => 1,
                        'damage_fee' => 250000,
                        'damage_notes' => 'Tiang frame patah 2 ruas dan kain outer robek.',
                        'deduct_stock' => '1',
                    ],
                    $biHeadlamp->id => [
                        'condition' => 'baik',
                        'damaged_quantity' => 1,
                        'damage_fee' => 50000,
                        'damage_notes' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('staff.bookings.show', $booking));

        $booking->refresh();
        $tenda->refresh();
        $headlamp->refresh();

        $this->assertSame('returned', $booking->status);
        $this->assertSame('rusak_berat', $booking->return_condition);
        $this->assertEquals(250000, (int) $booking->damage_fee);
        $this->assertSame(4, $tenda->total_stock);
        $this->assertSame(10, $headlamp->total_stock);

        $this->assertSame(1, DamageReport::where('booking_id', $booking->id)->count());
        $report = DamageReport::where('booking_id', $booking->id)->firstOrFail();
        $this->assertFalse($report->is_paid);
        $this->assertTrue($report->stock_deducted);

        // Admin / Staff can mark damage penalty as paid
        $this->actingAs($admin)
            ->post(route('admin.damage-reports.pay', $report))
            ->assertRedirect();

        $report->refresh();
        $this->assertTrue($report->is_paid);
        $this->assertNotNull($report->paid_at);
    }

    public function test_package_contents_scroll_animations_and_login_backdrop(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $catPaket = Category::create(['name' => 'Paket Sewa', 'slug' => 'paket-sewa']);

        $this->actingAs($staff)->post(route('staff.items.store'), [
            'category_id' => $catPaket->id,
            'name' => 'Paket Basecamp Pro',
            'description' => 'Paket lengkap untuk ekspedisi nyaman.',
            'is_package' => '1',
            'package_contents' => "1x Tenda Tunnel Pro 4P\n4x Sleeping Bag Polar\n1x Kompor Windproof + Nesting",
            'total_stock' => 4,
            'daily_rate' => 275000,
        ])->assertRedirect(route('staff.items.index'));

        $this->get('/')
            ->assertOk()
            ->assertSee('data-aos="fade-up"', false)
            ->assertSee('Paket Basecamp Pro')
            ->assertSee('1x Tenda Tunnel Pro 4P')
            ->assertSee('Detail Isi Paket');

        $this->get('/katalog?type=paket')
            ->assertOk()
            ->assertSee('Paket Basecamp Pro')
            ->assertSee('1x Tenda Tunnel Pro 4P')
            ->assertSee('Lihat Detail Isi Paket');

        // Login page (as guest) uses full-bleed backdrop without the old cut-off h-72 class, has show password toggle, and no demo autofill
        \Illuminate\Support\Facades\Auth::logout();
        $this->get('/login')
            ->assertOk()
            ->assertSee('fixed inset-0 z-0', false)
            ->assertSee('Tampilkan password', false)
            ->assertDontSee('Akun Demo Pack')
            ->assertDontSee('fillDemoAccount')
            ->assertDontSee('h-72 object-cover object-bottom');
    }
}

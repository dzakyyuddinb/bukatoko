<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\RideTrack;
use App\Models\ServicePrice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing_rules(): void
    {
        $this->seed(DatabaseSeeder::class);
        $trip = ServicePrice::where('calc_type', 'trip_km')->first();
        $this->assertSame(6000, $trip->calculate(2));
        $this->assertSame(6000, $trip->calculate(3));
        $this->assertSame(9000, $trip->calculate(5));
        $this->assertSame(1700 * 4, ServicePrice::where('price', 1700)->first()->calculate(4));
        $this->assertSame(1200, ServicePrice::where('price', 300)->first()->calculate(4));
    }

    public function test_customer_and_admin_flow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $admin = User::factory()->create(['role' => 'admin']);
        $trip = ServicePrice::where('calc_type', 'trip_km')->first();

        $this->actingAs($customer)->get('/')->assertOk()->assertSee('Print Dokumen');
        $this->actingAs($customer)->get('/admin')->assertForbidden();

        $this->actingAs($customer)->post('/keranjang', ['service_price_id' => $trip->id, 'qty' => 5])->assertRedirect();
        $this->actingAs($customer)->get('/keranjang')->assertOk()->assertSee('9.000');
        $this->actingAs($customer)->get('/checkout')->assertOk();
        $this->actingAs($customer)->post('/checkout', ['addresses' => [$trip->id => ['pickup' => 'A', 'destination' => 'B']]])->assertRedirect();
        $this->assertDatabaseHas('orders', ['user_id' => $customer->id, 'total' => 9000]);

        $this->actingAs($admin)->post('/keranjang', ['service_price_id' => $trip->id, 'qty' => 2]);
        $this->actingAs($admin)->get('/checkout')->assertOk();
        $this->actingAs($admin)->post('/checkout', [
            'customer_mode' => 'new',
            'new_name' => 'Budi',
            'new_phone' => '0899',
            'addresses' => [$trip->id => ['pickup' => 'A', 'destination' => 'B']],
        ])->assertRedirect();
        $this->assertDatabaseHas('orders', ['created_by' => $admin->id, 'total' => 6000]);

        foreach (['/admin', '/admin/kategori', '/admin/layanan', '/admin/layanan/buat', '/admin/layanan/1/edit', '/admin/pesanan', '/pesanan'] as $u) {
            $this->actingAs($admin)->get($u)->assertOk();
        }
    }

    public function test_guest_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/')->assertOk()->assertSee('Print')->assertSee('Antar Jemput')->assertSee('Air Minum');
        $this->get('/?kategori=antar-jemput')->assertOk()->assertSee('Antar Jemput Mobil')->assertSee('Antar Jemput Motor');
        $this->assertSame(1, ServicePrice::whereHas('service', fn($q) => $q->where('name', 'Antar Jemput Motor'))->count());
        $this->get('/keranjang')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();

        // Guest checkout without login (only name & phone required)
        $print = ServicePrice::where('price', 400)->first();
        $this->post('/keranjang', ['service_price_id' => $print->id, 'qty' => 10])->assertRedirect();
        $this->get('/checkout')->assertOk()->assertSee('Data Pemesan');
        $this->post('/checkout', [])->assertSessionHasErrors(['customer_name', 'customer_phone']);

        $res = $this->post('/checkout', [
            'customer_name' => 'Tamu Cepat',
            'customer_phone' => '081299990000',
            'notes' => 'Print bolak-balik',
        ]);
        $order = Order::latest()->first();
        $this->assertNotNull($order);
        $res->assertRedirect(route('orders.show', $order));
        $this->assertSame(4000, $order->total);

        // Same guest session can view order & order list
        $this->get(route('orders.show', $order))->assertOk()->assertSee($order->order_code)->assertSee('Bayar QRIS');
        $this->get('/pesanan')->assertOk()->assertSee($order->order_code);

        // Separate fresh session cannot view another guest's order
        $this->flushSession();
        $this->get(route('orders.show', $order))->assertNotFound();

        // Midtrans Test Notification URL dummy payload returns 200 OK; invalid signature for real order returns 403
        $this->postJson('/midtrans/notification', ['order_id' => 'payment_notif_test_G123_abc'])->assertOk();
        $this->postJson('/midtrans/notification', ['order_id' => 'BDR-FAKE', 'signature_key' => 'wrong'])->assertForbidden();

        // Midtrans notification signed with separate MIDTRANS_SIGNATURE_KEY returns 200 OK & updates order
        config(['midtrans.server_key' => 'old-server-key', 'midtrans.signature_key' => 'new-sig-key']);
        $sig = hash('sha512', $order->order_code.'2004000.00new-sig-key');
        $this->postJson('/midtrans/notification', [
            'order_id' => $order->order_code,
            'status_code' => '200',
            'gross_amount' => '4000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $sig,
        ])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid', 'payment_status' => 'paid']);
    }

    public function test_admin_argo_gps_tracking_and_decimal_pricing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $admin = User::factory()->create(['role' => 'admin']);
        $trip = ServicePrice::where('calc_type', 'trip_km')->first();
        $car = ServicePrice::where('price', 1700)->first();

        $this->actingAs($customer)->get('/admin/argo')->assertForbidden();
        $this->actingAs($admin)->get('/admin/argo')->assertOk()->assertSee('Argo Antar Jemput')->assertSee('Antar Jemput Mobil');
        $this->actingAs($admin)->get('/admin/argo/rekam')->assertRedirect(route('admin.argo'));

        // ~4.45 km route (0.04 degree latitude ~ 4.448 km)
        $points = [
            [-6.200000, 106.800000, 1700000000],
            [-6.220000, 106.800000, 1700000300],
            [-6.240000, 106.800000, 1700000600],
        ];
        $expectedKm = RideTrack::computeDistanceKm($points);
        $this->assertEquals(4.45, $expectedKm);

        // Exact decimal calculation: 6000 + (4.45 - 3) * 1500 = 8175
        $this->assertSame(8175, $trip->calculate($expectedKm));
        // Car: 4.45 * 1700 = 7565
        $this->assertSame(7565, $car->calculate($expectedKm));

        // Step 1: start Argo (vehicle, tariff, customer chosen on previous page)
        $this->actingAs($admin)->post('/admin/argo/mulai', [
            'service_price_id' => $trip->id,
            'customer_mode' => 'new',
            'new_name' => 'Penumpang Argo',
            'new_phone' => '08567890123',
            'pickup_address' => 'Rumah',
            'destination_address' => 'Stasiun',
            'notes' => 'Bawa barang',
        ])->assertRedirect(route('admin.argo.record'));

        // Step 2: fullscreen map recorder with slide-to-finish
        $this->actingAs($admin)->get('/admin/argo/rekam')
            ->assertOk()
            ->assertSee('Geser untuk Selesai')
            ->assertSee('Penumpang Argo');

        // Empty route points rejected
        $this->actingAs($admin)->post('/admin/argo/complete', [
            'duration_seconds' => 600,
            'route_points' => '[]',
        ])->assertSessionHasErrors('route_points');

        // Complete Argo trip using session setup (action=save)
        $res = $this->actingAs($admin)->post('/admin/argo/complete', [
            'started_at' => now()->subMinutes(10)->toIso8601String(),
            'duration_seconds' => 600,
            'route_points' => json_encode($points),
            'action' => 'save',
        ]);

        $order = Order::latest()->first();
        $this->assertNotNull($order);
        $res->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(8175, $order->total);
        $this->assertDatabaseHas('ride_tracks', [
            'order_id' => $order->id,
            'distance_km' => 4.45,
            'duration_seconds' => 600,
            'status' => 'completed',
        ]);

        // Admin manual status update is removed
        $this->actingAs($admin)->patch('/admin/pesanan/' . $order->order_code, ['status' => 'done'])->assertStatus(405);

        // Argo history is on Admin Orders page
        $this->actingAs($admin)->get('/admin/pesanan?argo=1')
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('4,45 km');

        // Both admin and customer see the recorded Argo route map and decimal km
        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertDontSee('Ubah status pesanan')
            ->assertSee('Rekaman Rute Argo')
            ->assertSee('4,45 km');

        $this->actingAs($order->user)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Rekaman Rute Argo')
            ->assertSee('4,45 km');
    }

    public function test_admin_quick_qris_custom_amount(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '0812']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get('/admin/qris')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin/qris')->assertForbidden();
        $this->actingAs($admin)->get('/admin/qris')->assertOk()->assertSee('Pembayaran QRIS');

        // Reject amount < 1
        $this->actingAs($admin)->post('/admin/qris', ['amount' => 0])->assertSessionHasErrors('amount');

        // Accept minimal Rp1 without name, phone, or notes
        $res = $this->actingAs($admin)->post('/admin/qris', ['amount' => 1]);
        $order = Order::latest()->first();
        $this->assertNotNull($order);
        $res->assertRedirect(route('orders.pay', $order));
        $this->assertSame(1, $order->total);
        $this->assertSame('Pelanggan QRIS', $order->user->name);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'service_price_id' => null,
            'price_label' => 'Tagihan langsung',
            'subtotal' => 1,
        ]);

        // Accept custom amount with optional notes, name, and phone
        $res2 = $this->actingAs($admin)->post('/admin/qris', [
            'amount' => 17500,
            'notes' => 'Fotokopi + jilid',
            'customer_name' => 'Rina',
            'customer_phone' => '081355556666',
        ]);
        $order2 = Order::latest('id')->first();
        $res2->assertRedirect(route('orders.pay', $order2));
        $this->assertSame(17500, $order2->total);
        $this->assertSame('Rina', $order2->user->name);
        $this->assertSame('Fotokopi + jilid', $order2->notes);
    }
}


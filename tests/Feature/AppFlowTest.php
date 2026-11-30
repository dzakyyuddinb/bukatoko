<?php

namespace Tests\Feature;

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
            'customer_mode' => 'new', 'new_name' => 'Budi', 'new_phone' => '0899',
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
        $this->get('/')->assertOk()->assertSee('Print Dokumen')->assertSee('Le Minerale 15 L');
        $this->get('/keranjang')->assertOk();
        $this->get('/checkout')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();

        // Midtrans Test Notification URL dummy payload returns 200 OK; invalid signature for real order returns 403
        $this->postJson('/midtrans/notification', ['order_id' => 'payment_notif_test_G123_abc'])->assertOk();
        $this->postJson('/midtrans/notification', ['order_id' => 'BDR-FAKE', 'signature_key' => 'wrong'])->assertForbidden();
    }
}


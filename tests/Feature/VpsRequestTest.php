<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use App\Models\User;
use App\Models\VpsRequest;
use App\Mail\VpsApprovalMail;
use Livewire\Livewire;
use App\Http\Livewire\Vps\VpsPersetujuan;
use App\Http\Livewire\Vps\VpsTable;

class VpsRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed permissions & roles if needed, or mock super-admin
        $this->artisan('db:seed', ['--class' => 'UserSeeder']);
    }

    /** @test */
    public function vps_request_can_be_approved_with_valid_ip_and_sends_email()
    {
        Mail::fake();

        // 1. Get default admin and member users
        $admin = User::where('email', 'admin@themesdesign.com')->first();
        $member = User::where('email', 'member@gmail.com')->first();

        // 2. Create a VPS request in 'dibayar' state
        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-20260622000000-1234',
            'snap_token' => 'https://sandbox.midtrans.com/snap/v2/vtweb/mock-token',
            'username_winbox' => 'admin_winbox',
            'password_winbox' => 'password123',
            'username_cpanel' => 'member_cpanel',
            'password_cpanel' => 'password123',
            'stts' => 'dibayar',
        ]);

        // 3. Act as admin and open Livewire component
        $this->actingAs($admin);

        Livewire::test(VpsPersetujuan::class)
            ->set('selectedVpsId', $vps->id)
            ->set('ip_tunnel', '10.0.0.5')
            ->call('approveVps')
            ->assertHasNoErrors();

        // 4. Assert database is updated
        $this->assertDatabaseHas('vps_requests', [
            'id' => $vps->id,
            'ip_tunnel' => '10.0.0.5',
            'stts' => 'aktif',
        ]);

        // 5. Assert mail was sent to member
        Mail::assertSent(VpsApprovalMail::class, function ($mail) use ($member, $vps) {
            return $mail->hasTo($member->email) && $mail->vps->id === $vps->id;
        });
    }

    /** @test */
    public function vps_approval_fails_with_invalid_ip_format()
    {
        Mail::fake();

        $admin = User::where('email', 'admin@themesdesign.com')->first();
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-20260622000000-1234',
            'snap_token' => 'https://sandbox.midtrans.com/snap/v2/vtweb/mock-token',
            'username_winbox' => 'admin_winbox',
            'password_winbox' => 'password123',
            'username_cpanel' => 'member_cpanel',
            'password_cpanel' => 'password123',
            'stts' => 'dibayar',
        ]);

        $this->actingAs($admin);

        // Test invalid IP string
        Livewire::test(VpsPersetujuan::class)
            ->set('selectedVpsId', $vps->id)
            ->set('ip_tunnel', 'not-an-ip-address')
            ->call('approveVps')
            ->assertHasErrors(['ip_tunnel' => 'ip']);

        // Assert database state is unchanged
        $this->assertDatabaseHas('vps_requests', [
            'id' => $vps->id,
            'ip_tunnel' => null,
            'stts' => 'dibayar',
        ]);

        Mail::assertNotSent(VpsApprovalMail::class);
    }

    /** @test */
    public function vps_payment_can_be_bypassed_in_local_environment()
    {
        // Force environment to local
        $this->app['env'] = 'local';

        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-20260622000000-5678',
            'snap_token' => 'https://sandbox.midtrans.com/snap/v2/vtweb/mock-token',
            'username_winbox' => 'admin_winbox',
            'password_winbox' => 'password123',
            'username_cpanel' => 'member_cpanel',
            'password_cpanel' => 'password123',
            'stts' => 'pending',
        ]);

        $this->actingAs($member);

        Livewire::test(VpsTable::class)
            ->call('bypassPayment', $vps->id)
            ->assertHasNoErrors();

        // Assert database state is updated to 'dibayar'
        $this->assertDatabaseHas('vps_requests', [
            'id' => $vps->id,
            'stts' => 'dibayar',
        ]);

        // Assert invoice PDF exists in storage
        $this->assertTrue(file_exists(storage_path('app/public/invoices/' . $vps->order_id . '.pdf')));

        // Cleanup generated invoice
        @unlink(storage_path('app/public/invoices/' . $vps->order_id . '.pdf'));
    }

    /** @test */
    public function vps_payment_bypass_fails_in_production_environment()
    {
        // Force environment to production
        $this->app['env'] = 'production';

        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-20260622000000-5678',
            'snap_token' => 'https://sandbox.midtrans.com/snap/v2/vtweb/mock-token',
            'username_winbox' => 'admin_winbox',
            'password_winbox' => 'password123',
            'username_cpanel' => 'member_cpanel',
            'password_cpanel' => 'password123',
            'stts' => 'pending',
        ]);

        $this->actingAs($member);

        Livewire::test(VpsTable::class)
            ->call('bypassPayment', $vps->id)
            ->assertHasNoErrors();

        // Assert database state remains 'pending'
        $this->assertDatabaseHas('vps_requests', [
            'id' => $vps->id,
            'stts' => 'pending',
        ]);

        // Assert invoice PDF is not generated
        $this->assertFalse(file_exists(storage_path('app/public/invoices/' . $vps->order_id . '.pdf')));
    }

    /** @test */
    public function vps_request_creates_trial_automatically_first_time()
    {
        $member = User::where('email', 'member@gmail.com')->first();
        $this->actingAs($member);

        Livewire::test(VpsTable::class)
            ->set('username_winbox', 'winbox_user')
            ->set('password_winbox', 'winbox_pass')
            ->set('username_cpanel', 'cpanel_user')
            ->set('password_cpanel', 'cpanel_pass')
            ->call('submitRequest')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vps_requests', [
            'user_id' => $member->id,
            'username_cpanel' => 'member@gmail.com',
            'snap_token' => null,
            'stts' => 'pending',
        ]);
    }

    /** @test */
    public function vps_request_requires_upfront_payment_if_returning_user()
    {
        $member = User::where('email', 'member@gmail.com')->first();

        // Simulate a past trial
        VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-TRIAL-OLD',
            'username_winbox' => 'old_winbox',
            'password_winbox' => 'old_winbox_pass',
            'username_cpanel' => 'old_cpanel',
            'password_cpanel' => 'old_cpanel_pass',
            'trial_ends_at' => now()->subDays(10),
            'stts' => 'kadaluarsa',
        ]);

        $this->actingAs($member);

        Livewire::test(VpsTable::class)
            ->set('username_winbox', 'winbox_user')
            ->set('password_winbox', 'winbox_pass')
            ->set('username_cpanel', 'cpanel_user')
            ->set('password_cpanel', 'cpanel_pass')
            ->call('submitRequest')
            ->assertHasNoErrors();

        // Returning user must have a snap token populated (forces upfront payment)
        $this->assertDatabaseHas('vps_requests', [
            'user_id' => $member->id,
            'username_cpanel' => 'member@gmail.com',
            'stts' => 'pending',
        ]);

        $newVps = VpsRequest::where('order_id', '!=', 'VPS-TRIAL-OLD')->first();
        $this->assertNotNull($newVps->snap_token);
    }

    /** @test */
    public function vps_admin_can_approve_trial_vps_request()
    {
        Mail::fake();

        $admin = User::where('email', 'admin@themesdesign.com')->first();
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-TRIAL-PENDING',
            'snap_token' => null, // Trial request
            'username_winbox' => 'winbox_user',
            'password_winbox' => 'winbox_pass',
            'username_cpanel' => 'cpanel_user',
            'password_cpanel' => 'cpanel_pass',
            'stts' => 'pending',
        ]);

        $this->actingAs($admin);

        Livewire::test(VpsPersetujuan::class)
            ->set('selectedVpsId', $vps->id)
            ->set('ip_tunnel', '10.0.0.9')
            ->call('approveVps')
            ->assertHasNoErrors();

        // Assert trial_ends_at is set to 7 days from now
        $this->assertDatabaseHas('vps_requests', [
            'id' => $vps->id,
            'ip_tunnel' => '10.0.0.9',
            'stts' => 'aktif',
        ]);

        $vps->refresh();
        $this->assertNotNull($vps->trial_ends_at);
        $this->assertTrue(now()->addDays(7)->diffInHours($vps->trial_ends_at) < 1);
        $this->assertNull($vps->expired_at);
    }

    /** @test */
    public function vps_payment_extension_generates_payment_order_id()
    {
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-TRIAL-ACTIVE',
            'username_winbox' => 'winbox_user',
            'password_winbox' => 'winbox_pass',
            'username_cpanel' => 'cpanel_user',
            'password_cpanel' => 'cpanel_pass',
            'trial_ends_at' => now()->addDays(5),
            'stts' => 'aktif',
        ]);

        $this->actingAs($member);

        Livewire::test(VpsTable::class)
            ->call('payExtension', $vps->id)
            ->assertHasNoErrors();

        $vps->refresh();
        $this->assertNotNull($vps->payment_order_id);
        $this->assertStringStartsWith('VPS-PAY-', $vps->payment_order_id);
        $this->assertNotNull($vps->snap_token);
    }

    /** @test */
    public function vps_trial_auto_expires_when_duration_passed()
    {
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-TRIAL-EXPIRED',
            'username_winbox' => 'winbox_user',
            'password_winbox' => 'winbox_pass',
            'username_cpanel' => 'cpanel_user',
            'password_cpanel' => 'cpanel_pass',
            'trial_ends_at' => now()->subMinutes(1), // just expired
            'stts' => 'aktif',
        ]);

        $this->actingAs($member);

        // Render VpsTable component, which triggers autoExpire
        Livewire::test(VpsTable::class);

        $vps->refresh();
        $this->assertEquals('kadaluarsa', $vps->stts);
    }

    /** @test */
    public function vps_subscription_auto_expires_when_duration_passed()
    {
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-SUB-EXPIRED',
            'username_winbox' => 'winbox_user',
            'password_winbox' => 'winbox_pass',
            'username_cpanel' => 'cpanel_user',
            'password_cpanel' => 'cpanel_pass',
            'expired_at' => now()->subMinutes(1), // just expired
            'stts' => 'aktif',
        ]);

        $this->actingAs($member);

        // Render VpsTable component, which triggers autoExpire
        Livewire::test(VpsTable::class);

        $vps->refresh();
        $this->assertEquals('kadaluarsa', $vps->stts);
    }

    /** @test */
    public function vps_callback_initial_payment_success()
    {
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-INIT-CALLBACK',
            'username_winbox' => 'winbox_user',
            'password_winbox' => 'winbox_pass',
            'username_cpanel' => 'cpanel_user',
            'password_cpanel' => 'cpanel_pass',
            'stts' => 'pending',
        ]);

        // Construct Midtrans success notification
        $orderId = $vps->order_id;
        $statusCode = '200';
        $grossAmount = '3000000';
        $serverKey = config('midtrans.serverKey');
        $signatureKey = hash('sha512', $orderId . $statusCode . $grossAmount . '.00' . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $signatureKey,
            'transaction_id' => 'mock-transaction-id',
            'payment_type' => 'bank_transfer',
            'transaction_time' => now()->toDateTimeString(),
            'fraud_status' => 'accept',
            'status_message' => 'Success',
        ];

        // Call the webhook endpoint
        $response = $this->postJson('payments/midtrans-notification', $payload);

        $response->assertStatus(200);
        $vps->refresh();
        $this->assertEquals('dibayar', $vps->stts);
        $this->assertTrue(file_exists(storage_path('app/public/invoices/' . $vps->order_id . '.pdf')));

        @unlink(storage_path('app/public/invoices/' . $vps->order_id . '.pdf'));
    }

    /** @test */
    public function vps_callback_extension_payment_success()
    {
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-EXT-PARENT',
            'payment_order_id' => 'VPS-PAY-EXTENSION-SUCCESS',
            'username_winbox' => 'winbox_user',
            'password_winbox' => 'winbox_pass',
            'username_cpanel' => 'cpanel_user',
            'password_cpanel' => 'cpanel_pass',
            'stts' => 'aktif',
        ]);

        // Construct Midtrans success notification for extension
        $orderId = $vps->payment_order_id;
        $statusCode = '200';
        $grossAmount = '3000000';
        $serverKey = config('midtrans.serverKey');
        $signatureKey = hash('sha512', $orderId . $statusCode . $grossAmount . '.00' . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $signatureKey,
            'transaction_id' => 'mock-transaction-id',
            'payment_type' => 'bank_transfer',
            'transaction_time' => now()->toDateTimeString(),
            'fraud_status' => 'accept',
            'status_message' => 'Success',
        ];

        $response = $this->postJson('payments/midtrans-notification', $payload);

        $response->assertStatus(200);
        $vps->refresh();
        $this->assertEquals('aktif', $vps->stts);
        $this->assertNotNull($vps->expired_at);
        $this->assertTrue(now()->addYear()->diffInHours($vps->expired_at) < 1);
        $this->assertTrue(file_exists(storage_path('app/public/invoices/' . $vps->order_id . '.pdf')));

        @unlink(storage_path('app/public/invoices/' . $vps->order_id . '.pdf'));
    }

    /** @test */
    public function vps_callback_initial_payment_expire()
    {
        $member = User::where('email', 'member@gmail.com')->first();

        $vps = VpsRequest::create([
            'user_id' => $member->id,
            'order_id' => 'VPS-INIT-EXPIRE',
            'username_winbox' => 'winbox_user',
            'password_winbox' => 'winbox_pass',
            'username_cpanel' => 'cpanel_user',
            'password_cpanel' => 'cpanel_pass',
            'stts' => 'pending',
        ]);

        // Construct Midtrans success notification for extension
        $orderId = $vps->order_id;
        $statusCode = '200';
        $grossAmount = '3000000';
        $serverKey = config('midtrans.serverKey');
        $signatureKey = hash('sha512', $orderId . $statusCode . $grossAmount . '.00' . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'expire',
            'signature_key' => $signatureKey,
            'transaction_id' => 'mock-transaction-id',
            'payment_type' => 'bank_transfer',
            'transaction_time' => now()->toDateTimeString(),
            'fraud_status' => 'accept',
            'status_message' => 'Success',
        ];

        $response = $this->postJson('payments/midtrans-notification', $payload);

        $response->assertStatus(200);
        $vps->refresh();
        $this->assertEquals('kadaluarsa', $vps->stts);
    }

    /** @test */
    public function vps_request_modal_defaults_are_prepopulated_correctly()
    {
        $member = User::where('email', 'member@gmail.com')->first();
        $this->actingAs($member);

        $component = Livewire::test(VpsTable::class)
            ->call('openRequestModal');

        $this->assertEquals('member@gmail.com', $component->get('username_winbox'));
        $this->assertEquals('member@gmail.com', $component->get('username_cpanel'));
        $this->assertEquals(12, strlen($component->get('password_winbox')));
        $this->assertEquals(12, strlen($component->get('password_cpanel')));
    }
}

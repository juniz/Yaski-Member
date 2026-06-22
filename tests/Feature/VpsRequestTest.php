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
}

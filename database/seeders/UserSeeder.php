<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // 1. Create or Find default roles
        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin']);
        $memberRole = Role::firstOrCreate(['name' => 'member']);

        // 2. Create or Find default admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@themesdesign.com'],
            [
                'name' => 'admin',
                'password' => Hash::make('123456'),
                'email_verified_at' => '2022-01-02 17:04:58',
                'avatar' => 'avatar-1.jpg',
            ]
        );

        // Assign super-admin role to admin user
        if (!$admin->hasRole('super-admin')) {
            $admin->assignRole($superAdminRole);
        }

        // Create a default province and regency if none exist
        $province = \App\Models\Province::firstOrCreate(['name' => 'DKI Jakarta']);
        $regency = \App\Models\Regency::firstOrCreate([
            'province_id' => $province->id,
            'name' => 'Jakarta Pusat'
        ]);

        // 3. Create a default member user for testing
        $member = User::firstOrCreate(
            ['email' => 'member@gmail.com'],
            [
                'name' => 'Member Fasyankes',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'avatar' => 'avatar-1.jpg',
            ]
        );

        // Assign member role to member user
        if (!$member->hasRole('member')) {
            $member->assignRole($memberRole);
        }

        // Create Fasyankes profile for this member if it does not exist
        if (!$member->fasyankes()->exists()) {
            \App\Models\Fasyankes::create([
                'user_id' => $member->id,
                'kode' => 'FASYANKES-001',
                'nama' => 'Klinik Utama Yaski',
                'jenis' => 'Klinik',
                'kelas' => 'A',
                'telp' => '081234567890',
                'email' => 'klinikyaski@gmail.com',
                'direktur' => 'Dr. Yaski, M.Kes',
                'alamat' => 'Jl. Jenderal Sudirman No. 12',
                'provinsi_id' => $province->id,
                'kabupaten_id' => $regency->id,
            ]);
        }
    }
}

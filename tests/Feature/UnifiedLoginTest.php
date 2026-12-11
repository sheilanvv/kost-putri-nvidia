<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_unified_login_page_renders_role_selector_and_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Pilih Peran');
        $response->assertSee('Penyewa');
        $response->assertSee('Petugas');
        $response->assertSee('Admin');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('Lanjutkan dengan Google');
    }

    public function test_admin_can_login_via_unified_login_and_redirect_to_admin_dashboard(): void
    {
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Andra Admin',
            'username' => 'andra_admin',
            'email' => 'andra@kostnvidia.com',
            'no_hp' => '081234567890',
            'role' => 'Admin',
            'password' => Hash::make('secret123'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post(route('login.post'), [
            'role' => 'Admin',
            'email' => 'andra@kostnvidia.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('admin_id', $adminId);
        $response->assertSessionHas('admin_email', 'andra@kostnvidia.com');
    }

    public function test_petugas_can_login_via_unified_login_and_redirect_to_petugas_dashboard(): void
    {
        $petugasId = DB::table('users')->insertGetId([
            'name' => 'Harto Petugas',
            'username' => 'harto_petugas',
            'email' => 'harto@kostnvidia.com',
            'no_hp' => '081234567891',
            'role' => 'Petugas',
            'password' => Hash::make('petugas123'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post(route('login.post'), [
            'role' => 'Petugas',
            'email' => 'harto@kostnvidia.com',
            'password' => 'petugas123',
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $response->assertSessionHas('petugas_id', $petugasId);
        $response->assertSessionHas('petugas_email', 'harto@kostnvidia.com');
    }

    public function test_penyewa_and_calon_penyewa_can_login_via_unified_login(): void
    {
        $penyewaId = DB::table('users')->insertGetId([
            'kode_penyewa' => 'PNY001',
            'name' => 'Karina',
            'username' => 'karina123',
            'email' => 'karina@gmail.com',
            'no_hp' => '081234567892',
            'role' => 'Penyewa',
            'nomor_kamar' => 'Kamar 1',
            'password' => Hash::make('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post(route('login.post'), [
            'role' => 'Penyewa',
            'email' => 'karina@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('penyewa.dashboard'));
        $response->assertSessionHas('penyewa_id', $penyewaId);
        $response->assertSessionHas('penyewa_role', 'Penyewa');

        $calonId = DB::table('users')->insertGetId([
            'name' => 'Calon Baru',
            'username' => 'calonbaru',
            'email' => 'calon@gmail.com',
            'no_hp' => '081234567893',
            'role' => 'Calon Penyewa',
            'password' => Hash::make('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $responseCalon = $this->post(route('login.post'), [
            'role' => 'Penyewa',
            'email' => 'calon@gmail.com',
            'password' => 'password',
        ]);

        $responseCalon->assertRedirect(route('penyewa.dashboard'));
        $responseCalon->assertSessionHas('penyewa_id', $calonId);
        $responseCalon->assertSessionHas('penyewa_role', 'Calon Penyewa');
    }

    public function test_login_fails_when_password_or_role_does_not_match(): void
    {
        DB::table('users')->insert([
            'name' => 'Andra Admin',
            'username' => 'andra_admin',
            'email' => 'andra@kostnvidia.com',
            'no_hp' => '081234567890',
            'role' => 'Admin',
            'password' => Hash::make('secret123'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $wrongPassword = $this->from(route('login'))->post(route('login.post'), [
            'role' => 'Admin',
            'email' => 'andra@kostnvidia.com',
            'password' => 'wrong-password',
        ]);

        $wrongPassword->assertRedirect(route('login'));
        $wrongPassword->assertSessionHasErrors('email');
        $wrongPassword->assertSessionMissing('admin_id');

        $wrongRole = $this->from(route('login'))->post(route('login.post'), [
            'role' => 'Petugas',
            'email' => 'andra@kostnvidia.com',
            'password' => 'secret123',
        ]);

        $wrongRole->assertRedirect(route('login'));
        $wrongRole->assertSessionHasErrors('email');
        $wrongRole->assertSessionMissing('petugas_id');
    }

    public function test_protected_portals_redirect_to_unified_login_with_role_param(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login', ['role' => 'Admin']));

        $this->get(route('petugas.dashboard'))
            ->assertRedirect(route('login', ['role' => 'Petugas']));

        $this->get(route('penyewa.pesan_pengumuman'))
            ->assertRedirect(route('login', ['role' => 'Penyewa']));

        $this->get(route('penyewa.tagihan'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_and_petugas_logout_clear_sessions_and_redirect_to_unified_login(): void
    {
        $this->withSession(['admin_id' => 1, 'admin_name' => 'Andra', 'admin_email' => 'andra@kostnvidia.com'])
            ->get(route('admin.logout'))
            ->assertRedirect(route('login', ['role' => 'Admin']))
            ->assertSessionMissing('admin_id');

        $this->withSession(['petugas_id' => 2, 'petugas_name' => 'Harto', 'petugas_email' => 'harto@kostnvidia.com'])
            ->get(route('petugas.logout'))
            ->assertRedirect(route('login', ['role' => 'Petugas']))
            ->assertSessionMissing('petugas_id');
    }
}

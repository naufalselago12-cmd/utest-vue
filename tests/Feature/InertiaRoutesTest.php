<?php

namespace Tests\Feature;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaRoutesTest extends TestCase
{
    public function test_login_page_renders_inertia_component(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_register_page_renders_inertia_component(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }

    public function test_guest_is_redirected_from_protected_routes(): void
    {
        $protectedRoutes = [
            '/admin-dashboard',
            '/daftar-peserta',
            '/kelola-soal-12',
            '/pengaturan-tes',
            '/hasil-tes',
            '/laporan-hasil-tes',
            '/dashboard',
            '/profile-p',
            '/tes',
            '/disc',
            '/papi',
        ];

        foreach ($protectedRoutes as $route) {
            $this->get($route)->assertRedirect('/login');
        }
    }

    public function test_role_middleware_blocks_cross_role_access(): void
    {
        $peserta = new User([
            'username' => 'peserta1',
            'nama' => 'Peserta Satu',
            'level' => 'Peserta',
            'statusaktif' => 'Y',
        ]);

        $admin = new User([
            'username' => 'admin1',
            'nama' => 'Admin Satu',
            'level' => 'Admin',
            'statusaktif' => 'Y',
        ]);

        $this->actingAs($peserta)->get('/admin-dashboard')->assertRedirect('/login');
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/login');
    }
}

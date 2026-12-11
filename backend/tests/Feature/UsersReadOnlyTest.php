<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsersReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_users_but_cannot_create_or_edit_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Pelanggan Contoh',
            'email' => 'pelanggan@example.com',
            'role' => 'user',
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSeeText('pelanggan@example.com')
            ->assertSeeText('Lihat detail');

        $this->actingAs($admin)
            ->get('/admin/users/create')
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/admin/users/' . $customer->id . '/edit')
            ->assertNotFound();
    }
}
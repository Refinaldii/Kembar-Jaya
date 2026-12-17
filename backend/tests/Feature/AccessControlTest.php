<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_only_access_home_on_web_and_api(): void
    {
        $this->get('/')->assertOk();
        $this->get('/products')->assertRedirect('/login');
        $this->get('/articles')->assertRedirect('/login');
        $this->get('/cart')->assertRedirect('/login');

        $this->getJson('/api/home')->assertOk();
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->getJson('/api/products')->assertUnauthorized();
        $this->getJson('/api/articles')->assertUnauthorized();
    }

    public function test_authenticated_user_can_access_catalog_and_has_isolated_cart(): void
    {
        $category = Category::create([
            'name' => 'Tanaman Hias',
            'slug' => 'tanaman-hias',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Monstera',
            'price' => 50000,
            'stock' => 5,
        ]);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $tokenA = ApiTokenService::createToken($userA);

        $this->withToken($tokenA)->getJson('/api/products')->assertOk();
        $this->withToken($tokenA)->getJson('/api/articles')->assertOk();

        $this->actingAs($userA)
            ->post('/cart/add/' . $product->id, ['quantity' => 1])
            ->assertRedirect('/cart');

        $this->actingAs($userA)->get('/cart')->assertOk()->assertSeeText('Monstera');
        $this->actingAs($userB)->get('/cart')->assertOk()->assertDontSeeText('Monstera');
    }
}

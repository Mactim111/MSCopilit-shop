<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SearchQuery;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_suggestions_search_title_excerpt_and_relevant_category(): void
    {
        [$group, $category, $subcategory] = $this->createCategoryHierarchy();
        $product = $this->createProduct($subcategory);
        $this->createVariant($product, 'UniqueApple', 'unique-apple', 'Телефон');
        $this->createVariant($product, 'Кабель', 'unique-apple-cable', 'Совместим с UniqueApple');

        $response = $this->getJson(route('search.suggestions', ['q' => 'uniqueapple']))
            ->assertOk()
            ->assertJsonFragment(['title' => 'UniqueApple'])
            ->assertJsonFragment(['title' => 'Кабель'])
            ->assertJsonFragment(['title' => $subcategory->title])
            ->assertJsonPath('is_search', true)
            ->assertJsonStructure(['html']);

        $this->assertStringContainsString('UniqueApple', $response->json('html'));
        $this->assertStringNotContainsString('<strong', $response->json('html'));
    }

    public function test_authenticated_history_requires_three_queries_and_filters_matches(): void
    {
        $user = User::factory()->create();
        foreach (['amd', 'apple', 'auto'] as $query) {
            SearchQuery::create([
                'user_id' => $user->id,
                'query' => $query,
                'normalized_query' => $query,
            ]);
        }

        $this->actingAs($user)
            ->getJson(route('search.suggestions', ['q' => 'app']))
            ->assertOk()
            ->assertJsonFragment(['query' => 'apple'])
            ->assertJsonCount(1, 'history')
            ->assertJsonPath('history.0.query', 'apple');
    }

    public function test_history_returns_three_latest_unique_queries(): void
    {
        $user = User::factory()->create();
        $queries = ['iphone', 'iphone', 'samsung', 'iphone', 'xiaomi', 'iphone'];

        foreach ($queries as $query) {
            SearchQuery::create([
                'user_id' => $user->id,
                'query' => $query,
                'normalized_query' => $query,
            ]);
        }

        $this->actingAs($user)
            ->getJson(route('search.suggestions'))
            ->assertOk()
            ->assertJsonCount(3, 'history')
            ->assertJsonPath('history.0.query', 'iphone')
            ->assertJsonPath('history.1.query', 'xiaomi')
            ->assertJsonPath('history.2.query', 'samsung');
    }

    public function test_completed_orders_determine_popular_variants(): void
    {
        [, , $subcategory] = $this->createCategoryHierarchy();
        $product = $this->createProduct($subcategory);
        $completedVariant = $this->createVariant($product, 'Завершённый хит', 'completed-hit', 'Хит');
        $newVariant = $this->createVariant($product, 'Новый товар', 'new-item', 'Новый');

        $completedOrder = $this->createOrder(Order::STATUS_COMPLETED);
        OrderItem::create([
            'order_id' => $completedOrder->id,
            'product_variant_id' => $completedVariant->id,
            'title' => $completedVariant->title,
            'price' => $completedVariant->price,
            'quantity' => 999999,
            'subtotal' => $completedVariant->price * 999999,
        ]);

        $newOrder = $this->createOrder(Order::STATUS_NEW);
        OrderItem::create([
            'order_id' => $newOrder->id,
            'product_variant_id' => $newVariant->id,
            'title' => $newVariant->title,
            'price' => $newVariant->price,
            'quantity' => 20,
            'subtotal' => $newVariant->price * 20,
        ]);

        $this->getJson(route('search.suggestions'))
            ->assertOk()
            ->assertJsonPath('variants.0.title', 'Завершённый хит')
            ->assertJsonPath('is_search', false);
    }

    public function test_search_form_records_a_normalized_query_and_history_can_be_cleared(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('search.results', [
                'search' => '  AMD   Ryzen  ',
                'submitted' => 1,
            ]))
            ->assertOk();

        $this->assertDatabaseHas('search_queries', [
            'user_id' => $user->id,
            'query' => 'AMD   Ryzen',
            'normalized_query' => 'amd ryzen',
        ]);

        $this->postJson(route('search.history.clear'))
            ->assertOk()
            ->assertJson(['cleared' => true]);

        $this->assertDatabaseMissing('search_queries', ['user_id' => $user->id]);
    }

    private function createCategoryHierarchy(): array
    {
        $group = Category::create([
            'title' => 'Электроника',
            'slug' => 'electronics-' . uniqid(),
            'is_active' => true,
        ]);
        $category = Category::create([
            'parent_id' => $group->id,
            'title' => 'Компьютеры',
            'slug' => 'computers-' . uniqid(),
            'is_active' => true,
        ]);
        $subcategory = Category::create([
            'parent_id' => $category->id,
            'title' => 'Процессоры',
            'slug' => 'processors-' . uniqid(),
            'is_active' => true,
        ]);

        return [$group, $category, $subcategory];
    }

    private function createProduct(Category $subcategory): Product
    {
        return Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Тестовый товар',
            'slug' => 'test-product-' . uniqid(),
            'rating' => 5,
            'is_active' => true,
        ]);
    }

    private function createVariant(Product $product, string $title, string $slug, string $excerpt): ProductVariant
    {
        return ProductVariant::create([
            'product_id' => $product->id,
            'title' => $title,
            'article' => 'article-' . uniqid(),
            'slug' => $slug . '-' . uniqid(),
            'excerpt' => $excerpt,
            'price' => 100,
            'old_price' => 120,
            'stock' => 10,
            'reserved' => 0,
            'is_active' => true,
            'position' => 1,
        ]);
    }

    private function createOrder(string $status): Order
    {
        return Order::create([
            'status' => $status,
            'payment_status' => Order::PAYMENT_PAID,
            'name' => 'Тест',
            'email' => 'test@example.com',
            'delivery_method' => Order::DELIVERY_PICKUP,
            'payment_method' => Order::PAYMENT_CASH_ON_DELIVERY,
            'total' => 100,
        ]);
    }
}

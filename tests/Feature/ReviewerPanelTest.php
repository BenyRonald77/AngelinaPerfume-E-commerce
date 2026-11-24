<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Filament\Tinjau\Resources\Stock\Pages\ListStock;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAroma;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewerPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewer_sees_stock_but_cannot_open_admin(): void
    {
        Category::ensureDefaults();
        $product = Product::create([
            'number' => 12, 'name' => 'Zataru Signature', 'slug' => 'zataru-signature',
            'category_id' => Category::where('slug', Category::DECANT)->value('id'),
        ]);
        $aroma = ProductAroma::create(['product_id' => $product->id, 'number' => 3, 'name' => 'Topaz']);
        ProductVariant::create([
            'product_id' => $product->id, 'product_aroma_id' => $aroma->id,
            'size_id' => Size::where('ml', 2)->value('id'), 'sku' => 'AP-0012-03-2ML',
            'shopee_variation_id' => '257302961070', 'price' => 20000, 'weight_grams' => 60, 'stock' => 4,
        ]);

        $reviewer = User::factory()->create(['role' => Role::Peninjau]);
        // Masuk di toko (guard web) dan di panel peninjau (guard tinjau): tetap tidak bisa membuka /admin
        $this->actingAs($reviewer)->actingAs($reviewer, 'tinjau');

        // Panel peninjau dalam bahasa Inggris, menampilkan sistem yang berjalan dan integrasinya
        $this->get('/tinjau')->assertOk()->assertSee('System overview')->assertSee('SKUs linked to Shopee');
        $this->get('/tinjau/stock')->assertOk()->assertSee('AP-0012-03-2ML')->assertSee('257302961070')->assertSee('Shopee Model ID');
        $this->get('/tinjau/orders')->assertOk()->assertSee('Customer names are masked');
        $this->get('/tinjau/stock-movements')->assertOk();
        $this->get('/tinjau/integrations')->assertOk()->assertSee('Connected (Seller Centre import)')->assertSee('Pending app approval');
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/pesanan')->assertForbidden();
        $this->get('/admin/pembeli')->assertForbidden();
        $this->get('/admin/stok')->assertForbidden();

        Filament::setCurrentPanel('tinjau');
        Livewire::test(ListStock::class)
            ->assertDontSee('sedang dikembangkan')
            ->assertDontSee('Ubah stok');
    }

    public function test_reviewer_sees_orders_with_masked_customer_data(): void
    {
        $buyer = User::factory()->create();
        Order::create([
            'code' => 'AP-TEST-001', 'user_id' => $buyer->id, 'recipient_name' => 'Budi Santoso', 'phone' => '081234567890',
            'address_line' => 'Jl. Kaliurang 5', 'district' => 'Depok', 'city' => 'Sleman', 'province' => 'DI Yogyakarta', 'postal_code' => '55281',
            'subtotal' => 20000, 'packaging_fee' => 0, 'shipping_cost' => 10000, 'total' => 30000, 'total_weight_grams' => 60,
            'status' => OrderStatus::MenungguPembayaran, 'payment_due_at' => now()->addDay(),
        ]);

        $this->actingAs(User::factory()->create(['role' => Role::Peninjau]), 'tinjau')
            ->get('/tinjau/orders')->assertOk()
            ->assertSee('AP-TEST-001')->assertSee('B*** S***')->assertSee('Awaiting payment')
            ->assertDontSee('Budi Santoso')->assertDontSee('081234567890')->assertDontSee('Jl. Kaliurang');
    }

    public function test_buyer_session_shows_reviewer_login_instead_of_403(): void
    {
        $buyer = User::factory()->create();
        $reviewer = User::factory()->create(['role' => Role::Peninjau]);

        // Sedang masuk sebagai pembeli di toko: /tinjau minta login peninjau, bukan 403
        $this->actingAs($buyer)->get('/tinjau')->assertRedirect('/tinjau/login');
        $this->get('/tinjau/login')->assertOk();

        Filament::setCurrentPanel('tinjau');
        Livewire::test(Login::class)
            ->fillForm(['email' => $reviewer->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($reviewer, 'tinjau');
        $this->assertAuthenticatedAs($buyer, 'web');

        // Akun pembeli tetap tidak boleh masuk panel peninjau
        $this->actingAs($buyer, 'tinjau')->get('/tinjau/stock')->assertForbidden();
    }

    public function test_command_creates_account_and_rotates_password(): void
    {
        $this->assertSame(0, Artisan::call('toko:akun-peninjau'));
        $user = User::where('email', 'peninjau@angelia.test')->sole();
        $this->assertSame(Role::Peninjau, $user->role);
        $first = $user->password;
        preg_match('/Password\s+: (\S+)/', Artisan::output(), $match);
        $this->assertTrue(Hash::check($match[1], $first));

        Artisan::call('toko:akun-peninjau');
        $this->assertNotSame($first, $user->fresh()->password);
        $this->assertSame(1, User::where('email', 'peninjau@angelia.test')->count());
    }
}

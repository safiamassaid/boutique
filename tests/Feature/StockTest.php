<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stock disponible : panier limité, retrait à la commande, produit masqué à 0, remise en stock. */
class StockTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attrs = []): Product
    {
        static $n = 0;
        $n++;

        return Product::create($attrs + [
            'name' => "Produit test $n", 'slug' => "produit-test-$n", 'price' => 1000,
            'is_active' => true, 'in_stock' => true,
        ]);
    }

    private function checkout()
    {
        return $this->post('/commande', [
            'customer_name' => 'Client Test', 'phone' => '0555 12 34 56',
            'city' => '16 - Alger', 'address' => 'Rue des tests', 'national_id' => '109980123456789012', 'daira' => 'Bab Ezzouar',
        ]);
    }

    public function test_a_sold_out_product_is_hidden_from_the_site(): void
    {
        $p = $this->product(['stock' => 0]);
        $visible = $this->product(['stock' => null]);

        $this->get('/produits')->assertOk()->assertDontSee($p->name)->assertSee($visible->name);
        $this->get('/produit/'.$p->slug)->assertNotFound();
    }

    public function test_the_cart_never_holds_more_than_the_stock(): void
    {
        $p = $this->product(['stock' => 4]);

        $this->postJson('/panier/ajouter', ['product_id' => $p->id, 'quantity' => 3])->assertOk()->assertJson(['count' => 3]);
        // On en demande 3 de plus : la quantité est ramenée à 4
        $this->postJson('/panier/ajouter', ['product_id' => $p->id, 'quantity' => 3])->assertOk()->assertJson(['count' => 4]);
        // Tout le stock est déjà dans le panier
        $this->postJson('/panier/ajouter', ['product_id' => $p->id])->assertStatus(422)->assertJson(['count' => 4]);
        // Modification de la quantité dans le panier : limitée aussi
        $this->patch('/panier/'.$p->id, ['quantity' => 9])->assertRedirect('/panier');
        $this->assertSame([$p->id => 4], session('cart'));
    }

    public function test_ordering_takes_items_out_of_stock_and_hides_the_product_at_zero(): void
    {
        $p = $this->product(['stock' => 4]);

        $this->post('/panier/ajouter', ['product_id' => $p->id, 'quantity' => 3]);
        $this->checkout()->assertRedirect('/commande/merci');
        $this->assertSame(1, $p->fresh()->stock);

        $this->post('/panier/ajouter', ['product_id' => $p->id, 'quantity' => 1]);
        $this->checkout()->assertRedirect('/commande/merci');
        $this->assertSame(0, $p->fresh()->stock);
        $this->get('/produits')->assertDontSee($p->name);
        $this->assertSame(2, Order::count());
    }

    public function test_no_order_is_saved_when_the_stock_changed_in_the_meantime(): void
    {
        $p = $this->product(['stock' => 3]);
        $this->post('/panier/ajouter', ['product_id' => $p->id, 'quantity' => 3]);

        // Un autre client achète 2 exemplaires pendant ce temps
        $p->update(['stock' => 1]);

        $this->checkout()->assertRedirect('/panier')->assertSessionHas('cart_error');
        $this->assertSame(0, Order::count());
        $this->assertSame(1, $p->fresh()->stock);
        $this->assertSame([$p->id => 1], session('cart'));
    }

    public function test_untracked_stock_is_never_limited(): void
    {
        $p = $this->product(['stock' => null]);
        $this->post('/panier/ajouter', ['product_id' => $p->id, 'quantity' => 50]);
        $this->checkout()->assertRedirect('/commande/merci');
        $this->assertNull($p->fresh()->stock);
    }

    public function test_cancelling_or_deleting_an_order_puts_items_back_in_stock(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret')]);
        $p = $this->product(['stock' => 2]);
        $this->post('/panier/ajouter', ['product_id' => $p->id, 'quantity' => 2]);
        $this->checkout();
        $order = Order::first();
        $this->assertSame(0, $p->fresh()->stock);

        $this->actingAs($admin)->patch("/admin/commandes/{$order->id}/statut", ['status' => 'cancelled']);
        $this->assertSame(2, $p->fresh()->stock);

        $this->actingAs($admin)->patch("/admin/commandes/{$order->id}/statut", ['status' => 'confirmed']);
        $this->assertSame(0, $p->fresh()->stock);

        $this->actingAs($admin)->delete("/admin/commandes/{$order->id}");
        $this->assertSame(2, $p->fresh()->stock);
    }

    public function test_quick_stock_update_from_the_dashboard(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret')]);
        $p = $this->product(['stock' => null]);

        $this->actingAs($admin)->patch("/admin/produits/{$p->id}/stock", ['stock' => 4])->assertSessionHas('success');
        $this->assertSame(4, $p->fresh()->stock);
        $this->actingAs($admin)->patch("/admin/produits/{$p->id}/stock", ['stock' => ''])->assertSessionHas('success');
        $this->assertNull($p->fresh()->stock);
        $this->actingAs($admin)->patch("/admin/produits/{$p->id}/stock", ['stock' => -2])->assertSessionHasErrors('stock');
    }

    public function test_dashboard_pages_render(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret')]);
        $p = $this->product(['stock' => 1]);
        $this->post('/panier/ajouter', ['product_id' => $p->id]);
        $this->checkout();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Commandes à traiter')->assertSee('Catalogue');
        $this->actingAs($admin)->getJson('/admin/notifications')->assertOk()->assertJsonPath('new_orders', 1);
        $this->actingAs($admin)->get('/admin/recherche?q=Client')->assertOk()->assertSee('Client Test');
        $this->actingAs($admin)->get('/admin/recherche?q=1')->assertRedirect('/admin/commandes/1');
        $csv = $this->actingAs($admin)->get('/admin/commandes/export.csv');
        $csv->assertOk();
        $this->assertStringContainsString('Client Test', $csv->streamedContent());
    }

    public function test_rich_text_keeps_formatting_and_removes_everything_else(): void
    {
        $html = '<p style="color:red" onclick="x()">Bonjour <b>gras</b> <i>italique</i> <a href="javascript:x">lien</a></p>'
            .'<script>alert(1)</script><ul><li>Un</li><li><strong>Deux</strong></li></ul><img src=x onerror=alert(1)><div>Fin</div>';

        $this->assertSame(
            '<p>Bonjour <strong>gras</strong> <em>italique</em> lien</p><ul><li>Un</li><li><strong>Deux</strong></li></ul><p>Fin</p>',
            RichText::clean($html)
        );
        $this->assertNull(RichText::clean('<p><br></p>'));
        $this->assertSame('<p>Ligne 1<br>Ligne 2</p><p>Taille &lt; 40 &amp; plus</p>', (string) RichText::render("Ligne 1\nLigne 2\n\nTaille < 40 & plus"));
    }
}

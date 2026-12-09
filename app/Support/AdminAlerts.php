<?php

namespace App\Support;

use App\Models\Message;
use App\Models\Order;
use App\Models\Product;

/**
 * Notifications du tableau de bord (cloche en haut à droite) :
 * nouvelles commandes, messages non lus et alertes de stock.
 */
class AdminAlerts
{
    private static ?array $cache = null;

    public static function data(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $low = Product::lowStockThreshold();
        $newOrders = Order::where('status', 'new')->count();
        $unread = Message::where('is_read', false)->count();

        $items = collect()
            ->merge(Order::with('items')->where('status', 'new')->latest()->take(6)->get()->map(fn (Order $o) => [
                'type' => 'order',
                'icon' => 'receipt',
                'title' => 'Nouvelle commande n° '.$o->number,
                'text' => $o->customer_name.' · '.$o->city.' · '.price($o->total),
                'url' => route('admin.orders.show', $o),
                'at' => $o->created_at,
            ]))
            ->merge(Message::where('is_read', false)->latest()->take(5)->get()->map(fn (Message $m) => [
                'type' => 'message',
                'icon' => 'mail',
                'title' => 'Message de '.$m->name,
                'text' => \Illuminate\Support\Str::limit($m->body, 70),
                'url' => route('admin.messages.show', $m),
                'at' => $m->created_at,
            ]))
            ->sortByDesc('at')
            ->values();

        $stock = Product::whereNotNull('stock')->where('stock', '<=', max(1, $low))->orderBy('stock')->orderBy('name')->take(5)->get()
            ->map(fn (Product $p) => [
                'type' => $p->stock <= 0 ? 'out' : 'low',
                'icon' => 'alert-triangle',
                'title' => $p->stock <= 0 ? 'Épuisé : '.$p->name : 'Stock faible : '.$p->name,
                'text' => $p->stock <= 0 ? 'Masqué du site jusqu\'au réapprovisionnement' : 'Plus que '.$p->stock.' disponible'.($p->stock > 1 ? 's' : ''),
                'url' => route('admin.products.edit', $p),
                'at' => null,
            ]);

        return self::$cache = [
            'count' => $newOrders + $unread,
            'new_orders' => $newOrders,
            'unread' => $unread,
            'items' => $items,
            'stock' => $stock,
            'last_order_id' => (int) Order::max('id'),
            'last_message_id' => (int) Message::max('id'),
        ];
    }
}

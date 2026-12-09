<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

/** Recherche du haut de page : commandes (numéro, client, téléphone…), produits et messages. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if ($q === '') {
            return redirect()->route('admin.dashboard');
        }

        // « 12 », « 00012 », « #12 » ou « n° 12 » : ouvre directement la commande
        if (preg_match('/^(?:n°\s*|#)?0*(\d{1,6})$/iu', $q, $m) && ($order = Order::find((int) $m[1]))) {
            return redirect()->route('admin.orders.show', $order);
        }

        $like = '%'.$q.'%';
        $digits = preg_replace('/\D+/', '', $q);
        $phone = strlen($digits) >= 4 ? '%'.$digits.'%' : null;

        $orders = Order::with('items')
            ->where(function ($w) use ($like, $phone) {
                $w->where('customer_name', 'like', $like)->orWhere('city', 'like', $like)->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereHas('items', fn ($i) => $i->where('product_name', 'like', $like));
                if ($phone) {
                    $w->orWhereRaw("replace(replace(phone, ' ', ''), '.', '') like ?", [$phone])
                        ->orWhere('national_id', 'like', $phone);
                }
            })
            ->latest()->take(20)->get();

        $products = Product::with('category')
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('short_description', 'like', $like)->orWhere('translations', 'like', $like))
            ->ordered()->take(20)->get();

        $messages = Message::where(function ($w) use ($like, $phone) {
            $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('body', 'like', $like)->orWhere('phone', 'like', $like);
            if ($phone) {
                $w->orWhereRaw("replace(replace(phone, ' ', ''), '.', '') like ?", [$phone]);
            }
        })->latest()->take(10)->get();

        return view('admin.search', compact('q', 'orders', 'products', 'messages'));
    }
}

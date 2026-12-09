<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Chart;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /** Couleurs des parts du graphique « Ventes par catégorie ». */
    private const PALETTE = ['#ea7a0c', '#10b981', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6', '#f59e0b', '#64748b'];

    public function __invoke()
    {
        $low = Product::lowStockThreshold();

        return view('admin.dashboard', [
            'kpi' => $this->kpis($low),
            'revenue' => $this->revenueChart(),
            'byCategory' => $this->categoryChart(),
            'statuses' => $this->statusChart(),
            'orders' => Order::with('items')->latest()->take(6)->get(),
            'orderCounts' => ['all' => Order::count(), 'new' => Order::where('status', 'new')->count()],
            'catalogue' => Product::with('category')->ordered()->take(12)->get(),
            'productCount' => Product::count(),
            'categories' => Category::ordered()->get(),
            'messages' => Message::latest()->take(4)->get(),
            'low' => $low,
        ]);
    }

    private function kpis(int $low): array
    {
        [$start, $prevStart] = $this->periods();
        $week = (float) Order::where('status', '!=', 'cancelled')->where('created_at', '>=', $start)->sum('total');
        $prev = (float) Order::where('status', '!=', 'cancelled')->where('created_at', '>=', $prevStart)->where('created_at', '<', $start)->sum('total');
        $goal = (float) setting('weekly_goal');

        return [
            'new_orders' => Order::where('status', 'new')->count(),
            'week' => $week,
            'week_orders' => Order::where('status', '!=', 'cancelled')->where('created_at', '>=', $start)->count(),
            'trend' => $prev > 0 ? (int) round(($week - $prev) / $prev * 100) : null,
            'goal' => $goal > 0 ? $goal : null,
            'goal_pct' => $goal > 0 ? min(100, (int) round($week / $goal * 100)) : null,
            'visible' => Product::visible()->count(),
            'products' => Product::count(),
            'active_categories' => Category::where('is_active', true)->count(),
            'unread' => Message::where('is_read', false)->count(),
            'sold_out' => Product::where(fn ($w) => $w->soldOut()->orWhere('in_stock', false))->count(),
            'low_stock' => Product::whereNotNull('stock')->whereBetween('stock', [1, max(1, $low)])->count(),
        ];
    }

    /** Chiffre d'affaires des 7 derniers jours (commandes annulées exclues). */
    private function revenueChart(): array
    {
        [$start] = $this->periods();
        $orders = Order::where('status', '!=', 'cancelled')->where('created_at', '>=', $start)->get(['total', 'created_at']);

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i);
            $list = $orders->filter(fn ($o) => $o->created_at->isSameDay($day));
            $days[] = [
                'label' => ucfirst(rtrim($day->locale('fr')->isoFormat('ddd'), '.')),
                'title' => ucfirst($day->locale('fr')->isoFormat('dddd D MMMM')),
                'total' => (float) $list->sum('total'),
                'count' => $list->count(),
                'today' => $day->isToday(),
            ];
        }

        // Coordonnées en % de la zone du graphique (0 = haut, 100 = bas)
        $ticks = Chart::ticks(max(array_column($days, 'total')));
        $top = $ticks[0];
        $points = [];
        foreach ($days as $i => &$d) {
            $d['x'] = round(4 + $i * (92 / 6), 2);
            $d['y'] = round(100 - ($d['total'] / $top) * 100, 2);
            $points[] = [$d['x'], $d['y']];
        }
        unset($d);
        $line = Chart::smoothPath($points);

        return [
            'days' => $days,
            'ticks' => $ticks,
            'line' => $line,
            'area' => $line.' L'.end($points)[0].' 100 L'.$points[0][0].' 100 Z',
            'empty' => array_sum(array_column($days, 'total')) == 0,
        ];
    }

    /** Part de chaque catégorie dans les ventes (montant, ou quantité si les prix sont sur demande). */
    private function categoryChart(): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.status', '!=', 'cancelled')
            ->selectRaw("coalesce(categories.name, 'Autres') as label, sum(coalesce(order_items.total, 0)) as amount, sum(order_items.quantity) as qty")
            ->groupBy('label')
            ->get();

        $useAmount = $rows->sum('amount') > 0;
        $total = $useAmount ? (float) $rows->sum('amount') : (float) $rows->sum('qty');
        if ($total <= 0) {
            return ['slices' => [], 'total' => 0, 'by_amount' => true];
        }

        $offset = 0;
        $slices = $rows->sortByDesc($useAmount ? 'amount' : 'qty')->values()->map(function ($r, $i) use ($useAmount, $total, &$offset) {
            $value = (float) ($useAmount ? $r->amount : $r->qty);
            $pct = $value / $total * 100;
            $slice = [
                'label' => $r->label,
                'value' => $value,
                'qty' => (int) $r->qty,
                'pct' => $pct,
                'color' => self::PALETTE[$i % count(self::PALETTE)],
                'offset' => $offset,
            ];
            $offset += $pct;

            return $slice;
        })->all();

        return ['slices' => $slices, 'total' => $total, 'by_amount' => $useAmount];
    }

    private function statusChart(): array
    {
        $counts = Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $max = max(1, (int) $counts->max());

        return collect(Order::STATUSES)->map(fn ($label, $key) => [
            'key' => $key,
            'label' => $label,
            'count' => (int) ($counts[$key] ?? 0),
            'pct' => round(((int) ($counts[$key] ?? 0)) / $max * 100, 1),
        ])->values()->all();
    }

    /** Début de la semaine en cours (7 derniers jours, aujourd'hui compris) et de la précédente. */
    private function periods(): array
    {
        $start = Carbon::now()->startOfDay()->subDays(6);

        return [$start, $start->copy()->subDays(7)];
    }
}

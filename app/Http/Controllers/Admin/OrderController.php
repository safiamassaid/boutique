<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $this->statusFilter($request);

        return view('admin.orders.index', [
            'orders' => Order::withSum('items', 'quantity')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load('items.product');

        return view('admin.orders.show', compact('order'));
    }

    public function status(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Order::STATUSES))]]);
        $old = $order->status;
        $note = '';

        DB::transaction(function () use ($order, $data, $old, &$note) {
            $order->update($data);
            $order->load('items');
            if ($old !== 'cancelled' && $data['status'] === 'cancelled') {
                $order->releaseStock();
                $note = ' Les articles sont remis en stock.';
            } elseif ($old === 'cancelled' && $data['status'] !== 'cancelled') {
                $order->retakeStock();
                $note = ' Les articles sont de nouveau retirés du stock.';
            }
        });

        return back()->with('success', 'Commande n° '.$order->number.' : '.mb_strtolower($order->status_label).'.'.$note);
    }

    public function destroy(Order $order)
    {
        $restock = in_array($order->status, ['new', 'confirmed'], true);

        DB::transaction(function () use ($order, $restock) {
            if ($restock) {
                $order->load('items')->releaseStock(); // pas encore envoyée : les articles reviennent en stock
            }
            $order->delete();
        });

        return redirect()->route('admin.orders.index')
            ->with('success', 'Commande supprimée.'.($restock ? ' Les articles sont remis en stock.' : ''));
    }

    /** Toutes les commandes (ou celles du statut choisi) dans un fichier pour Excel. */
    public function export(Request $request): StreamedResponse
    {
        $status = $this->statusFilter($request);
        $name = 'commandes-'.($status ? $status.'-' : '').now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($status) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // accents corrects dans Excel
            fputcsv($out, ['N°', 'Date', 'Statut', 'Client', 'Téléphone', 'N° identité (NIN)', 'E-mail', 'Livraison', 'Wilaya', 'Daïra', 'Adresse / bureau', 'Articles', 'Quantité', 'Sous-total', 'Livraison', 'Total', 'Remarque'], ';');

            Order::with('items')->when($status, fn ($q) => $q->where('status', $status))->latest()
                ->chunk(200, function ($orders) use ($out) {
                    foreach ($orders as $o) {
                        fputcsv($out, [
                            $o->number,
                            $o->created_at->format('d/m/Y H:i'),
                            $o->status_label,
                            $o->customer_name,
                            $o->phone,
                            $o->national_id ? '="'.$o->national_id.'"' : '', // évite qu'Excel l'écrive en 1,23E+17
                            $o->email,
                            $o->is_office ? 'Bureau (stop desk)' : 'À domicile',
                            $o->city,
                            $o->daira,
                            $o->is_office ? $o->delivery_office : $o->address,
                            $o->items->map(fn ($i) => $i->quantity.' x '.$i->product_name)->implode(' | '),
                            $o->items->sum('quantity'),
                            $this->amount($o->subtotal),
                            $o->delivery_fee === null ? '' : $this->amount($o->delivery_fee),
                            $this->amount($o->total),
                            $o->note,
                        ], ';');
                    }
                });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function statusFilter(Request $request): ?string
    {
        return array_key_exists((string) $request->query('statut'), Order::STATUSES) ? $request->query('statut') : null;
    }

    /** Montant lisible par Excel en français : 4500,00 */
    private function amount($value): string
    {
        return number_format((float) $value, 2, ',', '');
    }
}

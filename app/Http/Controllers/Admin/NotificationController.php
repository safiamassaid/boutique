<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Order;
use App\Support\AdminAlerts;

/** Consulté toutes les 30 secondes par le tableau de bord pour signaler les nouvelles commandes. */
class NotificationController extends Controller
{
    public function index()
    {
        $data = AdminAlerts::data();
        $order = $data['last_order_id'] ? Order::find($data['last_order_id']) : null;
        $message = $data['last_message_id'] ? Message::find($data['last_message_id']) : null;

        return response()->json([
            'count' => $data['count'],
            'new_orders' => $data['new_orders'],
            'unread' => $data['unread'],
            'last_order' => $order ? [
                'id' => $order->id,
                'title' => 'Nouvelle commande n° '.$order->number,
                'text' => $order->customer_name.' · '.$order->city.' · '.price($order->total),
                'url' => route('admin.orders.show', $order),
            ] : null,
            'last_message' => $message ? [
                'id' => $message->id,
                'title' => 'Nouveau message de '.$message->name,
                'text' => \Illuminate\Support\Str::limit($message->body, 90),
                'url' => route('admin.messages.show', $message),
            ] : null,
            'html' => view('admin.partials.notifications', $data)->render(),
        ]);
    }
}

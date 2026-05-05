<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;


class OrderController extends Controller
{
public function checkout()
{
    $user = auth()->user();

    $cartItems = $user->cartItems;

    if ($cartItems->isEmpty()) {
        return response()->json([
            'message' => 'Cart is empty'
        ], 400);
    }

    $total = 0;

    foreach ($cartItems as $item) {
        $total += $item->quantity * $item->product->price;
    }

    $wallet = $user->wallet;

    // ❌ إذا ما في رصيد
    if (!$wallet || $wallet->balance < $total) {
        return response()->json([
            'message' => 'Insufficient balance'
        ], 400);
    }

    // ✅ خصم الرصيد
    $wallet->balance -= $total;
    $wallet->save();

    // ✅ إنشاء الطلب مع رقم فاتورة
    $order = Order::create([
        'user_id' => $user->id,
        'total_price' => $total,
        'invoice_number' => 'INV-' . time()
    ]);

    // ✅ إضافة المنتجات للطلب (مهم!)
    foreach ($cartItems as $item) {
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'price' => $item->product->price
        ]);

        // ❗ خصم الكمية من المخزون
        $product = $item->product;
        $product->quantity -= $item->quantity;
        $product->save();
    }

    // 🧹 حذف السلة
    $user->cartItems()->delete();

    return response()->json([
        'message' => 'Order completed successfully',
        'order_id' => $order->id,
        'invoice_url' => url('/api/invoice/' . $order->id),
        "OrderItems" => $order->orderItems
    ]);
}
///////////////
public function deleteOrder($id)
{
    $user = auth()->user();

    $order = Order::with('orderItems.product')->find($id);

    if (!$order) {
        return response()->json([
            'message' => 'Order not found'
        ], 404);
    }

    // تأكد أنه لنفس المستخدم
    if ($order->user_id != $user->id) {
        return response()->json([
            'message' => 'Unauthorized'
        ], 403);
    }

    // إرجاع الكمية للمخزون
    foreach ($order->orderItems as $item) {
        $product = $item->product;
        $product->quantity += $item->quantity;
        $product->save();
    }

    // إرجاع الرصيد
    if ($user->wallet) {
        $user->wallet->balance += $order->total_price;
        $user->wallet->save();
    }

    // حذف العناصر
    $order->orderItems()->delete();

    // حذف الطلب
    $order->delete();

    return response()->json([
        'message' => 'Order deleted successfully'
    ]);
}
}

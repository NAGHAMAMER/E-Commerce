<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CartItem;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\Product;
class CartController extends Controller
{
public function add(Request $request)
{
    $request->validate([
        'product_id' => 'required|exists:products,id',
        'quantity' => 'required|integer|min:1'
    ]);

    $product = Product::findOrFail($request->product_id);

    // تحقق من الكمية المتاحة
    if ($request->quantity > $product->quantity) {
        return response()->json([
            'message' => 'Not enough quantity available',
            'available_quantity' => $product->quantity
        ], 400);
    }

    $item = CartItem::where('user_id', auth()->id())
        ->where('product_id', $request->product_id)
        ->first();

    if ($item) {

        $newQuantity = $item->quantity + $request->quantity;

        if ($newQuantity > $product->quantity) {
            return response()->json([
                'message' => 'Not enough quantity available',
                'available_quantity' => $product->quantity,
                "your_requested_quantity" => $newQuantity,
                "your_current_quantity_in_cart" => $item->quantity
            ], 400);
        }

        $item->quantity = $newQuantity;
        $item->save();

    } else {
        CartItem::create([
            'user_id' => auth()->id(),
            'product_id' => $request->product_id,
            'quantity' => $request->quantity
        ]);
    }

    return response()->json([
        'message' => 'Added to cart'
    ]);
}
///////////////////
public function show()
{
    return CartItem::with('product')
        ->where('user_id', auth()->id())
        ->get();
}

/////////////////////////////////////
public function remove(Request $request)
{
    $request->validate([
        'product_id' => 'required|exists:products,id',
        'quantity' => 'required|integer|min:1'
    ]);

    $cartItem = CartItem::where('user_id', auth()->id())
        ->where('product_id', $request->product_id)
        ->first();

    if (!$cartItem) {
        return response()->json([
            'message' => 'Item not found in cart'
        ], 404);
    }

    // إذا الكمية أكبر من المطلوب للحذف
    if ($cartItem->quantity > $request->quantity) {
        $cartItem->quantity -= $request->quantity;
        $cartItem->save();

        return response()->json([
            'message' => 'Quantity reduced',
            'quantity' => $cartItem->quantity
        ]);
    }

    // إذا بدنا نحذف كل الكمية
    $cartItem->delete();

    return response()->json([
        'message' => 'Item removed completely'
    ]);
}
}

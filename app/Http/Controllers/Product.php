<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

use App\Models\Product as ProductModel;


class Product extends Controller
{
    public function allProducts()
{
    return ProductModel::all();
}
////////////////


    public function showAny($id)
{

    $product = ProductModel::find($id);

    if (!$product) {
        return response()->json(['message' => 'Product not found'], 404);
    }

    return $product;
}
////////////////////

    // 🔹 إضافة منتج جديد
    public function store(Request $request)
    {


        $validated = $request->validate([
            'name' => 'required|string',
            'price' => 'required|numeric',
            'quantity' => 'required|integer',
        ]);

        $validated['user_id'] = auth()->id();

        $product = ProductModel::create($validated);

        return response()->json([
            'message' => 'Product created successfully',
            'data' => $product
        ]);
    }

    ///////////////////////
        // 🔹 عرض منتجات المستخدم الحالي
    public function  MyProducts()
    {

 $product = ProductModel::where('user_id', auth()->id())->get();
        return response()->json( ["data"=> $product]);
    }


    // /////////////////////////
    public function updateQuantity(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer'
        ]);

        $product = ProductModel::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $product->quantity = $request->quantity;
        $product->save();

        return response()->json([
            'message' => 'Quantity updated successfully',
            'data' => $product
        ]);
    }

 //////////////////////////////////
    public function destroy($id)
    {
        $product = ProductModel::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully'
        ]);
    }
}

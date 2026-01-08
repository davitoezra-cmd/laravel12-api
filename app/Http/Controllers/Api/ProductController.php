<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public  function index()
    {
        $products = Product::latest()->paginate();

        return new ProductResource($products, true, 'List Data Products');
    }

    public function store (Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|integer',
            'stock' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $image = $request->file('image');
        $image->storeAs('products', $image->hashName(), 'public');

        $product = Product::create([
            'image' => $image->hashName(),
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
        ]);
        return new ProductResource($product, true, 'data produk berhasil ditambahkan');
    }
    public function show($id)
    {
        $product = Product::find($id);

        if (is_null($product)) {
            return response()->json('Data not found', 404);
        }

        return new ProductResource($product, true, 'Data produk ditemukan');
    }

    public function update(Request $request, $id)
    {
       $validator = Validator::make($request->all(), [
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|integer',
            'stock' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $product = Product::find($id);
        
        if (is_null($product)) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        if ($request->hasFile('image')) {
            Storage::delete('public/products/' . $product->image);
            $image = $request->file('image');
            $image->storeAs('products', $image->hashName(), 'public');
            $product->image = $image->hashName();
            $product->update([
                'image' => $product->image,
                'title' => $request->title ?? $product->title,
                'description' => $request->description ?? $product->description,
                'price' => $request->price ?? $product->price,
                'stock' => $request->stock ?? $product->stock,
            ]);

        } else {
            $product->update([
                'title' => $request->title ?? $product->title,
                'description' => $request->description ?? $product->description,
                'price' => $request->price ?? $product->price,
                'stock' => $request->stock ?? $product->stock,
            ]);
            
        }
        return new ProductResource($product, true, 'Data produk berhasil diupdate'); 
    }

    public function destroy($id)
    {
        $product = Product::find($id);

        if (is_null($product)) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        Storage::delete('public/products/' . $product->image);
        $product->delete();

        return new ProductResource($product, true, 'Data produk berhasil dihapus');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public static function sessionKey(): string
    {
        return 'cart_' . auth()->id();
    }

    public function index()
    {
        $sessionCart = session()->get(self::sessionKey(), []);
        $cart = [];
        $total = 0;

        if (!empty($sessionCart)) {
            $products = Product::with('category')->whereIn('id', array_keys($sessionCart))->get()->keyBy('id');

            foreach ($sessionCart as $id => $item) {
                $product = $products->get((int) $id);
                if (!$product) {
                    continue;
                }

                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $price = (float) $product->price;
                $cart[$id] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category?->name,
                    'quantity' => $qty,
                    'price' => $price,
                    'stock' => $product->stock,
                    'image' => $product->image,
                    'image_url' => $product->image_url,
                ];
                $total += $price * $qty;
            }

            session()->put(self::sessionKey(), $cart);
        }

        return view('cart', compact('cart', 'total'));
    }

    public function add(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $quantity = max(1, $request->integer('quantity', 1));

        if ($product->stock <= 0) {
            return back()->with('error', 'Maaf, stok produk "' . $product->name . '" sedang habis.');
        }

        $cart = session()->get(self::sessionKey(), []);
        $currentQty = isset($cart[$id]) ? (int) $cart[$id]['quantity'] : 0;
        $newQty = $currentQty + $quantity;

        if ($newQty > $product->stock) {
            return back()->with('error', 'Jumlah melebihi stok tersedia (' . $product->stock . ' unit).');
        }

        $cart[$id] = [
            'product_id' => $product->id,
            'name' => $product->name,
            'category' => $product->category?->name,
            'quantity' => $newQty,
            'price' => (float) $product->price,
            'stock' => $product->stock,
            'image' => $product->image,
            'image_url' => $product->image_url,
        ];

        session()->put('cart', $cart);

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        return redirect()->route('cart.index')->with('success', 'Produk "' . $product->name . '" berhasil ditambahkan ke keranjang!');
    }

    public function update(Request $request, $id)
    {
        $cart = session()->get(self::sessionKey(), []);
        if (!isset($cart[$id])) {
            return redirect()->route('cart.index')->with('error', 'Produk tidak ditemukan di keranjang.');
        }

        $product = Product::find($id);
        if (!$product) {
            unset($cart[$id]);
            session()->put(self::sessionKey(), $cart);
            return redirect()->route('cart.index')->with('error', 'Produk sudah tidak tersedia.');
        }

        $quantity = $request->integer('quantity', 1);
        if ($quantity <= 0) {
            unset($cart[$id]);
            session()->put(self::sessionKey(), $cart);
            return redirect()->route('cart.index')->with('success', 'Produk dihapus dari keranjang.');
        }

        if ($quantity > $product->stock) {
            return redirect()->route('cart.index')->with('error', 'Stok "' . $product->name . '" tersisa ' . $product->stock . ' unit.');
        }

        $cart[$id]['quantity'] = $quantity;
        $cart[$id]['price'] = (float) $product->price;
        $cart[$id]['stock'] = $product->stock;
        session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Jumlah keranjang berhasil diperbarui.');
    }

    public function remove($id)
    {
        $cart = session()->get(self::sessionKey(), []);
        if (isset($cart[$id])) {
            unset($cart[$id]);
            session()->put(self::sessionKey(), $cart);
        }

        return redirect()->route('cart.index')->with('success', 'Produk berhasil dihapus dari keranjang.');
    }
}

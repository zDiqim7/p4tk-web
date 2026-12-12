<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use App\Support\CartItemImageResolver;
use App\Support\CartItemOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private CartItemImageResolver $cartItemImageResolver,
        private CartItemOptions $cartItemOptions,
    ) {}

    public function index(): View
    {
        $items = $this->cartItemImageResolver->resolve(session('cart', []));

        return view('cart.index', [
            'items' => $items,
            'subtotal' => collect($items)->sum(
                fn (array $item): float => (float) $item['price'] * $item['quantity'],
            ),
        ]);
    }

    public function summary(): JsonResponse
    {
        return response()->json(['data' => $this->cartData(session('cart', []))]);
    }

    public function store(StoreCartItemRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $product = Product::query()
            ->with('category')
            ->where('is_available', true)
            ->findOrFail($validated['product_id']);

        $expectedOrderTypes = $product->catalog_type === 'menu'
            ? ['instant_pickup', 'instant_delivery']
            : ['expedited_shipping'];

        if (! in_array($validated['order_type'], $expectedOrderTypes, true)) {
            return $this->invalidCartRequest(
                $request,
                'order_type',
                'Pilihan pengiriman tidak sesuai dengan jenis item.',
            );
        }

        $cart = session('cart', []);

        if ($cart !== [] && collect($cart)->contains(
            fn (array $item): bool => ($item['order_type'] ?? null) !== $validated['order_type'],
        )) {
            return $this->invalidCartRequest(
                $request,
                'order_type',
                'Satu keranjang hanya dapat menggunakan satu tipe pemenuhan. Selesaikan atau kosongkan keranjang terlebih dahulu.',
            );
        }

        $customization = $this->cartItemOptions->validate($product, $validated['customization']);

        $itemKey = hash('sha256', json_encode([
            'product_id' => $product->id,
            'order_type' => $validated['order_type'],
            'customization' => $customization,
        ], JSON_THROW_ON_ERROR));
        $quantity = ($cart[$itemKey]['quantity'] ?? 0) + $validated['quantity'];

        if ($quantity > 99) {
            return $this->invalidCartRequest(
                $request,
                'quantity',
                'Jumlah dalam keranjang tidak boleh lebih dari 99.',
            );
        }

        if (isset($cart[$itemKey])) {
            $cart[$itemKey]['quantity'] = $quantity;
        } else {
            $cart[$itemKey] = [
                'product_id' => $product->id,
                'catalog_type' => $product->catalog_type,
                'order_type' => $validated['order_type'],
                'name' => $product->name,
                'image_path' => $product->image_path,
                'price' => $this->cartItemOptions->price($product, $customization),
                'quantity' => $validated['quantity'],
                'customization' => $customization,
                'customization_summary' => $this->cartItemOptions->summary($product, $customization),
            ];
        }

        session(['cart' => $cart]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item berhasil ditambahkan ke keranjang.',
                'data' => $this->cartData($cart),
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Item berhasil ditambahkan ke keranjang.');
    }

    public function update(UpdateCartItemRequest $request, string $key): JsonResponse|RedirectResponse
    {
        $cart = session('cart', []);
        abort_unless(isset($cart[$key]), 404);

        $cart[$key]['quantity'] = $request->validated('quantity');
        session(['cart' => $cart]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Jumlah item berhasil diperbarui.',
                'data' => $this->cartData($cart),
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Jumlah item berhasil diperbarui.');
    }

    public function destroy(Request $request, string $key): JsonResponse|RedirectResponse
    {
        $cart = session('cart', []);
        abort_unless(isset($cart[$key]), 404);

        unset($cart[$key]);
        session(['cart' => $cart]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item dihapus dari keranjang.',
                'data' => $this->cartData($cart),
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Item dihapus dari keranjang.');
    }

    /**
     * @param  array<string, array<string, mixed>>  $cart
     * @return array{items: array<int, array<string, mixed>>, item_count: int, subtotal: float}
     */
    private function cartData(array $cart): array
    {
        $cart = $this->cartItemImageResolver->resolve($cart);
        $items = collect($cart)
            ->map(fn (array $item, string $key): array => [
                'key' => $key,
                'name' => $item['name'],
                'image_path' => $item['image_path'],
                'image_url' => $item['image_url'],
                'price' => (float) $item['price'],
                'quantity' => (int) $item['quantity'],
                'customization_summary' => $item['customization_summary'],
                'customization' => $item['customization'],
                'order_type' => $item['order_type'] ?? null,
            ])
            ->values();

        return [
            'items' => $items->all(),
            'item_count' => (int) $items->sum('quantity'),
            'subtotal' => (float) $items->sum(
                fn (array $item): float => $item['price'] * $item['quantity'],
            ),
        ];
    }

    private function invalidCartRequest(
        Request $request,
        string $field,
        string $message,
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => [$field => [$message]],
            ], 422);
        }

        return back()->withErrors([$field => $message])->withInput();
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCheckoutRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\CartItemImageResolver;
use App\Support\CartItemOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        private CartItemImageResolver $cartItemImageResolver,
        private CartItemOptions $cartItemOptions,
    ) {}

    public function create(): View
    {
        $cart = $this->resolveCart(session('cart', []));

        if ($cart !== []) {
            session(['cart' => $cart]);
            $idempotencyKey = session('checkout.idempotency_key');

            if (! is_string($idempotencyKey)) {
                session()->put('checkout.idempotency_key', (string) Str::uuid());
            }
        }

        $items = collect($this->cartItemImageResolver->resolve($cart));
        $subtotal = $items->sum(
            fn (array $item): float => (float) $item['price'] * $item['quantity'],
        );

        return view('checkout.index', [
            'items' => $items,
            'subtotal' => $subtotal,
            'orderType' => $items->first()['order_type'] ?? null,
            'idempotencyKey' => session('checkout.idempotency_key'),
        ]);
    }

    public function store(StoreCheckoutRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $idempotencyKey = $validated['idempotency_key'];
        $existingOrder = Order::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingOrder) {
            return $this->finishCheckout($existingOrder);
        }

        $cart = session('cart', []);

        if ($cart === []) {
            return redirect()
                ->route('cart.index')
                ->withErrors(['cart' => 'Keranjang masih kosong.']);
        }

        $cart = $this->resolveCart($cart);
        $orderTypes = collect($cart)
            ->pluck('order_type')
            ->unique()
            ->values();

        if ($orderTypes->count() !== 1 || $orderTypes->first() !== $validated['order_type']) {
            return back()
                ->withErrors(['order_type' => 'Tipe pemenuhan tidak sesuai dengan item di keranjang.'])
                ->withInput();
        }

        try {
            $order = DB::transaction(function () use ($cart, $validated, $idempotencyKey): Order {
                $guest = new User;
                $guest->forceFill([
                    'name' => $validated['name'],
                    'email' => 'guest+'.Str::uuid().'@kopisthetics.local',
                    'phone' => $validated['phone'],
                    'is_guest' => true,
                ]);
                $guest->save();

                $subtotal = collect($cart)->sum(
                    fn (array $item): float => (float) $item['price'] * $item['quantity'],
                );
                $order = Order::query()->create([
                    'user_id' => $guest->id,
                    'order_number' => 'ORD-'.Str::upper(Str::random(12)),
                    'idempotency_key' => $idempotencyKey,
                    'order_type' => $validated['order_type'],
                    'payment_method' => 'simulation',
                    'status' => 'pending',
                    'subtotal' => $subtotal,
                    'tax' => 0,
                    'total' => $subtotal,
                    'notes' => json_encode([
                        'email' => $validated['email'] ?? null,
                        'phone' => $validated['phone'],
                        'delivery_address' => $validated['delivery_address'] ?? null,
                        'payment_note' => 'Simulasi checkout; pembayaran online belum diaktifkan.',
                    ], JSON_THROW_ON_ERROR),
                ]);

                foreach ($cart as $item) {
                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'customization' => $item['customization'],
                    ]);
                }

                return $order;
            });
        } catch (QueryException $exception) {
            $order = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if (! $order) {
                throw $exception;
            }
        }

        return $this->finishCheckout($order);
    }

    /**
     * @param  array<string, array<string, mixed>>  $cart
     * @return array<string, array<string, mixed>>
     */
    private function resolveCart(array $cart): array
    {
        if ($cart === []) {
            return [];
        }

        $productIds = collect($cart)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values();
        $products = Product::query()
            ->with('category')
            ->where('is_available', true)
            ->whereKey($productIds)
            ->get()
            ->keyBy('id');

        foreach ($cart as $key => $item) {
            $product = $products->get($item['product_id'] ?? null);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

            if (! $product || $quantity === false || $quantity < 1 || $quantity > 99) {
                throw ValidationException::withMessages([
                    'cart' => 'Item di keranjang tidak tersedia. Perbarui keranjang sebelum checkout.',
                ]);
            }

            $expectedOrderTypes = $product->catalog_type === 'menu'
                ? ['instant_pickup', 'instant_delivery']
                : ['expedited_shipping'];

            if (! in_array($item['order_type'] ?? null, $expectedOrderTypes, true)) {
                throw ValidationException::withMessages([
                    'cart' => 'Tipe pemenuhan item berubah. Perbarui keranjang sebelum checkout.',
                ]);
            }

            try {
                $customization = $this->cartItemOptions->validate(
                    $product,
                    is_array($item['customization'] ?? null) ? $item['customization'] : [],
                );
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages([
                    'cart' => 'Pilihan item berubah. Perbarui pilihan produk sebelum checkout.',
                ]);
            }

            $cart[$key] = array_replace($item, [
                'product_id' => $product->id,
                'catalog_type' => $product->catalog_type,
                'name' => $product->name,
                'image_path' => $product->image_path,
                'price' => $this->cartItemOptions->price($product, $customization),
                'quantity' => $quantity,
                'customization' => $customization,
                'customization_summary' => $this->cartItemOptions->summary($product, $customization),
            ]);
        }

        return $cart;
    }

    private function finishCheckout(Order $order): RedirectResponse
    {
        session()->forget(['cart', 'checkout.idempotency_key']);

        return redirect()
            ->route('cart.index')
            ->with('status', "Pesanan {$order->order_number} berhasil dibuat dan menunggu proses.");
    }
}

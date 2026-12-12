<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use App\Support\CartItemImageResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function __construct(private CartItemImageResolver $cartItemImageResolver) {}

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
        $optionSchema = $product->category->option_schema ?? [];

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

        $customization = Validator::make(
            ['customization' => $validated['customization']],
            $this->customizationRules($optionSchema),
            $this->customizationMessages($optionSchema),
        )->validate()['customization'];

        foreach ($optionSchema as $option) {
            if (($option['type'] ?? null) === 'checkbox' && isset($customization[$option['key']])) {
                sort($customization[$option['key']]);
            }
        }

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
            $unitPrice = (float) $product->price + $this->customizationPrice($optionSchema, $customization);

            $cart[$itemKey] = [
                'product_id' => $product->id,
                'catalog_type' => $product->catalog_type,
                'order_type' => $validated['order_type'],
                'name' => $product->name,
                'image_path' => $product->image_path,
                'price' => $unitPrice,
                'quantity' => $validated['quantity'],
                'customization' => $customization,
                'customization_summary' => $this->customizationSummary($optionSchema, $customization),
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

    /**
     * @param  array<string, mixed>  $options
     */
    private function customizationRules(array $optionSchema): array
    {
        $optionKeys = array_column($optionSchema, 'key');
        $rules = [
            'customization' => [
                'required',
                $optionKeys === [] ? 'array' : 'array:'.implode(',', $optionKeys),
            ],
        ];

        foreach ($optionSchema as $option) {
            $field = 'customization.'.$option['key'];
            $required = ($option['required'] ?? false) ? 'required' : 'sometimes';
            $values = array_column($option['options'] ?? [], 'value');

            if (in_array($option['type'], ['radio', 'select'], true)) {
                $rules[$field] = [$required, 'string', Rule::in($values)];
            } elseif ($option['type'] === 'checkbox') {
                $rules[$field] = [
                    $required,
                    'array',
                    'max:'.count($values),
                ];
                $rules[$field.'.*'] = ['string', 'distinct', Rule::in($values)];
            } elseif ($option['type'] === 'textarea') {
                $rules[$field] = [
                    $required,
                    'nullable',
                    'string',
                    'max:'.($option['max'] ?? 160),
                ];
            }
        }

        return $rules;
    }

    /**
     * @param  array<int, array<string, mixed>>  $optionSchema
     * @return array<string, string>
     */
    private function customizationMessages(array $optionSchema): array
    {
        $messages = [
            'customization.required' => 'Pilih opsi untuk item ini.',
            'customization.array' => 'Opsi yang dipilih tidak sesuai dengan kategori item.',
        ];

        foreach ($optionSchema as $option) {
            $field = 'customization.'.$option['key'];
            $label = strtolower($option['label']);

            $messages[$field.'.required'] = 'Pilih '.$label.'.';
            $messages[$field.'.in'] = 'Pilihan '.$label.' tidak tersedia.';
            $messages[$field.'.array'] = 'Format '.$label.' tidak valid.';
            $messages[$field.'.*.distinct'] = 'Pilihan '.$label.' tidak boleh berulang.';
            $messages[$field.'.*.in'] = 'Pilihan '.$label.' tidak tersedia.';

            if ($option['type'] === 'textarea') {
                $messages[$field.'.max'] = 'Catatan penyajian maksimal '.($option['max'] ?? 160).' karakter.';
            }
        }

        return $messages;
    }

    /**
     * @param  array<int, array<string, mixed>>  $optionSchema
     * @param  array<string, mixed>  $customization
     */
    private function customizationPrice(array $optionSchema, array $customization): float
    {
        $price = 0.0;

        foreach ($optionSchema as $option) {
            if (! array_key_exists($option['key'], $customization)) {
                continue;
            }

            $selectedValues = is_array($customization[$option['key']])
                ? $customization[$option['key']]
                : [$customization[$option['key']]];

            foreach ($option['options'] ?? [] as $choice) {
                if (in_array($choice['value'], $selectedValues, true)) {
                    $price += (float) ($choice['price'] ?? 0);
                }
            }
        }

        return $price;
    }

    /**
     * @param  array<int, array<string, mixed>>  $optionSchema
     * @param  array<string, mixed>  $customization
     */
    private function customizationSummary(array $optionSchema, array $customization): string
    {
        $summary = [];

        foreach ($optionSchema as $option) {
            if (! array_key_exists($option['key'], $customization)) {
                continue;
            }

            $value = $customization[$option['key']];

            if ($option['type'] === 'textarea') {
                if (trim((string) $value) !== '') {
                    $summary[] = $option['label'].': '.trim((string) $value);
                }

                continue;
            }

            $selectedValues = is_array($value) ? $value : [$value];
            $labels = collect($option['options'] ?? [])
                ->filter(fn (array $choice): bool => in_array($choice['value'], $selectedValues, true))
                ->pluck('label')
                ->all();

            if ($labels !== []) {
                $summary[] = $option['label'].': '.implode(', ', $labels);
            }
        }

        return implode(' / ', $summary);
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

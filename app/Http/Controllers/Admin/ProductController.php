<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProductController extends Controller
{
    private const IMAGE_DIRECTORIES = [
        'menu' => [
            'minuman' => 'menu/drinks',
            'makanan' => 'menu/food',
            'camilan' => 'menu/food',
        ],
        'product' => [
            'biji-kopi' => 'products/coffee-beans',
            'merchandise' => 'products/merchandise',
        ],
    ];

    public function index(Request $request): View
    {
        $products = Product::query()
            ->with('category')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->string('search')->toString().'%');
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category_id', $request->integer('category'));
            })
            ->orderBy('name')
            ->get();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'category' => $request->string('category')->toString(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['image']);
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store($this->imageDirectoryFor($validated), 's3');

            if ($imagePath === false) {
                throw new RuntimeException('Gagal mengunggah gambar produk ke penyimpanan.');
            }

            $validated['image_path'] = $imagePath;
        }

        Product::create($validated);

        return redirect()->route('admin.products.index')->with('status', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['image']);
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('image')) {
            $oldPath = $product->image_path;
            $imagePath = $request->file('image')->store($this->imageDirectoryFor($validated), 's3');

            if ($imagePath === false) {
                throw new RuntimeException('Gagal mengunggah gambar produk ke penyimpanan.');
            }

            $validated['image_path'] = $imagePath;
            $product->update($validated);
            $this->deleteImageIfUnreferenced($oldPath);

            return redirect()->route('admin.products.index')->with('status', 'Produk berhasil diperbarui.');
        }

        $product->update($validated);

        return redirect()->route('admin.products.index')->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return back()->with('error', 'Produk yang sudah digunakan pada pesanan tidak dapat dihapus.');
        }

        $imagePath = $product->image_path;
        $product->delete();
        $this->deleteImageIfUnreferenced($imagePath);

        return redirect()->route('admin.products.index')->with('status', 'Produk berhasil dihapus.');
    }

    public function toggleAvailability(Product $product): RedirectResponse
    {
        $product->update(['is_available' => ! $product->is_available]);

        $status = $product->is_available ? 'Produk tersedia kembali.' : 'Produk ditandai stok habis.';

        return back()->with('status', $status);
    }

    /**
     * @param  array<string, mixed>  $productData
     */
    private function imageDirectoryFor(array $productData): string
    {
        $category = Category::query()->findOrFail($productData['category_id']);
        $directory = self::IMAGE_DIRECTORIES[$productData['catalog_type']][$category->slug] ?? null;

        if ($directory === null) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori ini tidak mendukung unggahan gambar.',
            ]);
        }

        return $directory;
    }

    private function deleteImageIfUnreferenced(?string $imagePath): void
    {
        if (
            $imagePath === null
            || preg_match('#^(menu|products)/[A-Za-z0-9._/-]+$#D', $imagePath) !== 1
            || str_contains($imagePath, '..')
            || Product::query()->where('image_path', $imagePath)->exists()
        ) {
            return;
        }

        if (! Storage::disk('s3')->delete($imagePath)) {
            throw new RuntimeException('Gagal menghapus gambar yang tidak lagi digunakan.');
        }
    }
}

@extends('layouts.app')

@section('title', $product->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/catalog.css') }}">
@endpush

@section('content')
    <main class="catalog-page product-detail-page">
        <article class="product-detail">
            <div class="product-detail-image-wrap">
                <div class="product-detail-image">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="product-detail-photo" onerror="this.onerror=null;this.src='{{ asset('assets/img/logo/coffee-cup.png') }}';">
                </div>
            </div>

            <div class="product-detail-content">
                <span class="catalog-eyebrow">{{ $product->category->name }}</span>
                <h1>{{ $product->name }}</h1>
                @php
                    $optionSchema = $product->category->option_schema ?? [];
                @endphp
                <div class="product-detail-price-row">
                    <p class="product-detail-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                    @if ($product->category->badge_label)
                        <span class="product-detail-tag">{{ $product->category->badge_label }}</span>
                    @endif
                </div>
                @if ($product->description)
                    <p class="product-detail-description">{{ $product->description }}</p>
                @endif

                <form class="product-detail-form" method="POST" action="{{ route('cart.items.store') }}" data-cart-add-form>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <div class="option-group">
                        <label for="quantity">Jumlah</label>
                        <div class="quantity-picker" data-quantity-picker>
                            <button class="quantity-picker-step" type="button" data-quantity-step="-1" aria-label="Kurangi jumlah" disabled>-</button>
                            <input class="quantity-picker-input" id="quantity" name="quantity" type="number" min="1" max="99" value="{{ old('quantity', 1) }}" required>
                            <button class="quantity-picker-step" type="button" data-quantity-step="1" aria-label="Tambah jumlah">+</button>
                        </div>
                    </div>

                    @foreach ($optionSchema as $option)
                        @php
                            $optionKey = $option['key'];
                            $optionType = $option['type'];
                            $choices = $option['options'] ?? [];
                            $isRequired = $option['required'] ?? false;
                            $defaultChoice = $choices[0]['value'] ?? '';
                            $selectedValue = old('customization.'.$optionKey, $option['default'] ?? $defaultChoice);
                            $selectedValues = old('customization.'.$optionKey, []);
                            $selectedValues = is_array($selectedValues) ? $selectedValues : [];
                        @endphp

                        @if ($optionType === 'radio')
                            <fieldset class="option-group option-choice-group">
                                <legend>{{ $option['label'] }}</legend>
                                <div class="option-choice-list">
                                    @foreach ($choices as $choice)
                                        <label class="option-choice-card">
                                            <input
                                                class="option-choice-input"
                                                type="radio"
                                                name="customization[{{ $optionKey }}]"
                                                value="{{ $choice['value'] }}"
                                                @checked($selectedValue === $choice['value'])
                                                @required($isRequired)
                                            >
                                            <span>{{ $choice['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @elseif ($optionType === 'select')
                            <div class="option-group">
                                <label for="customization-{{ $optionKey }}">{{ $option['label'] }}</label>
                                <div class="custom-select">
                                    <select
                                        id="customization-{{ $optionKey }}"
                                        name="customization[{{ $optionKey }}]"
                                        @required($isRequired)
                                    >
                                        @foreach ($choices as $choice)
                                            <option value="{{ $choice['value'] }}" @selected($selectedValue === $choice['value'])>
                                                {{ $choice['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-select-chevron />
                                </div>
                            </div>
                        @elseif ($optionType === 'checkbox')
                            <fieldset class="option-group">
                                <legend>{{ $option['label'] }}</legend>
                                @foreach ($choices as $choice)
                                    <label>
                                        <input
                                            type="checkbox"
                                            name="customization[{{ $optionKey }}][]"
                                            value="{{ $choice['value'] }}"
                                            @checked(in_array($choice['value'], $selectedValues, true))
                                        >
                                        {{ $choice['label'] }}
                                        @if (($choice['price'] ?? 0) > 0)
                                            (+Rp {{ number_format($choice['price'], 0, ',', '.') }})
                                        @endif
                                    </label>
                                @endforeach
                            </fieldset>
                        @elseif ($optionType === 'textarea')
                            <div class="option-group">
                                <label for="customization-{{ $optionKey }}">{{ $option['label'] }}</label>
                                <textarea
                                    id="customization-{{ $optionKey }}"
                                    name="customization[{{ $optionKey }}]"
                                    maxlength="{{ $option['max'] ?? 160 }}"
                                    @required($isRequired)
                                >{{ old('customization.'.$optionKey) }}</textarea>
                            </div>
                        @endif

                        @foreach ($errors->getMessages() as $errorKey => $messages)
                            @if (str_starts_with($errorKey, 'customization.'.$optionKey))
                                <p class="catalog-error" role="alert">{{ $messages[0] }}</p>
                            @endif
                        @endforeach
                    @endforeach

                    @if ($product->catalog_type === 'product')
                        <input type="hidden" name="order_type" value="expedited_shipping">
                    @else
                        <div class="option-group">
                            <label for="order-type">Metode Pemenuhan</label>
                            <div class="custom-select">
                                <select id="order-type" name="order_type" required>
                                    <option value="instant_pickup" @selected(old('order_type', 'instant_pickup') === 'instant_pickup')>Ambil di Tempat</option>
                                    <option value="instant_delivery" @selected(old('order_type') === 'instant_delivery')>Antar Instan</option>
                                </select>
                                <x-select-chevron />
                            </div>
                        </div>
                    @endif

                    @if ($product->category->slug === 'biji-kopi')
                        @php
                            $roast = $product->catalog_attributes['roast_level'] ?? 'Medium';
                            $roastValue = match ($roast) {
                                'Light' => 25,
                                'Medium' => 50,
                                'Dark' => 85,
                                default => 50,
                            };
                            $flavors = array_values(array_unique(array_filter(array_map(
                                'trim',
                                explode(',', $product->catalog_attributes['coffee_tastes_like'] ?? 'Citrus, Cherry, Caramel'),
                            ))));
                            $origin = $product->catalog_attributes['origin'] ?? 'Indonesia';
                            $process = $product->catalog_attributes['process'] ?? 'Washed';
                            $elevation = $product->catalog_attributes['elevation'] ?? '1200-1600m';
                            $subRegion = $product->catalog_attributes['sub_region'] ?? 'Toraja';
                        @endphp

                        <section class="product-specs-block" aria-label="Metadata produk kopi">
                            <div class="spec-section-header">
                                <h2>Tingkat Sangrai</h2>
                            </div>
                            <div class="roast-meter" aria-label="Tingkat sangrai {{ $roast }}">
                                <div class="roast-meter-labels">
                                    <span>Terang</span>
                                    <span>{{ $roast }}</span>
                                    <span>Gelap</span>
                                </div>
                                <div class="roast-meter-track">
                                    <div class="roast-meter-fill" style="width: {{ $roastValue }}%"></div>
                                </div>
                            </div>

                            <div class="spec-section-header">
                                <h2>Profil Rasa</h2>
                            </div>
                            <div class="flavor-grid">
                                @foreach ($flavors as $flavor)
                                    <div class="flavor-item">
                                        <span class="flavor-badge">✓</span>
                                        <span>{{ $flavor }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="spec-section-header">
                                <h2>Asal & Proses</h2>
                            </div>
                            <div class="origin-grid">
                                <div class="origin-item">
                                    <span class="origin-label">Negara Asal</span>
                                    <strong>{{ $origin }}</strong>
                                </div>
                                <div class="origin-item">
                                    <span class="origin-label">Proses</span>
                                    <strong>{{ $process }}</strong>
                                </div>
                                <div class="origin-item">
                                    <span class="origin-label">Ketinggian</span>
                                    <strong>{{ $elevation }}</strong>
                                </div>
                                <div class="origin-item">
                                    <span class="origin-label">Subwilayah</span>
                                    <strong>{{ $product->catalog_attributes['sub_region'] ?? 'Toraja' }}</strong>
                                </div>
                            </div>
                        </section>
                    @endif

                    @error('customization')
                        <p class="catalog-error" role="alert">{{ $message }}</p>
                    @enderror
                    @error('order_type')
                        <p class="catalog-error" role="alert">{{ $message }}</p>
                    @enderror
                    @error('quantity')
                        <p class="catalog-error" role="alert">{{ $message }}</p>
                    @enderror
                    <p class="cart-feedback" data-cart-feedback role="status" aria-live="polite"></p>
                    <button class="catalog-primary-button" type="submit">Tambahkan ke Keranjang</button>
                </form>
            </div>
        </article>

        @php
            $similarItems = \App\Models\Product::query()
                ->where('catalog_type', $product->catalog_type)
                ->where('is_available', true)
                ->whereKeyNot($product->getKey())
                ->limit(4)
                ->get();
        @endphp

        @if ($similarItems->isNotEmpty())
            <section class="product-similar" aria-labelledby="similar-products-title">
                <div class="similar-header">
                    <p class="catalog-eyebrow">Produk serupa</p>
                    <h2 id="similar-products-title">Jelajahi pilihan lain</h2>
                </div>
                <div class="similar-grid">
                    @foreach ($similarItems as $similar)
                        <a href="{{ $product->catalog_type === 'product' ? route('products.show', $similar->slug) : route('menu.show', $similar->slug) }}" class="similar-card">
                            <div class="similar-card-media">
                                <img src="{{ $similar->image_url }}" alt="{{ $similar->name }}" onerror="this.onerror=null;this.src='{{ asset('assets/img/logo/coffee-cup.png') }}';">
                            </div>
                            <div class="similar-card-content">
                                <span>{{ $similar->category->name ?? 'Katalog' }}</span>
                                <h3>{{ $similar->name }}</h3>
                                <strong>Rp {{ number_format((float) $similar->price, 0, ',', '.') }}</strong>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @php
            $reviews = data_get($product, 'reviews', data_get($product, 'catalog_attributes.reviews', []));
            $reviews = is_array($reviews) ? $reviews : (is_iterable($reviews) ? iterator_to_array($reviews) : []);
            $reviewRatings = array_values(array_filter(array_map(static fn ($review) => isset($review['rating']) ? (int) $review['rating'] : null, $reviews)));
            $reviewCount = count($reviewRatings);
            $averageReview = $reviewCount > 0 ? round(array_sum($reviewRatings) / $reviewCount, 1) : 0;
            $visibleReviews = array_slice($reviews, 0, 3);
        @endphp

        <section class="product-reviews" aria-labelledby="product-reviews-title">
            <div class="similar-header">
                <p class="catalog-eyebrow">Ulasan</p>
                <h2 id="product-reviews-title">Ulasan & Rating Pelanggan</h2>
            </div>

            @if ($reviewCount > 0)
                <div class="review-summary">
                    <div class="review-score-wrap">
                        <span class="review-score">{{ number_format($averageReview, 1) }} / 5.0</span>
                        <span class="review-stars" aria-label="Rating {{ $averageReview }} dari 5">{{ str_repeat('★', (int) round($averageReview)) }}</span>
                    </div>
                    <p>{{ $reviewCount }} ulasan dari pelanggan.</p>
                </div>

                <div class="review-list">
                    @foreach ($visibleReviews as $review)
                        @php
                            $reviewRating = isset($review['rating']) ? max(1, min(5, (int) $review['rating'])) : 5;
                            $reviewAuthor = $review['author'] ?? $review['customer'] ?? 'Customer';
                            $reviewMessage = $review['comment'] ?? $review['message'] ?? '';
                        @endphp

                        <article class="review-item">
                            <div class="review-item-header">
                                <strong>{{ $reviewAuthor }}</strong>
                                <span aria-label="Rating {{ $reviewRating }} dari 5">{{ str_repeat('★', $reviewRating) }}</span>
                            </div>
                            @if ($reviewMessage !== '')
                                <p>{{ $reviewMessage }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @else
                <div class="review-empty-state" role="status">
                    <p>Belum Ada Rating untuk Produk Ini</p>
                    <span>Ulasan pelanggan akan tampil di sini setelah tersedia.</span>
                </div>
            @endif
        </section>
    </main>
@endsection

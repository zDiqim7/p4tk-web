@extends('admin.layout')

@section('title', 'Pelanggan')

@section('content')
    <header class="admin-page-heading">
        <div>
            <p class="admin-eyebrow">Rekap pesanan</p>
            <h1>Pelanggan</h1>
            <p>Daftar baca-saja berdasarkan pesanan yang tersimpan.</p>
        </div>
    </header>

    <p class="admin-loading-state" data-admin-loading role="status" aria-live="polite" hidden>
        Memuat daftar pelanggan.
    </p>

    <section class="admin-customer-list" aria-label="Daftar pelanggan">
        @forelse ($customers as $customer)
            <article class="admin-customer-card">
                <header>
                    <h2>{{ $customer->name ?? 'Nama belum tersedia' }}</h2>
                    <p>{{ $customer->phone ?? 'Nomor telepon belum tersedia' }}</p>
                </header>
                <dl>
                    <div>
                        <dt>Jumlah pesanan</dt>
                        <dd>{{ $customer->orders_count }}</dd>
                    </div>
                    <div>
                        <dt>Pesanan terakhir</dt>
                        <dd>{{ $customer->orders_max_created_at ? \Illuminate\Support\Carbon::parse($customer->orders_max_created_at)->format('d M Y, H:i') : 'Belum tersedia' }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="admin-empty-state">Belum ada pelanggan dengan pesanan.</p>
        @endforelse
    </section>

    {{ $customers->links() }}
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin-navigation.js') }}" defer></script>
@endpush

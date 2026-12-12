<footer class="site-footer">
    <div class="site-footer-main">
        <div class="site-footer-identity">
            <img src="{{ asset('assets/img/logo/coffee-cup.png') }}" alt="" width="72" height="72">
            <div>
                <p class="site-footer-name">{{ $businessSettings?->business_name ?? 'Kopisthetics' }}</p>
                @if (filled($businessSettings?->footer_description))
                    <p class="site-footer-description">{{ $businessSettings->footer_description }}</p>
                @endif
            </div>
        </div>

        <nav class="site-footer-links" aria-label="Navigasi footer">
            <div>
                <h2>Navigasi Utama</h2>
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('menu.index') }}">Menu</a>
                <a href="{{ route('products.index') }}">Katalog</a>
            </div>
            <div>
                <h2>Informasi</h2>
                <a href="{{ route('about') }}">Tentang Kami</a>
                <a href="{{ route('home') }}#kontak">Kontak</a>
            </div>
        </nav>
    </div>

    <div class="site-footer-meta">
        <a class="footer-admin-link" href="{{ route('admin.login') }}">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="16" height="16">
                <path d="M4.5 7V5a3.5 3.5 0 0 1 7 0v2M3 7h10v7H3z" fill="none" stroke="currentColor" stroke-width="1.7" />
            </svg>
            Portal Petugas
        </a>

        <p class="site-footer-copyright">
            © {{ now()->year }} {{ $businessSettings?->business_name ?? 'Kopisthetics' }}. Hak cipta dilindungi.
        </p>

        @php
            $socialLabels = [
                'facebook' => 'Facebook',
                'youtube' => 'YouTube',
                'twitter' => 'Twitter',
                'github' => 'GitHub',
            ];
        @endphp
        @if (collect($businessSettings?->social_links ?? [])->contains(fn ($url) => filled($url)))
            <nav class="footer-social-nav" aria-label="Media sosial">
                @foreach ($socialLabels as $platform => $label)
                    @php
                        $url = $businessSettings?->social_links[$platform] ?? null;
                    @endphp
                    @if (is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL))
                        <a class="footer-social-link" href="{{ $url }}" aria-label="{{ $label }}" title="{{ $label }}" target="_blank" rel="noopener noreferrer">
                            @switch($platform)
                                @case('facebook')
                                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24">
                                        <path fill="currentColor" d="M13.5 21v-8.2h2.8l.4-3.2h-3.2v-2c0-.9.3-1.6 1.6-1.6h1.7V3.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.3H7.3v3.2h2.8V21h3.4Z" />
                                    </svg>
                                    @break
                                @case('youtube')
                                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24">
                                        <path fill="currentColor" d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z" />
                                    </svg>
                                    @break
                                @case('twitter')
                                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24">
                                        <path fill="currentColor" d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z" />
                                    </svg>
                                    @break
                                @case('github')
                                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24">
                                        <path fill="currentColor" d="M12 .5C5.65.5.5 5.65.5 12c0 5.09 3.3 9.4 7.88 10.93.58.1.79-.25.79-.55v-2.06c-3.21.7-3.89-1.36-3.89-1.36-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.71.08-.71 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.56-.29-5.26-1.28-5.26-5.7 0-1.26.45-2.29 1.19-3.1-.12-.29-.52-1.46.11-3.04 0 0 .97-.31 3.18 1.18a11.08 11.08 0 0 1 5.79 0c2.21-1.5 3.18-1.18 3.18-1.18.63 1.58.11 1.84 1.19 3.1 0 4.43-2.7 5.4-5.27 5.68.41.36.78 1.06.78 2.14v3.18c0 .3.21.66.8.55A11.5 11.5 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z" />
                                    </svg>
                                    @break
                            @endswitch
                        </a>
                    @endif
                @endforeach
            </nav>
        @endif
    </div>
</footer>

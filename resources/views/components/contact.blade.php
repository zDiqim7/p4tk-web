<section id="kontak" class="contact-section" aria-labelledby="contact-title">
    <div class="contact-section-inner">
        <header class="contact-heading">
            <h2 id="contact-title">Hubungi Kami</h2>
            <p>Kirim pertanyaan melalui kontak bisnis atau formulir pesan.</p>
        </header>

        <div class="contact-actions">
            @if (filled($businessSettings?->phone))
                <article class="contact-action">
                    <h3>Telepon</h3>
                    <p>Hubungi nomor telepon bisnis.</p>
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $businessSettings->phone) }}">
                        {{ $businessSettings->phone }}
                    </a>
                </article>
            @endif

            @if (filled($businessSettings?->whatsapp_url))
                <article class="contact-action">
                    <h3>WhatsApp</h3>
                    <p>Kirim pesan melalui WhatsApp.</p>
                    <a href="{{ $businessSettings->whatsapp_url }}" target="_blank" rel="noopener noreferrer">
                        Buka WhatsApp
                    </a>
                </article>
            @endif

            @if (filled($businessSettings?->email))
                <article class="contact-action">
                    <h3>Email</h3>
                    <p>Kirim pesan ke alamat email bisnis.</p>
                    <a href="mailto:{{ $businessSettings->email }}">{{ $businessSettings->email }}</a>
                </article>
            @endif

            @if (filled($businessSettings?->maps_url) || filled($businessSettings?->address))
                <article class="contact-action">
                    <h3>Lokasi</h3>
                    @if (filled($businessSettings?->address))
                        <p>{{ $businessSettings->address }}</p>
                    @endif
                    @if (filled($businessSettings?->maps_url))
                        <a href="{{ $businessSettings->maps_url }}" target="_blank" rel="noopener noreferrer">
                            Buka Google Maps
                        </a>
                    @endif
                </article>
            @endif
        </div>

        <div class="contact-message">
            <div>
                <h3>Kirim Pesan</h3>
                <p>Pesan akan tersimpan untuk ditinjau oleh petugas.</p>
            </div>

            @if (session('status'))
                <p class="contact-feedback contact-feedback-success" role="status">{{ session('status') }}</p>
            @endif

            @if ($errors->any())
                <div class="contact-feedback contact-feedback-error" role="alert">
                    <p>Periksa kembali data yang kamu kirim.</p>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('contact.store') }}" data-submit-once>
                @csrf
                <div class="contact-form-grid">
                    <div class="contact-field">
                        <label for="contact-name">Nama</label>
                        <input id="contact-name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
                    </div>
                    <div class="contact-field">
                        <label for="contact-email">Email</label>
                        <input id="contact-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                    </div>
                    <div class="contact-field contact-field-wide">
                        <label for="contact-subject">Subjek</label>
                        <input id="contact-subject" name="subject" value="{{ old('subject') }}" maxlength="255">
                    </div>
                    <div class="contact-field contact-field-wide">
                        <label for="contact-message-body">Pesan</label>
                        <textarea id="contact-message-body" name="message" rows="5" maxlength="5000" required>{{ old('message') }}</textarea>
                    </div>
                </div>
                <p class="form-submit-status" data-submit-status role="status" aria-live="polite"></p>
                <button class="contact-submit" type="submit">Kirim Pesan</button>
            </form>
        </div>
    </div>
</section>

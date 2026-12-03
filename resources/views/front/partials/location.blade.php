@php
    $storeName = $settings->displayName();
    $fullAddress = $settings->fullAddress() ?: 'Casablanca, Maroc';
    $mapQuery = urlencode(trim(($settings->store_address ?: '').' '.($settings->store_city ?: '')) ?: $fullAddress);
    $mapEmbed = 'https://www.google.com/maps?q='.$mapQuery.'&output=embed';
    $mapDirections = 'https://www.google.com/maps/dir/?api=1&destination='.$mapQuery;
    $phone = $settings->store_phone;
@endphp

<section id="contact" class="section section--cream location">
    <div class="container">
        <div class="row g-5 align-items-stretch">

            <div class="col-lg-5">
                <p class="section-eyebrow reveal">Nous rendre visite</p>
                <h2 class="section-title reveal">La maison vous attend</h2>
                <p class="location__intro reveal">
                    Passez nous voir pour toucher, comparer et repartir avec la pièce qui vous plaît.
                    Notre équipe vous conseille avec plaisir.
                </p>

                <ul class="location__list reveal">
                    @if ($settings->store_address || $settings->store_city)
                        <li>
                            <span class="location__icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                            <div>
                                <span class="location__label">Adresse</span>
                                <span class="location__value">
                                    {{ $settings->store_address }}
                                    @if ($settings->store_city)
                                        <br>{{ $settings->store_city }}
                                    @endif
                                </span>
                            </div>
                        </li>
                    @endif

                    @if ($settings->opening_hours)
                        <li>
                            <span class="location__icon"><i class="bi bi-clock" aria-hidden="true"></i></span>
                            <div>
                                <span class="location__label">Horaires</span>
                                <span class="location__value">{!! nl2br(e($settings->opening_hours)) !!}</span>
                            </div>
                        </li>
                    @endif

                    @if ($phone)
                        <li>
                            <span class="location__icon"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                            <div>
                                <span class="location__label">Téléphone</span>
                                <a class="location__value" href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a>
                            </div>
                        </li>
                    @endif

                    @if ($settings->store_email)
                        <li>
                            <span class="location__icon"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                            <div>
                                <span class="location__label">E-mail</span>
                                <a class="location__value" href="mailto:{{ $settings->store_email }}">{{ $settings->store_email }}</a>
                            </div>
                        </li>
                    @endif
                </ul>

                <div class="location__actions reveal">
                    @if ($phone)
                        <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="btn btn-noir">
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                            Appeler
                        </a>
                    @endif
                    <a href="{{ $mapDirections }}" target="_blank" rel="noopener" class="btn btn-outline-noir">
                        <i class="bi bi-signpost-split" aria-hidden="true"></i>
                        Itinéraire
                    </a>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="location__map reveal">
                    <iframe
                        src="{{ $mapEmbed }}"
                        title="Carte {{ $storeName }} — {{ $fullAddress }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen></iframe>
                    <div class="location__map-badge">
                        <i class="bi bi-shop" aria-hidden="true"></i>
                        <span>{{ $storeName }} · {{ $settings->store_city ?: 'Maroc' }}</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

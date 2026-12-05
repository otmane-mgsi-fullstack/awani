@extends('admin.layout.app')

@section('title', 'Réglages — '.$settings->displayName())

@section('content')
    @php
        // Champs rattachés à chaque section : permet de rouvrir le bon onglet
        // lorsqu'une erreur de validation est renvoyée par le serveur.
        $settingsTabs = [
            'shop' => [
                'store_name', 'store_email', 'store_phone', 'store_city', 'store_country',
                'store_address', 'opening_hours', 'currency', 'currency_symbol', 'store_logo', 'favicon',
            ],
            'orders' => ['order_form_enabled', 'whatsapp_number', 'whatsapp_order_message'],
            'banner' => [
                'announcement_bar_active', 'announcement_bar_text', 'banner_title', 'banner_subtitle',
                'banner_button_text', 'banner_button_link', 'banner_image',
            ],
            'seo' => [
                'meta_title', 'meta_description', 'google_analytics_id',
                'facebook_url', 'instagram_url', 'tiktok_url',
            ],
            'legal' => ['footer_text', 'about_text', 'terms_conditions', 'privacy_policy', 'return_policy'],
        ];

        $activeSettingsTab = 'shop';

        foreach ($settingsTabs as $tab => $fields) {
            if ($errors->hasAny($fields)) {
                $activeSettingsTab = $tab;
                break;
            }
        }
    @endphp

    <div class="page-head">
        <div>
            <h1>Réglages</h1>
            <p>Informations du magasin, commande, bannière, SEO et pages légales — une section à la fois.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn-soft" href="{{ route('home') }}" target="_blank" rel="noopener">
                <i data-lucide="globe"></i>Voir la boutique
            </a>
            <button class="btn-dark-x" type="submit" form="settingsForm">
                <i data-lucide="check"></i>Enregistrer
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <b>Quelques champs doivent être corrigés :</b>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="settingsForm" method="POST" action="{{ route('admin.settings.update') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12 col-lg-3 col-xxl-3">
                <div class="card-x settings-nav-card">
                    <div class="card-head"><h2>Sections</h2></div>
                    <div class="nav flex-column nav-pills settings-nav" id="settingsTabs" role="tablist" aria-orientation="vertical">
                        <button class="nav-link {{ $activeSettingsTab === 'shop' ? 'active' : '' }}"
                                id="settings-shop-tab" data-bs-toggle="tab" data-bs-target="#settings-shop"
                                type="button" role="tab" aria-controls="settings-shop"
                                aria-selected="{{ $activeSettingsTab === 'shop' ? 'true' : 'false' }}">
                            <i data-lucide="store"></i><span>Magasin</span>
                        </button>
                        <button class="nav-link {{ $activeSettingsTab === 'orders' ? 'active' : '' }}"
                                id="settings-orders-tab" data-bs-toggle="tab" data-bs-target="#settings-orders"
                                type="button" role="tab" aria-controls="settings-orders"
                                aria-selected="{{ $activeSettingsTab === 'orders' ? 'true' : 'false' }}">
                            <i data-lucide="shopping-bag"></i><span>Commande &amp; WhatsApp</span>
                        </button>
                        <button class="nav-link {{ $activeSettingsTab === 'banner' ? 'active' : '' }}"
                                id="settings-banner-tab" data-bs-toggle="tab" data-bs-target="#settings-banner"
                                type="button" role="tab" aria-controls="settings-banner"
                                aria-selected="{{ $activeSettingsTab === 'banner' ? 'true' : 'false' }}">
                            <i data-lucide="megaphone"></i><span>Bannière &amp; annonce</span>
                        </button>
                        <button class="nav-link {{ $activeSettingsTab === 'seo' ? 'active' : '' }}"
                                id="settings-seo-tab" data-bs-toggle="tab" data-bs-target="#settings-seo"
                                type="button" role="tab" aria-controls="settings-seo"
                                aria-selected="{{ $activeSettingsTab === 'seo' ? 'true' : 'false' }}">
                            <i data-lucide="search"></i><span>SEO &amp; réseaux</span>
                        </button>
                        <button class="nav-link {{ $activeSettingsTab === 'legal' ? 'active' : '' }}"
                                id="settings-legal-tab" data-bs-toggle="tab" data-bs-target="#settings-legal"
                                type="button" role="tab" aria-controls="settings-legal"
                                aria-selected="{{ $activeSettingsTab === 'legal' ? 'true' : 'false' }}">
                            <i data-lucide="file-text"></i><span>Pied de page &amp; légal</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-9 col-xxl-6">
                <div class="tab-content settings-tab-content" id="settingsTabsContent">
                    <div class="tab-pane fade {{ $activeSettingsTab === 'shop' ? 'show active' : '' }}"
                         id="settings-shop" role="tabpanel" aria-labelledby="settings-shop-tab" tabindex="0">
                        <div class="card-x">
                            <div class="card-head"><h2>Informations du magasin</h2></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="store_name">Nom du magasin</label>
                                    <input type="text" class="form-control" id="store_name" name="store_name"
                                           value="{{ old('store_name', $settings->store_name) }}" placeholder="Awani">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="store_email">E-mail de contact</label>
                                    <input type="email" class="form-control" id="store_email" name="store_email"
                                           value="{{ old('store_email', $settings->store_email) }}" placeholder="contact@awani.ma">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="store_phone">Téléphone</label>
                                    <input type="text" class="form-control" id="store_phone" name="store_phone"
                                           value="{{ old('store_phone', $settings->store_phone) }}" placeholder="+212 6 00 00 00 00">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="store_city">Ville</label>
                                    <input type="text" class="form-control" id="store_city" name="store_city"
                                           value="{{ old('store_city', $settings->store_city) }}" placeholder="Casablanca">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="store_country">Pays</label>
                                    <input type="text" class="form-control" id="store_country" name="store_country"
                                           value="{{ old('store_country', $settings->store_country ?? 'Maroc') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="store_address">Adresse</label>
                                    <input type="text" class="form-control" id="store_address" name="store_address"
                                           value="{{ old('store_address', $settings->store_address) }}" placeholder="N° et rue">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="opening_hours">Horaires d’ouverture</label>
                                    <textarea class="form-control" id="opening_hours" name="opening_hours" rows="2"
                                              placeholder="Lun – Sam : 9h00 – 19h00">{{ old('opening_hours', $settings->opening_hours) }}</textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold" for="currency">Devise (code)</label>
                                    <input type="text" class="form-control" id="currency" name="currency"
                                           value="{{ old('currency', $settings->currency ?? 'MAD') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold" for="currency_symbol">Symbole</label>
                                    <input type="text" class="form-control" id="currency_symbol" name="currency_symbol"
                                           value="{{ old('currency_symbol', $settings->currency_symbol ?? 'DH') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold" for="store_logo">Logo (chemin ou URL)</label>
                                    <input type="text" class="form-control" id="store_logo" name="store_logo"
                                           value="{{ old('store_logo', $settings->store_logo) }}" placeholder="images/logo.svg">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="favicon">Favicon (chemin ou URL)</label>
                                    <input type="text" class="form-control" id="favicon" name="favicon"
                                           value="{{ old('favicon', $settings->favicon) }}" placeholder="images/favicon.png">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade {{ $activeSettingsTab === 'orders' ? 'show active' : '' }}"
                         id="settings-orders" role="tabpanel" aria-labelledby="settings-orders-tab" tabindex="0">
                        <div class="card-x">
                            <div class="card-head"><h2>Commande &amp; WhatsApp</h2></div>
                            <div class="pref-row">
                                <div>
                                    <b>Activer le formulaire de commande</b>
                                    <small class="d-block text-secondary">Les clients peuvent commander directement depuis la fiche produit.</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="order_form_enabled" value="0">
                                    <input class="form-check-input" type="checkbox" id="order_form_enabled"
                                           name="order_form_enabled" value="1" aria-label="Activer le formulaire de commande"
                                           @checked(old('order_form_enabled', $settings->order_form_enabled ?? true))>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="whatsapp_number">Numéro WhatsApp</label>
                                    <input type="text" class="form-control" id="whatsapp_number" name="whatsapp_number"
                                           value="{{ old('whatsapp_number', $settings->whatsapp_number) }}" placeholder="212600000000">
                                    <small class="text-secondary">Indiquez le numéro sans espaces ni « + ».</small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="whatsapp_order_message">Message WhatsApp pré-rempli</label>
                                    <textarea class="form-control" id="whatsapp_order_message" name="whatsapp_order_message" rows="3">{{ old('whatsapp_order_message', $settings->whatsapp_order_message) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade {{ $activeSettingsTab === 'banner' ? 'show active' : '' }}"
                         id="settings-banner" role="tabpanel" aria-labelledby="settings-banner-tab" tabindex="0">
                        <div class="card-x">
                            <div class="card-head"><h2>Bannière &amp; annonce</h2></div>
                            <div class="pref-row">
                                <div>
                                    <b>Barre d’annonce</b>
                                    <small class="d-block text-secondary">Affiche un bandeau d’information en haut de la vitrine.</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="announcement_bar_active" value="0">
                                    <input class="form-check-input" type="checkbox" id="announcement_bar_active"
                                           name="announcement_bar_active" value="1" aria-label="Activer la barre d’annonce"
                                           @checked(old('announcement_bar_active', $settings->announcement_bar_active ?? false))>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="announcement_bar_text">Texte de l’annonce</label>
                                    <input type="text" class="form-control" id="announcement_bar_text" name="announcement_bar_text"
                                           value="{{ old('announcement_bar_text', $settings->announcement_bar_text) }}"
                                           placeholder="Livraison offerte dès 500 DH">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="banner_title">Titre de la bannière</label>
                                    <input type="text" class="form-control" id="banner_title" name="banner_title"
                                           value="{{ old('banner_title', $settings->banner_title) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="banner_subtitle">Sous-titre</label>
                                    <input type="text" class="form-control" id="banner_subtitle" name="banner_subtitle"
                                           value="{{ old('banner_subtitle', $settings->banner_subtitle) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold" for="banner_button_text">Texte du bouton</label>
                                    <input type="text" class="form-control" id="banner_button_text" name="banner_button_text"
                                           value="{{ old('banner_button_text', $settings->banner_button_text) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold" for="banner_button_link">Lien du bouton</label>
                                    <input type="text" class="form-control" id="banner_button_link" name="banner_button_link"
                                           value="{{ old('banner_button_link', $settings->banner_button_link) }}" placeholder="/produits">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold" for="banner_image">Image (chemin ou URL)</label>
                                    <input type="text" class="form-control" id="banner_image" name="banner_image"
                                           value="{{ old('banner_image', $settings->banner_image) }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade {{ $activeSettingsTab === 'seo' ? 'show active' : '' }}"
                         id="settings-seo" role="tabpanel" aria-labelledby="settings-seo-tab" tabindex="0">
                        <div class="card-x">
                            <div class="card-head"><h2>SEO &amp; réseaux sociaux</h2></div>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="meta_title">Titre SEO</label>
                                    <input type="text" class="form-control" id="meta_title" name="meta_title"
                                           value="{{ old('meta_title', $settings->meta_title) }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="meta_description">Description SEO</label>
                                    <textarea class="form-control" id="meta_description" name="meta_description" rows="2" maxlength="500">{{ old('meta_description', $settings->meta_description) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="google_analytics_id">Google Analytics</label>
                                    <input type="text" class="form-control" id="google_analytics_id" name="google_analytics_id"
                                           value="{{ old('google_analytics_id', $settings->google_analytics_id) }}" placeholder="G-XXXXXXXXXX">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="facebook_url">Facebook</label>
                                    <input type="text" class="form-control" id="facebook_url" name="facebook_url"
                                           value="{{ old('facebook_url', $settings->facebook_url) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="instagram_url">Instagram</label>
                                    <input type="text" class="form-control" id="instagram_url" name="instagram_url"
                                           value="{{ old('instagram_url', $settings->instagram_url) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="tiktok_url">TikTok</label>
                                    <input type="text" class="form-control" id="tiktok_url" name="tiktok_url"
                                           value="{{ old('tiktok_url', $settings->tiktok_url) }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade {{ $activeSettingsTab === 'legal' ? 'show active' : '' }}"
                         id="settings-legal" role="tabpanel" aria-labelledby="settings-legal-tab" tabindex="0">
                        <div class="card-x">
                            <div class="card-head"><h2>Pied de page &amp; pages légales</h2></div>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="footer_text">Texte du pied de page</label>
                                    <textarea class="form-control" id="footer_text" name="footer_text" rows="2">{{ old('footer_text', $settings->footer_text) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="about_text">À propos</label>
                                    <textarea class="form-control" id="about_text" name="about_text" rows="3">{{ old('about_text', $settings->about_text) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="terms_conditions">Conditions générales</label>
                                    <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="3">{{ old('terms_conditions', $settings->terms_conditions) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="privacy_policy">Politique de confidentialité</label>
                                    <textarea class="form-control" id="privacy_policy" name="privacy_policy" rows="3">{{ old('privacy_policy', $settings->privacy_policy) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="return_policy">Politique de retour</label>
                                    <textarea class="form-control" id="return_policy" name="return_policy" rows="3">{{ old('return_policy', $settings->return_policy) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-9 offset-lg-3 col-xxl-3 offset-xxl-0">
                <div class="card-x mb-3">
                    <div class="card-head"><h2>Aperçu du magasin</h2></div>
                    <div class="d-flex align-items-center gap-3">
                        @if ($settings->logoUrl())
                            <img src="{{ $settings->logoUrl() }}" alt="{{ $settings->displayName() }}"
                                 style="width:56px;height:56px;border-radius:14px;object-fit:cover">
                        @else
                            <span class="logo" style="background:linear-gradient(135deg,#6366f1,#4338ca);width:56px;height:56px;border-radius:14px;display:grid;place-items:center;color:#fff">
                                <i data-lucide="shopping-bag" style="width:24px;height:24px"></i>
                            </span>
                        @endif
                        <div>
                            <b class="d-block">{{ $settings->displayName() }}</b>
                            <small class="text-secondary">{{ $settings->store_city ?: 'Ville non renseignée' }}</small>
                            <small class="d-block text-secondary">{{ $settings->store_email ?: 'E-mail non renseigné' }}</small>
                        </div>
                    </div>
                    <div class="stat-grid mt-3">
                        <div class="stat"><small>Devise</small><b>{{ $settings->currency ?: 'MAD' }}</b></div>
                        <div class="stat"><small>Symbole</small><b>{{ $settings->currencySymbol() }}</b></div>
                    </div>
                    <p class="text-secondary small mb-0 mt-2">
                        Ces informations alimentent la vitrine, les e-mails et les pages légales.
                    </p>
                </div>

                <div class="card-x mb-3">
                    <div class="card-head"><h2>Raccourcis</h2></div>
                    <div class="row-item">
                        <span class="thumb" style="background:#eef2fd;color:#4338ca"><i data-lucide="package"></i></span>
                        <div class="meta"><b>Produits</b><small>Catalogue et stock</small></div>
                        <a class="icon-btn sm" href="{{ route('admin.products.index') }}" aria-label="Ouvrir les produits"><i data-lucide="chevron-right"></i></a>
                    </div>
                    <div class="row-item">
                        <span class="thumb" style="background:#ecf6ef;color:#047857"><i data-lucide="shopping-bag"></i></span>
                        <div class="meta"><b>Commandes</b><small>Suivi et préparation</small></div>
                        <a class="icon-btn sm" href="{{ route('admin.orders.index') }}" aria-label="Ouvrir les commandes"><i data-lucide="chevron-right"></i></a>
                    </div>
                    <div class="row-item">
                        <span class="thumb" style="background:#fdf3ea;color:#b45309"><i data-lucide="calculator"></i></span>
                        <div class="meta"><b>Comptabilité</b><small>Entrées et sorties</small></div>
                        <a class="icon-btn sm" href="{{ route('admin.accounting.index') }}" aria-label="Ouvrir la comptabilité"><i data-lucide="chevron-right"></i></a>
                    </div>
                </div>

                <div class="card-x">
                    <div class="card-head"><h2>Sauvegarde</h2></div>
                    <p class="text-secondary small">
                        Les modifications sont appliquées immédiatement à la vitrine. Pensez à sauvegarder
                        régulièrement la base de données.
                    </p>
                    <button class="btn-dark-x w-100" type="submit" form="settingsForm">
                        <i data-lucide="check"></i>Enregistrer les réglages
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const nav = document.getElementById('settingsTabs');
            if (!nav || !window.bootstrap) {
                return;
            }

            const storageKey = 'awani-settings-tab';
            const hasErrors = @json($errors->any());
            const triggers = Array.from(nav.querySelectorAll('[data-bs-toggle="tab"]'));

            // Sur mobile, la navigation devient horizontale : on centre
            // l'onglet actif pour qu'il reste visible.
            const revealActiveTab = () => {
                const active = nav.querySelector('.nav-link.active');

                if (!active || nav.scrollWidth <= nav.clientWidth) {
                    return;
                }

                const navBox = nav.getBoundingClientRect();
                const tabBox = active.getBoundingClientRect();
                const offset = (tabBox.left + tabBox.width / 2) - (navBox.left + navBox.width / 2);
                const maxScroll = nav.scrollWidth - nav.clientWidth;

                nav.scrollTo({
                    left: Math.max(0, Math.min(maxScroll, nav.scrollLeft + offset)),
                    behavior: 'smooth',
                });
            };

            // Restaure la dernière section consultée, sauf si une erreur
            // de validation doit ouvrir une autre section.
            if (!hasErrors) {
                const saved = sessionStorage.getItem(storageKey);
                const trigger = saved ? triggers.find((item) => item.dataset.bsTarget === saved) : null;

                if (trigger) {
                    bootstrap.Tab.getOrCreateInstance(trigger).show();
                }
            }

            revealActiveTab();
            window.addEventListener('load', revealActiveTab);

            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(revealActiveTab);
            }

            triggers.forEach((trigger) => {
                trigger.addEventListener('shown.bs.tab', (event) => {
                    sessionStorage.setItem(storageKey, event.target.dataset.bsTarget);
                });
            });
        });
    </script>
@endpush

@php
    $oldProductSlug = old('product_slug');
    $orderAction = $oldProductSlug ? route('order.store', $oldProductSlug) : '#';
@endphp

<div class="modal fade order-modal" id="orderModal" tabindex="-1"
     aria-labelledby="orderModalLabel" aria-hidden="true"
     data-currency="{{ $settings->currencySymbol() }}"
     data-has-errors="{{ $errors->any() ? '1' : '0' }}"
     data-order-url-template="{{ route('order.store', ['product' => '__PRODUCT__']) }}">

    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header order-modal__header">
                <div>
                    <p class="order-modal__eyebrow">Commande directe</p>
                    <h2 class="modal-title order-modal__title" id="orderModalLabel">Finaliser ma commande</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>

            <form id="orderForm" method="POST" action="{{ $orderAction }}">
                @csrf

                <input type="hidden" name="product_id" id="orderProductId" value="{{ old('product_id') }}">
                <input type="hidden" name="product_slug" id="orderProductSlug" value="{{ old('product_slug') }}">
                <input type="hidden" name="product_name" id="orderProductName" value="{{ old('product_name') }}">
                <input type="hidden" name="product_price" id="orderProductPrice" value="{{ old('product_price') }}">
                <input type="hidden" name="product_stock" id="orderProductStock" value="{{ old('product_stock') }}">
                <input type="hidden" name="product_image" id="orderProductImage" value="{{ old('product_image') }}">

                <div class="modal-body order-modal__body">

                    {{-- Erreurs de validation --}}
                    <div id="orderErrors" class="order-modal__errors {{ $errors->any() ? '' : 'd-none' }}">
                        @if ($errors->any())
                            <p class="order-modal__errors-title">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                Merci de vérifier les informations :
                            </p>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Récapitulatif produit --}}
                    <div class="order-modal__product">
                        <div class="order-modal__thumb">
                            <img id="orderProductThumb"
                                 src="{{ old('product_image') ?: 'https://placehold.co/160x160/F3EEE5/C9A24B?text=Awani' }}"
                                 alt="{{ old('product_name') ?: 'Produit sélectionné' }}"
                                 width="80" height="80">
                        </div>
                        <div class="order-modal__product-info">
                            <span class="order-modal__product-label">Votre produit</span>
                            <strong id="orderProductLabel">{{ old('product_name') ?: 'Choisissez un produit' }}</strong>
                            <span class="order-modal__unit">
                                <span id="orderUnitPrice">0,00</span> {{ $settings->currencySymbol() }} / unité
                            </span>
                        </div>
                    </div>

                    {{-- Formulaire client --}}
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label for="orderName" class="form-label">Nom complet <span aria-hidden="true">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="orderName" name="name" value="{{ old('name') }}"
                                   placeholder="Votre nom" required autocomplete="name">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="orderPhone" class="form-label">Téléphone <span aria-hidden="true">*</span></label>
                            <input type="tel" class="form-control @error('phone') is-invalid @enderror"
                                   id="orderPhone" name="phone" value="{{ old('phone') }}"
                                   placeholder="06 00 00 00 00" required autocomplete="tel">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="orderCity" class="form-label">Ville <span aria-hidden="true">*</span></label>
                            <input type="text" class="form-control @error('city') is-invalid @enderror"
                                   id="orderCity" name="city" value="{{ old('city') }}"
                                   placeholder="Casablanca" required autocomplete="address-level2">
                            @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="orderQuantity" class="form-label">Quantité <span aria-hidden="true">*</span></label>
                            <input type="number" class="form-control @error('quantity') is-invalid @enderror"
                                   id="orderQuantity" name="quantity" value="{{ old('quantity', 1) }}"
                                   min="1" step="1" required>
                            @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label for="orderAddress" class="form-label">Adresse de livraison <span aria-hidden="true">*</span></label>
                            <input type="text" class="form-control @error('address') is-invalid @enderror"
                                   id="orderAddress" name="address" value="{{ old('address') }}"
                                   placeholder="Rue, numéro, quartier…" required autocomplete="street-address">
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label for="orderNotes" class="form-label">Notes (facultatif)</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror"
                                      id="orderNotes" name="notes" rows="2"
                                      placeholder="Une précision pour la livraison ?">{{ old('notes') }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <p class="order-modal__hint">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        Un seul produit par commande · Paiement à la livraison
                    </p>
                </div>

                <div class="modal-footer order-modal__footer">
                    <div class="order-modal__total">
                        <span>Total</span>
                        <strong id="orderTotal">0,00 {{ $settings->currencySymbol() }}</strong>
                    </div>
                    <button type="submit" class="btn btn-or btn-lg" id="orderSubmit">
                        Confirmer la commande
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

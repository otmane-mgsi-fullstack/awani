@extends('layouts.store')

@section('title', 'Merci pour votre commande — '.$settings->displayName())

@section('content')
    <section class="section section--ivory thanks">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="thanks__card reveal">
                        <span class="thanks__icon">
                            <i class="bi bi-check2" aria-hidden="true"></i>
                        </span>

                        <p class="section-eyebrow">Commande enregistrée</p>
                        <h1 class="thanks__title">Merci {{ $order->customer_name }} !</h1>
                        <p class="thanks__text">
                            Votre commande <strong>{{ $order->order_number }}</strong> a bien été reçue.
                            Notre équipe vous appelle au <strong>{{ $order->customer_phone }}</strong>
                            pour confirmer la livraison.
                        </p>

                        <div class="thanks__summary">
                            <div class="thanks__row">
                                <span>Produit</span>
                                <strong>{{ $order->product_name }}</strong>
                            </div>
                            <div class="thanks__row">
                                <span>Quantité</span>
                                <strong>{{ $order->quantity }}</strong>
                            </div>
                            <div class="thanks__row">
                                <span>Livraison</span>
                                <strong>{{ $order->address }}, {{ $order->city }}</strong>
                            </div>
                            <div class="thanks__row thanks__row--total">
                                <span>Total</span>
                                <strong>{{ $order->totalFormatted() }}</strong>
                            </div>
                        </div>

                        <div class="thanks__actions">
                            <a href="{{ route('products.index') }}" class="btn btn-noir">
                                Continuer mes achats
                            </a>
                            <a href="{{ route('home') }}" class="btn btn-outline-noir">
                                Retour à l’accueil
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

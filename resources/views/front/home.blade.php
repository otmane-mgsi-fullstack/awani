@extends('layouts.store')

{{-- Les balises SEO sont gérées par le layout ($settings->meta_title…). --}}

@section('content')
    @include('front.partials.hero')
    @include('front.partials.advantages')
    @include('front.partials.categories')
    @include('front.partials.top-products')
    @include('front.partials.promotions')
    @include('front.partials.latest-products')
    @include('front.partials.about')
    @include('front.partials.reviews')
    @include('front.partials.location')
@endsection

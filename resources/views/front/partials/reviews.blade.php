<section id="avis" class="section section--ivory reviews">
    <div class="container">
        <div class="section-head section-head--center">
            <div>
                <p class="section-eyebrow reveal">Ils nous font confiance</p>
                <h2 class="section-title reveal">Des mots qui réchauffent la maison</h2>
            </div>
        </div>

        @if ($reviews->isEmpty())
            <div class="empty-state reveal">
                <i class="bi bi-chat-quote" aria-hidden="true"></i>
                <p>Les premiers avis de nos clients seront publiés très bientôt.</p>
            </div>
        @else
            <div class="row g-3 g-lg-4">
                @foreach ($reviews as $review)
                    <div class="col-md-6 col-lg-4">
                        <article class="review-card reveal">
                            <div class="review-card__stars" role="img" aria-label="Note : {{ $review->rating }} sur 5">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>
                                @endfor
                            </div>

                            @if ($review->title)
                                <h3 class="review-card__title">{{ $review->title }}</h3>
                            @endif

                            <p class="review-card__comment">« {{ $review->comment }} »</p>

                            <footer class="review-card__footer">
                                <span class="review-card__avatar">{{ $review->initial() }}</span>
                                <div>
                                    <span class="review-card__author">{{ $review->author_name }}</span>
                                    @if ($review->product)
                                        <a href="{{ route('products.show', $review->product) }}" class="review-card__product">
                                            {{ $review->product->name }}
                                        </a>
                                    @endif
                                </div>
                                @if ($review->is_verified_purchase)
                                    <span class="review-card__verified" title="Achat vérifié">
                                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                                    </span>
                                @endif
                            </footer>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

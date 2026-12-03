@php
    $aboutText = $settings->about_text
        ?: "Chez ".$settings->displayName().", nous croyons qu’une belle table commence par de beaux objets. Depuis notre atelier à ".($settings->store_city ?: 'Casablanca').", nous sélectionnons des ustensiles, de la vaisselle et de l’électroménager qui allient savoir-faire, élégance et durabilité.\n\nChaque pièce est pensée pour le quotidien des familles marocaines : robuste, pratique et intemporelle. Notre promesse est simple : vous accompagner avec des produits justes, à un prix honnête, et un service à votre écoute.";
    $aboutImage = 'https://placehold.co/800x900/F3EEE5/C9A24B?text=Maison+Awani';
@endphp

<section id="a-propos" class="section section--cream about">
    <div class="container">
        <div class="row align-items-center g-5">

            <div class="col-lg-6">
                <div class="about__visual reveal">
                    <div class="about__image-wrap">
                        <img src="{{ $settings->bannerUrl() ?: $aboutImage }}"
                             alt="L’univers {{ $settings->displayName() }}"
                             loading="lazy" width="800" height="900">
                    </div>
                    <div class="about__seal" aria-hidden="true">
                        <span class="about__seal-number">10+</span>
                        <span class="about__seal-text">ans<br>d’expérience</span>
                    </div>
                    <div class="about__frame" aria-hidden="true"></div>
                </div>
            </div>

            <div class="col-lg-6">
                <p class="section-eyebrow reveal">Notre maison</p>
                <h2 class="section-title reveal">Le goût des belles choses, pour tous les jours</h2>

                <div class="about__text reveal">
                    @foreach (preg_split('/\R{2,}/', trim($aboutText)) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>

                <div class="about__stats reveal">
                    <div class="about__stat">
                        <span class="about__stat-value">+5 000</span>
                        <span class="about__stat-label">clients servis</span>
                    </div>
                    <div class="about__stat">
                        <span class="about__stat-value">7</span>
                        <span class="about__stat-label">univers produits</span>
                    </div>
                    <div class="about__stat">
                        <span class="about__stat-value">100%</span>
                        <span class="about__stat-label">sélection contrôlée</span>
                    </div>
                </div>

                <a href="{{ route('products.index') }}" class="btn btn-outline-noir btn-lg reveal">
                    Découvrir nos produits
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

        </div>
    </div>
</section>

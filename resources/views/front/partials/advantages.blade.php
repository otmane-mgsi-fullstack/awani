@php
    $advantages = [
        ['icon' => 'bi-award', 'title' => 'Qualité garantie', 'text' => 'Des marques fiables et des matériaux durables, contrôlés à la réception.'],
        ['icon' => 'bi-bag-check', 'title' => 'Commande simple', 'text' => 'Pas de compte ni de panier. Choisissez, commandez, c’est tout.'],
        ['icon' => 'bi-headset', 'title' => 'Service client', 'text' => 'Une équipe disponible pour vous conseiller avant et après l’achat.'],
        ['icon' => 'bi-gem', 'title' => 'Sélection soignée', 'text' => 'Chaque pièce est choisie pour son élégance et son usage quotidien.'],
    ];
@endphp

<section id="avantages" class="advantages">
    <div class="container">
        <div class="advantages__grid">
            @foreach ($advantages as $advantage)
                <article class="advantage reveal">
                    <span class="advantage__icon">
                        <i class="bi {{ $advantage['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="advantage__title">{{ $advantage['title'] }}</h2>
                        <p class="advantage__text">{{ $advantage['text'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

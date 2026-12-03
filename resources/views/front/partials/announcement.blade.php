@if ($settings->announcement_bar_active && $settings->announcement_bar_text)
    <div class="announcement-bar" id="announcementBar">
        <div class="container d-flex align-items-center justify-content-center gap-2">
            <i class="bi bi-stars" aria-hidden="true"></i>
            <p class="announcement-bar__text">{{ $settings->announcement_bar_text }}</p>
            <button type="button" class="announcement-bar__close" data-announcement-close aria-label="Fermer le bandeau">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
    </div>
@endif

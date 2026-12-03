/* =====================================================================
   AWANI — Interactions de la boutique
   Vanilla JS, sans dépendance (Bootstrap est déjà chargé à part).
   Tout est désactivé proprement si prefers-reduced-motion.
   ===================================================================== */

(function () {
    'use strict';

    // Marqueur pour n'activer les animations que si JS est disponible.
    document.documentElement.classList.add('js');

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* -----------------------------------------------------------------
       1. Bandeau d'annonce : mémorise la fermeture pour la session
       ----------------------------------------------------------------- */
    var announcement = document.getElementById('announcementBar');
    var announcementClose = document.querySelector('[data-announcement-close]');

    if (announcement && sessionStorage.getItem('awani_announcement_closed') === '1') {
        announcement.classList.add('is-hidden');
    }

    if (announcement && announcementClose) {
        announcementClose.addEventListener('click', function () {
            announcement.classList.add('is-hidden');
            sessionStorage.setItem('awani_announcement_closed', '1');
        });
    }

    /* -----------------------------------------------------------------
       2. Navbar : transparente en haut, noire au scroll
       ----------------------------------------------------------------- */
    var navbar = document.getElementById('storeNavbar');
    var backToTop = document.getElementById('backToTop');
    var ticking = false;

    function onScroll() {
        var y = window.scrollY || window.pageYOffset;

        if (navbar) {
            navbar.classList.toggle('is-scrolled', y > 30);
        }

        if (backToTop) {
            backToTop.classList.toggle('is-visible', y > 500);
        }

        ticking = false;
    }

    window.addEventListener('scroll', function () {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(onScroll);
        }
    }, { passive: true });

    onScroll();

    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    /* -----------------------------------------------------------------
       3. Menu mobile : referme après un clic sur un lien
       ----------------------------------------------------------------- */
    var navCollapse = document.getElementById('storeNav');
    if (navCollapse) {
        navCollapse.querySelectorAll('.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992 && navCollapse.classList.contains('show') && window.bootstrap) {
                    bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
                }
            });
        });
    }

    /* -----------------------------------------------------------------
       4. Apparition au scroll (IntersectionObserver)
       ----------------------------------------------------------------- */
    var revealElements = document.querySelectorAll('.reveal');

    if (!reduceMotion && 'IntersectionObserver' in window) {
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

        revealElements.forEach(function (element) {
            revealObserver.observe(element);
        });
    } else {
        // Pas d'animation : tout est visible immédiatement.
        revealElements.forEach(function (element) {
            element.classList.add('is-visible');
        });
    }

    /* -----------------------------------------------------------------
       5. Effet tilt 3D sur les cartes produit (souris uniquement)
       ----------------------------------------------------------------- */
    var canTilt = !reduceMotion
        && window.matchMedia('(hover: hover) and (pointer: fine)').matches
        && window.innerWidth >= 992;

    if (canTilt) {
        document.querySelectorAll('.product-card').forEach(function (card) {
            var inner = card.querySelector('.product-card__inner');
            if (!inner) {
                return;
            }

            var frame = null;

            card.addEventListener('mousemove', function (event) {
                var rect = card.getBoundingClientRect();
                var px = (event.clientX - rect.left) / rect.width - 0.5;
                var py = (event.clientY - rect.top) / rect.height - 0.5;

                if (frame) {
                    window.cancelAnimationFrame(frame);
                }

                frame = window.requestAnimationFrame(function () {
                    var rotateY = (px * 9).toFixed(2);
                    var rotateX = (-py * 7).toFixed(2);
                    inner.style.transform =
                        'perspective(900px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY + 'deg) translateY(-4px)';
                });
            });

            card.addEventListener('mouseleave', function () {
                if (frame) {
                    window.cancelAnimationFrame(frame);
                }
                inner.style.transform = '';
            });
        });
    }

    /* -----------------------------------------------------------------
       6. Filtre par catégorie (section nouveautés, sans rechargement)
       ----------------------------------------------------------------- */
    var latestGrid = document.getElementById('latestGrid');
    var filterEmpty = document.getElementById('filterEmpty');
    var filterButtons = document.querySelectorAll('[data-product-filter]');

    if (latestGrid && filterButtons.length) {
        filterButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var category = button.getAttribute('data-product-filter');

                filterButtons.forEach(function (other) {
                    other.classList.remove('is-active');
                });
                button.classList.add('is-active');

                var visibleCount = 0;

                latestGrid.querySelectorAll('[data-product-item]').forEach(function (item) {
                    var show = category === 'all' || item.getAttribute('data-category') === category;
                    item.hidden = !show;

                    if (show) {
                        visibleCount++;

                        // Les cartes masquées puis réaffichées doivent être visibles.
                        var card = item.querySelector('.reveal');
                        if (card) {
                            card.classList.add('is-visible');
                        }
                    }
                });

                if (filterEmpty) {
                    filterEmpty.hidden = visibleCount > 0;
                }
            });
        });
    }

    /* -----------------------------------------------------------------
       7. Galerie de la fiche produit (miniatures)
       ----------------------------------------------------------------- */
    var mainImage = document.getElementById('productMainImage');
    var galleryThumbs = document.querySelectorAll('[data-gallery-src]');

    if (mainImage && galleryThumbs.length) {
        galleryThumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                mainImage.src = thumb.getAttribute('data-gallery-src');
                galleryThumbs.forEach(function (other) {
                    other.classList.remove('is-active');
                });
                thumb.classList.add('is-active');
            });
        });
    }

    /* -----------------------------------------------------------------
       8. Modale de commande : récapitulatif + total en direct
       ----------------------------------------------------------------- */
    var modalEl = document.getElementById('orderModal');

    if (modalEl && window.bootstrap) {
        var form = document.getElementById('orderForm');
        var idInput = document.getElementById('orderProductId');
        var slugInput = document.getElementById('orderProductSlug');
        var nameInput = document.getElementById('orderProductName');
        var priceInput = document.getElementById('orderProductPrice');
        var stockInput = document.getElementById('orderProductStock');
        var imageInput = document.getElementById('orderProductImage');

        var label = document.getElementById('orderProductLabel');
        var thumb = document.getElementById('orderProductThumb');
        var unitPrice = document.getElementById('orderUnitPrice');
        var totalEl = document.getElementById('orderTotal');
        var quantityInput = document.getElementById('orderQuantity');
        var errorsBox = document.getElementById('orderErrors');
        var submitButton = document.getElementById('orderSubmit');

        var currency = modalEl.getAttribute('data-currency') || 'DH';
        var urlTemplate = modalEl.getAttribute('data-order-url-template') || '';

        var numberFormat = new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function formatAmount(value) {
            return numberFormat.format(Number.isFinite(value) ? value : 0);
        }

        function priceValue() {
            return parseFloat(priceInput && priceInput.value) || 0;
        }

        function currentQuantity() {
            var max = stockInput ? parseInt(stockInput.value, 10) : 0;
            var value = quantityInput ? parseInt(quantityInput.value, 10) : 1;

            if (!Number.isFinite(value) || value < 1) {
                value = 1;
            }

            if (max > 0 && value > max) {
                value = max;
            }

            return value;
        }

        function updateTotal() {
            if (unitPrice) {
                unitPrice.textContent = formatAmount(priceValue());
            }

            if (totalEl) {
                totalEl.textContent = formatAmount(priceValue() * currentQuantity()) + ' ' + currency;
            }
        }

        function syncSummaryFromInputs() {
            if (label && nameInput && nameInput.value) {
                label.textContent = nameInput.value;
            }

            if (thumb && imageInput && imageInput.value) {
                thumb.src = imageInput.value;
                thumb.alt = (nameInput && nameInput.value) || 'Produit sélectionné';
            }

            var max = stockInput ? parseInt(stockInput.value, 10) : 0;
            if (quantityInput && max > 0) {
                quantityInput.max = String(max);
            }

            updateTotal();
        }

        // Remplit la modale depuis la carte produit cliquée.
        modalEl.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;

            if (!trigger || !trigger.getAttribute('data-product-id')) {
                syncSummaryFromInputs();
                return;
            }

            if (form) {
                form.reset();
            }

            var id = trigger.getAttribute('data-product-id');
            var slug = trigger.getAttribute('data-product-slug') || id;
            var name = trigger.getAttribute('data-product-name') || '';
            var price = trigger.getAttribute('data-product-price') || '0';
            var stock = trigger.getAttribute('data-product-stock') || '1';
            var image = trigger.getAttribute('data-product-image') || '';

            if (idInput) { idInput.value = id; }
            if (slugInput) { slugInput.value = slug; }
            if (nameInput) { nameInput.value = name; }
            if (priceInput) { priceInput.value = price; }
            if (stockInput) { stockInput.value = stock; }
            if (imageInput) { imageInput.value = image; }

            if (label) { label.textContent = name; }
            if (thumb && image) { thumb.src = image; thumb.alt = name; }

            if (quantityInput) {
                quantityInput.value = '1';
                quantityInput.max = String(Math.max(1, parseInt(stock, 10) || 1));
            }

            // L'action du formulaire cible le bon produit (binding par slug).
            if (form && urlTemplate) {
                form.action = urlTemplate.replace('__PRODUCT__', encodeURIComponent(slug));
            }

            // Une nouvelle commande repart avec une zone d'erreurs propre.
            if (errorsBox) {
                errorsBox.classList.add('d-none');
            }

            if (submitButton) {
                submitButton.disabled = false;
            }

            updateTotal();
        });

        if (quantityInput) {
            quantityInput.addEventListener('input', updateTotal);
            quantityInput.addEventListener('change', function () {
                quantityInput.value = String(currentQuantity());
                updateTotal();
            });
        }

        // Empêche le double envoi.
        if (form && submitButton) {
            form.addEventListener('submit', function () {
                submitButton.disabled = true;
            });
        }

        // Après une erreur de validation, on rouvre la modale automatiquement.
        if (modalEl.getAttribute('data-has-errors') === '1' && idInput && idInput.value) {
            syncSummaryFromInputs();
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }
})();

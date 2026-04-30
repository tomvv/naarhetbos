(function ($, Drupal, once, window, document) {

  Drupal.behaviors.headerScroll = {
    attach: function (context, settings) {
      // Sticky-header offset for the smooth-scroll landing point.
      var scrollOffset = 200;

      // Header shrink on scroll (throttled via rAF to avoid Firefox
      // scroll-linked effect warning and to play nice with async panning).
      once('nhb-header-scroll', 'body').forEach(function () {
        var shrinkHeader = 50;
        var headerTicking = false;
        function updateHeader() {
          headerTicking = false;
          if (window.innerWidth <= 550) {
            return;
          }
          var menuItems = document.querySelectorAll('nav#main-menu ul.menu > li');
          var cutMenuItem = Math.round(menuItems.length / 2);
          var target = menuItems[cutMenuItem];
          if (window.pageYOffset >= shrinkHeader) {
            document.body.classList.add('shrink');
            if (target) target.style.marginLeft = '200px';
          }
          else {
            document.body.classList.remove('shrink');
            if (target) target.style.marginLeft = '0px';
          }
        }
        window.addEventListener('scroll', function () {
          if (!headerTicking) {
            window.requestAnimationFrame(updateHeader);
            headerTicking = true;
          }
        }, { passive: true });
        updateHeader();
      });

      // Derive a section slug from a menu href: works for both '/bosbaden'
      // and '#bosbaden' style links. Returns null when the link isn't a
      // section pointer.
      function slugFromHref(href) {
        if (!href) {
          return null;
        }
        var hashIndex = href.indexOf('#');
        if (hashIndex >= 0) {
          var afterHash = href.substring(hashIndex + 1);
          return afterHash || null;
        }
        // Strip protocol+host so absolute URLs still work, then take the
        // first path segment.
        var path = href.replace(/^https?:\/\/[^/]+/, '');
        var segments = path.split('/').filter(Boolean);
        return segments.length === 1 ? segments[0] : null;
      }

      function scrollToTarget(target) {
        var top = Math.max(0, target.getBoundingClientRect().top + window.pageYOffset - scrollOffset);
        $('html, body').stop(true).animate({ scrollTop: top }, 600);
      }

      // Smooth-scroll on click; keep URL pretty as /slug instead of /#slug.
      $(once('nhb-onepager-link', '#main-menu a', context)).on('click', function (event) {
        var slug = slugFromHref(this.getAttribute('href') || '');
        if (!slug) {
          return;
        }
        var target = document.getElementById(slug);
        if (!target) {
          return;
        }
        event.preventDefault();
        scrollToTarget(target);
        if (window.history && window.history.pushState) {
          window.history.pushState(null, '', '/' + slug);
        }
      });

      // On initial load, if the URL has a hash (because /bosbaden was
      // redirected to /#bosbaden), scroll to the section and rewrite the URL
      // back to the pretty alias form.
      once('nhb-onepager-initial-hash', 'body').forEach(function () {
        var hash = window.location.hash;
        if (!hash || hash.length < 2) {
          return;
        }
        var slug = hash.slice(1);
        var target = document.getElementById(slug);
        if (!target) {
          return;
        }
        // Defer one frame so layout is settled before measuring.
        window.requestAnimationFrame(function () {
          var top = Math.max(0, target.getBoundingClientRect().top + window.pageYOffset - scrollOffset);
          window.scrollTo(0, top);
          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', '/' + slug);
          }
        });
      });
    },
  };

  /**
   * Mobile horizontal carousel for agenda event-cards.
   *
   * Datelist paragraphs are rendered as siblings inside a layout_paragraphs
   * region (no .field-items wrapper). This behaviour finds runs of
   * consecutive .event-card siblings and wraps each run in
   * <div.event-carousel><div.event-carousel__track>…</div>…</div>,
   * with prev/next chevron buttons. The horizontal scroll-snap layout is
   * applied via the matching @media (max-width: 760px) CSS rules; on desktop
   * the track stays a regular block stack and the chevrons are hidden.
   */
  Drupal.behaviors.eventCarousel = {
    attach: function (context) {
      once('nhb-event-carousel', 'body', context).forEach(function () {
        var cards = document.querySelectorAll('.event-card:not(.event-carousel__track .event-card)');
        if (!cards.length) {
          return;
        }

        // Group consecutive .event-card siblings sharing the same parent.
        var groups = [];
        cards.forEach(function (card) {
          var last = groups[groups.length - 1];
          if (
            last &&
            last.parent === card.parentNode &&
            last.cards[last.cards.length - 1].nextElementSibling === card
          ) {
            last.cards.push(card);
          } else {
            groups.push({ parent: card.parentNode, cards: [card] });
          }
        });

        groups.forEach(function (group) {
          // No point making a carousel for a single card.
          if (group.cards.length < 2) {
            return;
          }

          var wrap = document.createElement('div');
          wrap.className = 'event-carousel';
          var track = document.createElement('div');
          track.className = 'event-carousel__track';

          group.parent.insertBefore(wrap, group.cards[0]);
          wrap.appendChild(track);
          group.cards.forEach(function (card) {
            track.appendChild(card);
          });

          var svgPrev = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>';
          var svgNext = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';

          var prev = document.createElement('button');
          prev.type = 'button';
          prev.className = 'event-carousel__btn event-carousel__btn--prev';
          prev.setAttribute('aria-label', 'Vorige');
          prev.innerHTML = svgPrev;

          var next = document.createElement('button');
          next.type = 'button';
          next.className = 'event-carousel__btn event-carousel__btn--next';
          next.setAttribute('aria-label', 'Volgende');
          next.innerHTML = svgNext;

          wrap.appendChild(prev);
          wrap.appendChild(next);

          // Pagination dots, one per card. Clicking a dot scrolls to that card.
          var dots = document.createElement('div');
          dots.className = 'event-carousel__dots';
          dots.setAttribute('role', 'tablist');
          var dotEls = group.cards.map(function (card, idx) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'event-carousel__dot';
            dot.setAttribute('role', 'tab');
            dot.setAttribute('aria-label', 'Ga naar kaart ' + (idx + 1));
            dot.addEventListener('click', function () {
              card.scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' });
            });
            dots.appendChild(dot);
            return dot;
          });
          wrap.appendChild(dots);

          function activeIndex() {
            var trackLeft = track.scrollLeft;
            var best = 0;
            var bestDist = Infinity;
            for (var i = 0; i < group.cards.length; i++) {
              var dist = Math.abs(group.cards[i].offsetLeft - trackLeft);
              if (dist < bestDist) { bestDist = dist; best = i; }
            }
            return best;
          }
          function updateDots() {
            var idx = activeIndex();
            dotEls.forEach(function (d, i) {
              d.classList.toggle('is-active', i === idx);
              d.setAttribute('aria-selected', i === idx ? 'true' : 'false');
            });
          }
          function updateState() {
            var overflow = track.scrollWidth - track.clientWidth;
            // No horizontal overflow (e.g. desktop layout): hide both arrows.
            if (overflow <= 1) {
              wrap.classList.add('at-start');
              wrap.classList.add('at-end');
              wrap.classList.add('no-overflow');
              return;
            }
            wrap.classList.remove('no-overflow');
            wrap.classList.toggle('at-start', track.scrollLeft <= 0);
            wrap.classList.toggle('at-end', track.scrollLeft >= overflow - 1);
            updateDots();
          }
          function step(direction) {
            var firstCard = track.querySelector(':scope > .event-card');
            var amount = firstCard
              ? firstCard.getBoundingClientRect().width + 12
              : track.clientWidth * 0.85;
            track.scrollBy({ left: direction * amount, behavior: 'smooth' });
          }

          prev.addEventListener('click', function () { step(-1); });
          next.addEventListener('click', function () { step(1); });
          track.addEventListener('scroll', updateState, { passive: true });
          window.addEventListener('resize', updateState);
          // Defer the initial measurement until after layout settles, so the
          // mobile flex layout has applied its dimensions before we decide
          // whether to show the next-arrow.
          window.requestAnimationFrame(updateState);
        });
      });
    },
  };

  /**
   * Mobile hamburger menu.
   *
   * On mobile breakpoints the desktop horizontal menu is replaced with a
   * fixed top-right toggle button that slides in a right-side drawer with
   * the menu links. Closes on link click, ESC, or backdrop click.
   */
  Drupal.behaviors.mobileMenu = {
    attach: function (context) {
      once('nhb-mobile-menu', '#main-menu', context).forEach(function (nav) {
        var ul = nav.querySelector('ul.menu');
        if (!ul) {
          return;
        }
        if (!ul.id) {
          ul.id = 'main-menu-list';
        }

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'mobile-menu-toggle';
        btn.setAttribute('aria-label', 'Menu');
        btn.setAttribute('aria-controls', ul.id);
        btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML = '<span class="mobile-menu-toggle__bars" aria-hidden="true"></span>';
        document.body.appendChild(btn);

        var backdrop = document.createElement('div');
        backdrop.className = 'mobile-menu-backdrop';
        document.body.appendChild(backdrop);

        function setOpen(open) {
          nav.classList.toggle('is-open', open);
          document.body.classList.toggle('menu-open', open);
          btn.classList.toggle('is-open', open);
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        btn.addEventListener('click', function () {
          setOpen(!nav.classList.contains('is-open'));
        });
        backdrop.addEventListener('click', function () { setOpen(false); });
        ul.querySelectorAll('a').forEach(function (a) {
          a.addEventListener('click', function () { setOpen(false); });
        });
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape' && nav.classList.contains('is-open')) {
            setOpen(false);
            btn.focus();
          }
        });
      });
    },
  };

})(jQuery, Drupal, once, this, this.document);

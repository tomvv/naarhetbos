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

})(jQuery, Drupal, once, this, this.document);

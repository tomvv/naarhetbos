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

      // Resolve href -> DOM element, supporting numeric ids.
      function targetForHref(href) {
        if (!href) {
          return null;
        }
        var hashIndex = href.indexOf('#');
        if (hashIndex < 0) {
          return null;
        }
        var id = href.substring(hashIndex + 1);
        if (!id) {
          return null;
        }
        return document.getElementById(id);
      }

      // Smooth-scroll on click.
      $(once('nhb-onepager-link', '#main-menu a[href*="#"]', context)).on('click', function (event) {
        var href = this.getAttribute('href') || '';
        var target = targetForHref(href);
        if (!target) {
          return;
        }
        event.preventDefault();
        var top = Math.max(0, target.getBoundingClientRect().top + window.pageYOffset - scrollOffset);
        $('html, body').stop(true).animate({ scrollTop: top }, 600, function () {
          window.history.replaceState(null, '', '#' + target.id);
        });
      });
    },
  };

})(jQuery, Drupal, once, this, this.document);

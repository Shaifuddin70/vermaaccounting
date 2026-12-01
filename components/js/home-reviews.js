(function () {
  var modal = null;
  var previouslyFocused = null;

  function fallbackAvatar(img) {
    var span = document.createElement('span');
    span.className = 'home-review-avatar home-review-avatar--initials home-review-avatar--' + (img.getAttribute('data-tone') || 'blue');
    span.textContent = img.getAttribute('data-initials') || '?';
    span.setAttribute('aria-hidden', 'true');
    img.replaceWith(span);
  }

  function ensureModal() {
    if (modal) return modal;

    modal = document.createElement('div');
    modal.className = 'home-review-modal';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="home-review-modal__backdrop" data-review-modal-close></div>' +
      '<div class="home-review-modal__panel" role="dialog" aria-modal="true" aria-labelledby="home-review-modal-title" tabindex="-1">' +
      '  <button type="button" class="home-review-modal__close" data-review-modal-close aria-label="Close review">&times;</button>' +
      '  <div class="home-review-modal__top">' +
      '    <div class="home-review-modal__author" data-review-modal-author></div>' +
      '    <span class="home-review-modal__google" data-review-modal-google aria-hidden="true"></span>' +
      '  </div>' +
      '  <div class="home-review-modal__rating" data-review-modal-rating></div>' +
      '  <div class="home-review-modal__body">' +
      '    <p class="home-review-modal__text" data-review-modal-text></p>' +
      '  </div>' +
      '  <div class="home-review-modal__footer" data-review-modal-footer></div>' +
      '</div>';

    document.body.appendChild(modal);

    modal.addEventListener('click', function (e) {
      if (e.target.closest('[data-review-modal-close]')) {
        closeModal();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal && !modal.hidden) {
        e.preventDefault();
        closeModal();
      }
    });

    return modal;
  }

  function openModal(card, trigger) {
    var root = ensureModal();
    var textEl = card.querySelector('.home-review-text');
    var nameEl = card.querySelector('.home-review-name');
    var dateEl = card.querySelector('.home-review-date');
    var avatarEl = card.querySelector('.home-review-avatar');
    var ratingEl = card.querySelector('.home-review-rating-row');
    var badgeEl = card.querySelector('.home-review-google-badge');
    var openEl = card.querySelector('.home-review-open');

    var authorWrap = root.querySelector('[data-review-modal-author]');
    var googleWrap = root.querySelector('[data-review-modal-google]');
    var ratingWrap = root.querySelector('[data-review-modal-rating]');
    var textWrap = root.querySelector('[data-review-modal-text]');
    var footerWrap = root.querySelector('[data-review-modal-footer]');
    var panel = root.querySelector('.home-review-modal__panel');

    authorWrap.innerHTML = '';
    var authorRow = document.createElement('div');
    authorRow.className = 'home-review-author';

    if (avatarEl) {
      authorRow.appendChild(avatarEl.cloneNode(true));
    }

    var meta = document.createElement('div');
    meta.className = 'home-review-author-meta';
    var name = document.createElement('div');
    name.className = 'home-review-name';
    name.id = 'home-review-modal-title';
    name.textContent = nameEl ? nameEl.textContent.trim() : 'Review';
    meta.appendChild(name);
    if (dateEl && dateEl.textContent.trim()) {
      var date = document.createElement('div');
      date.className = 'home-review-date';
      date.textContent = dateEl.textContent.trim();
      meta.appendChild(date);
    }
    authorRow.appendChild(meta);
    authorWrap.appendChild(authorRow);

    googleWrap.innerHTML = '';
    if (badgeEl) {
      var badgeClone = badgeEl.cloneNode(true);
      badgeClone.classList.add('home-review-modal__google-badge');
      googleWrap.appendChild(badgeClone);
      googleWrap.removeAttribute('aria-hidden');
    } else {
      googleWrap.setAttribute('aria-hidden', 'true');
    }

    ratingWrap.innerHTML = ratingEl ? ratingEl.innerHTML : '';
    textWrap.textContent = (textEl && (textEl.getAttribute('data-full-text') || textEl.textContent)) || '';

    footerWrap.innerHTML = '';
    var href = openEl ? openEl.getAttribute('href') : (badgeEl && badgeEl.getAttribute('href')) || '';
    if (href) {
      var link = document.createElement('a');
      link.className = 'home-review-open';
      link.href = href;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.innerHTML = 'View on Google<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M14 3h7v7h-2V6.41l-9.29 9.3-1.42-1.42 9.3-9.29H14V3zM5 5h6v2H7v10h10v-4h2v6H5V5z"/></svg>';
      footerWrap.appendChild(link);
    }

    previouslyFocused = trigger || document.activeElement;
    root.hidden = false;
    document.body.classList.add('home-review-modal-open');
    requestAnimationFrame(function () {
      root.classList.add('is-visible');
      if (panel) panel.focus();
    });
  }

  function closeModal() {
    if (!modal || modal.hidden) return;
    modal.classList.remove('is-visible');
    document.body.classList.remove('home-review-modal-open');
    window.setTimeout(function () {
      if (!modal) return;
      modal.hidden = true;
      if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
        previouslyFocused.focus();
      }
      previouslyFocused = null;
    }, 200);
  }

  function initWidget(root) {
    var track = root.querySelector('[data-reviews-track]');
    var prev = root.querySelector('[data-reviews-prev]');
    var next = root.querySelector('[data-reviews-next]');

    root.querySelectorAll('[data-review-avatar]').forEach(function (img) {
      if (img.complete && img.naturalWidth === 0) {
        fallbackAvatar(img);
        return;
      }
      img.addEventListener('error', function () {
        fallbackAvatar(img);
      });
    });

    if (track) {
      var autoTimer = null;
      var autoPaused = false;
      var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      var AUTO_MS = 3000;

      function cardStep() {
        var card = track.querySelector('.home-review-card');
        if (!card) return 340;
        var styles = window.getComputedStyle(track);
        var gap = parseFloat(styles.columnGap || styles.gap || '16') || 16;
        return card.getBoundingClientRect().width + gap;
      }

      function maxScroll() {
        return Math.max(0, track.scrollWidth - track.clientWidth);
      }

      function canScroll() {
        return track.scrollWidth > track.clientWidth + 4;
      }

      function updateNav() {
        var max = Math.max(0, maxScroll() - 2);
        var scrollable = canScroll();
        if (prev) prev.disabled = !scrollable || track.scrollLeft <= 2;
        if (next) next.disabled = !scrollable || track.scrollLeft >= max;
      }

      function stopAuto() {
        if (autoTimer) {
          window.clearInterval(autoTimer);
          autoTimer = null;
        }
      }

      function startAuto() {
        stopAuto();
        if (reduceMotion || autoPaused || !canScroll()) return;
        autoTimer = window.setInterval(function () {
          if (autoPaused || document.hidden || (modal && !modal.hidden)) return;
          if (!canScroll()) return;
          var max = maxScroll();
          if (track.scrollLeft >= max - 4) {
            track.scrollTo({ left: 0, behavior: 'smooth' });
          } else {
            track.scrollBy({ left: cardStep(), behavior: 'smooth' });
          }
        }, AUTO_MS);
      }

      function pauseAuto() {
        autoPaused = true;
        stopAuto();
      }

      function resumeAuto() {
        autoPaused = false;
        startAuto();
      }

      if (prev) {
        prev.addEventListener('click', function () {
          track.scrollBy({ left: -cardStep(), behavior: 'smooth' });
          if (!reduceMotion) {
            stopAuto();
            startAuto();
          }
        });
      }
      if (next) {
        next.addEventListener('click', function () {
          track.scrollBy({ left: cardStep(), behavior: 'smooth' });
          if (!reduceMotion) {
            stopAuto();
            startAuto();
          }
        });
      }

      track.addEventListener('scroll', updateNav, { passive: true });
      window.addEventListener('resize', function () {
        updateNav();
        startAuto();
      });
      root.addEventListener('mouseenter', pauseAuto);
      root.addEventListener('mouseleave', resumeAuto);
      root.addEventListener('focusin', pauseAuto);
      root.addEventListener('focusout', function (e) {
        if (!root.contains(e.relatedTarget)) resumeAuto();
      });
      track.addEventListener('pointerdown', pauseAuto);
      document.addEventListener('visibilitychange', function () {
        if (document.hidden) stopAuto();
        else if (!autoPaused) startAuto();
      });

      updateNav();
      window.setTimeout(updateNav, 100);
      window.setTimeout(function () {
        updateNav();
        startAuto();
      }, 500);
      if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(function () {
          updateNav();
          if (!autoPaused) startAuto();
        }).observe(track);
      }
    }

    root.querySelectorAll('[data-review-more]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var card = btn.closest('.home-review-card');
        if (!card) return;
        openModal(card, btn);
      });
    });
  }

  function boot() {
    document.querySelectorAll('[data-home-reviews]').forEach(initWidget);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();

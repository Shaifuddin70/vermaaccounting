/**
 * Allowlisted conversion events for GA4 (or dataLayer) when analytics is present.
 * Never sends names, emails, phones, messages, tax data, or booking payloads.
 */
(function () {
  var ALLOWED_KEYS = {
    event: true,
    placement: true,
    page_path: true,
    page_category: true,
    link_host: true,
  };

  function pagePath() {
    try {
      return (window.location.pathname || '/').split('?')[0];
    } catch (e) {
      return '/';
    }
  }

  function pageCategory(path) {
    if (path === '/') return 'home';
    if (path.indexOf('/ottawa/') === 0) return 'ottawa_service';
    if (path.indexOf('/ontario/') === 0) return 'ontario_service';
    if (path.indexOf('/service-area') === 0) return 'city';
    if (path.indexOf('/blog') === 0) return 'blog';
    if (path.indexOf('/industries') === 0) return 'industry';
    if (path === '/contact') return 'contact';
    return 'other';
  }

  function sanitize(params) {
    var out = {};
    Object.keys(params || {}).forEach(function (key) {
      if (!ALLOWED_KEYS[key]) return;
      var val = params[key];
      if (val == null) return;
      var str = String(val);
      if (str.length > 120) str = str.slice(0, 120);
      out[key] = str;
    });
    out.page_path = out.page_path || pagePath();
    out.page_category = out.page_category || pageCategory(out.page_path);
    return out;
  }

  function track(eventName, params) {
    var payload = sanitize(Object.assign({ event: eventName }, params || {}));
    try {
      if (typeof window.gtag === 'function') {
        window.gtag('event', eventName, payload);
      } else if (window.dataLayer && typeof window.dataLayer.push === 'function') {
        window.dataLayer.push(payload);
      }
    } catch (err) {
      /* analytics must never break UX */
    }
  }

  window.VermaTrack = { track: track, sanitize: sanitize };

  document.addEventListener('click', function (event) {
    var el = event.target && event.target.closest ? event.target.closest('a, button') : null;
    if (!el) return;

    var href = (el.getAttribute('href') || '').trim();
    var placement = el.getAttribute('data-track-placement') || 'unknown';

    if (href.indexOf('tel:') === 0) {
      track('click_to_call', { placement: placement });
      return;
    }

    if (
      el.hasAttribute('data-calendly-url') ||
      href.indexOf('calendly.com/vermaaccounting-info') !== -1 ||
      (el.id === 'verma-engagement-book')
    ) {
      track('booking_start', { placement: placement || 'booking_link', link_host: 'calendly.com' });
      return;
    }

    if (href.indexOf('wa.me/') !== -1 || href.indexOf('whatsapp') !== -1) {
      track('whatsapp_click', { placement: placement });
    }
  }, true);

  // Form generate_lead: only after server acceptance (site-footer success path).
  window.VermaTrackLead = function (placement) {
    track('generate_lead', { placement: placement || 'enquiry_form' });
  };

  // Confirmed Calendly booking only (origin-validated). Opening the widget stays booking_start.
  function isCalendlyOrigin(origin) {
    try {
      var host = new URL(String(origin || '')).hostname;
      return host === 'calendly.com' || host.slice(-13) === '.calendly.com';
    } catch (e) {
      return false;
    }
  }

  var bookedOnce = false;
  window.addEventListener('message', function (event) {
    try {
      if (!isCalendlyOrigin(event.origin)) {
        return;
      }
      var data = event.data;
      if (typeof data === 'string') {
        try {
          data = JSON.parse(data);
        } catch (parseErr) {
          return;
        }
      }
      if (!data || data.event !== 'calendly.event_scheduled') {
        return;
      }
      if (bookedOnce) {
        return;
      }
      bookedOnce = true;
      track('consultation_booked', { placement: 'calendly_confirmed', link_host: 'calendly.com' });
    } catch (err) {
      /* analytics must never break UX */
    }
  }, false);
})();

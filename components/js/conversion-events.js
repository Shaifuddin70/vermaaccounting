/**
 * Allowlisted conversion events for GA4 (or dataLayer) when analytics is present.
 * Never sends names, emails, phones, messages, tax data, or booking payloads.
 */
(function () {
  if (window.__vermaConversionEventsBound) {
    return;
  }
  window.__vermaConversionEventsBound = true;

  var ALLOWED_KEYS = {
    event: true,
    placement: true,
    page_path: true,
    page_category: true,
    page_type: true,
    link_host: true,
    link_type: true,
    form_type: true,
    method: true,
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
    if (path === '/tax-intake') return 'tax_intake';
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
    out.page_type = out.page_type || out.page_category;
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

  function storageGet(key) {
    try {
      return window.sessionStorage ? window.sessionStorage.getItem(key) : null;
    } catch (e) {
      return null;
    }
  }

  function storageSet(key, value) {
    try {
      if (window.sessionStorage) window.sessionStorage.setItem(key, value);
    } catch (e) {
      /* ignore */
    }
  }

  window.VermaTrack = { track: track, sanitize: sanitize };

  var startedForms = {};

  function formTypeFrom(form) {
    var slugInput = form.querySelector('input[name="form_slug"]');
    var slug = slugInput ? String(slugInput.value || '') : '';
    if (slug === 'contact') return 'contact';
    if (slug === 'tax-intake') return 'tax_intake';
    return null;
  }

  function isTrackableField(el) {
    if (!el || !el.closest) return false;
    var field = el.matches && el.matches('input, select, textarea') ? el : el.closest('input, select, textarea');
    if (!field) return false;
    var type = (field.getAttribute('type') || '').toLowerCase();
    if (type === 'hidden' || type === 'submit' || type === 'button') return false;
    var name = field.getAttribute('name') || '';
    if (name === 'website_url' || name === '_form_token' || name === '_form_ts' || name === 'form_slug') return false;
    return true;
  }

  function trackFormStart(formType, placement) {
    if (!formType || startedForms[formType]) return;
    startedForms[formType] = true;
    track('form_start', { form_type: formType, placement: placement });
  }

  document.addEventListener(
    'focusin',
    function (event) {
      var target = event.target;
      if (target && target.id === 'tax-year-select') {
        var taxForm = document.getElementById('custom-form');
        if (taxForm && formTypeFrom(taxForm) === 'tax_intake') {
          trackFormStart('tax_intake', 'tax_year');
        }
        return;
      }
      if (!isTrackableField(target)) return;
      var form = target.closest('#my-form, #custom-form');
      if (!form) return;
      trackFormStart(formTypeFrom(form), form.id || 'form');
    },
    true
  );

  function isConsultationClick(el, href) {
    if (
      el.hasAttribute('data-calendly-url') ||
      href.indexOf('calendly.com/vermaaccounting-info') !== -1 ||
      el.id === 'verma-engagement-book'
    ) {
      return true;
    }
    if (el.classList && el.classList.contains('appointment-button')) return true;
    var text = (el.textContent || '').replace(/\s+/g, ' ').trim();
    var contactHref = href === '/contact' || href.indexOf('/contact?') === 0;
    return contactHref && /consultation/i.test(text);
  }

  document.addEventListener(
    'click',
    function (event) {
      var el = event.target && event.target.closest ? event.target.closest('a, button') : null;
      if (!el) return;

      var href = (el.getAttribute('href') || '').trim();
      var placement = el.getAttribute('data-track-placement') || 'unknown';

      if (href.indexOf('tel:') === 0) {
        track('phone_click', { placement: placement, link_type: 'tel' });
        return;
      }

      if (href.indexOf('mailto:') === 0) {
        track('email_click', { placement: placement, link_type: 'mailto' });
        return;
      }

      if (isConsultationClick(el, href)) {
        track('consultation_click', {
          placement: placement === 'unknown' ? 'consultation_cta' : placement,
          link_host: href.indexOf('calendly.com') !== -1 ? 'calendly.com' : 'vermaaccounting.ca',
          link_type: href.indexOf('calendly.com') !== -1 ? 'calendly' : 'contact',
        });
        return;
      }

      if (href.indexOf('wa.me/') !== -1 || href.indexOf('whatsapp') !== -1) {
        track('whatsapp_click', { placement: placement });
      }
    },
    true
  );

  /**
   * Fire generate_lead only with a server-issued conversion token.
   * conversion: { form_type, method, token }
   */
  window.VermaTrackLead = function (placementOrConversion, maybeConversion) {
    var conversion = null;
    var placement = 'enquiry_form';

    if (placementOrConversion && typeof placementOrConversion === 'object') {
      conversion = placementOrConversion;
    } else {
      placement = placementOrConversion || 'enquiry_form';
      conversion = maybeConversion || null;
    }

    if (!conversion || !conversion.token || !conversion.form_type) {
      return;
    }

    var formType = String(conversion.form_type);
    if (formType !== 'contact' && formType !== 'tax_intake') {
      return;
    }

    var dedupeKey = 'verma_lead_' + formType + '_' + String(conversion.token);
    if (storageGet(dedupeKey) === '1') {
      return;
    }
    storageSet(dedupeKey, '1');

    var fireLead = function () {
      track('generate_lead', {
        placement: placement,
        form_type: formType,
        method: conversion.method || 'ajax',
        page_type: pageCategory(pagePath()),
      });
    };

    try {
      fetch('/api/conversion-ack', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ token: conversion.token, form_type: formType }),
        credentials: 'same-origin',
        keepalive: true,
      })
        .then(function (response) {
          return response.json().then(function (data) {
            return { ok: response.ok, data: data || {} };
          }).catch(function () {
            return { ok: false, data: {} };
          });
        })
        .then(function (result) {
          if (result.ok && result.data.ok) {
            fireLead();
            return;
          }
          storageSet(dedupeKey, '');
        })
        .catch(function () {
          storageSet(dedupeKey, '');
        });
    } catch (err) {
      storageSet(dedupeKey, '');
    }
  };

  // Confirmed Calendly booking only. Opening the scheduler is consultation_click.
  function isCalendlyOrigin(origin) {
    try {
      var host = new URL(String(origin || '')).hostname;
      return host === 'calendly.com' || host.slice(-13) === '.calendly.com';
    } catch (e) {
      return false;
    }
  }

  var bookedOnce = false;
  window.addEventListener(
    'message',
    function (event) {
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
    },
    false
  );
})();

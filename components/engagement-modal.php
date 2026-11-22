<div
  id="verma-engagement-modal"
  class="verma-engagement-modal"
  role="dialog"
  aria-modal="true"
  aria-labelledby="verma-engagement-title"
  aria-hidden="true"
  hidden>
  <div class="verma-engagement-modal__backdrop" data-engagement-dismiss></div>
  <div class="verma-engagement-modal__panel">
    <div class="verma-engagement-modal__handle" aria-hidden="true"></div>
    <button type="button" class="verma-engagement-modal__close" data-engagement-dismiss aria-label="Close">
      <span aria-hidden="true">&times;</span>
    </button>
    <div class="verma-engagement-modal__icon" aria-hidden="true">
      <i class="fas fa-handshake"></i>
    </div>
    <h2 id="verma-engagement-title" class="verma-engagement-modal__title">Need help with taxes or accounting?</h2>
    <p class="verma-engagement-modal__text">
      Call us, book a free 30-minute consultation, or send a message. Discuss bookkeeping, tax, payroll, or switching accountants — Mon–Sun 9:00 AM–6:00 PM.
    </p>
    <div class="verma-engagement-modal__actions">
      <a href="<?= e(company_phone_href()) ?>" class="cta-button primary verma-engagement-modal__btn">
        <i class="fas fa-phone" aria-hidden="true"></i>
        Call now
      </a>
      <button
        type="button"
        class="cta-button secondary verma-engagement-modal__btn"
        id="verma-engagement-book"
        data-calendly-url="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1">
        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
        Book appointment
      </button>
      <a href="/contact" class="cta-button orange verma-engagement-modal__btn">
        <i class="fas fa-envelope" aria-hidden="true"></i>
        Contact us
      </a>
    </div>
    <button type="button" class="verma-engagement-modal__later" data-engagement-dismiss>
      Not now
    </button>
  </div>
</div>

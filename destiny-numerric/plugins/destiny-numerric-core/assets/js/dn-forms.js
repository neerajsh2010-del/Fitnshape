/*! Destiny Numerric – forms & booking (REST + Razorpay Checkout). */
(function () {
  'use strict';
  var C = window.DN_FORMS || {};
  function api(path, method, body) {
    return fetch(C.rest + path, { method: method, headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: body ? JSON.stringify(body) : undefined })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(j && j.message ? j.message : 'Something went wrong.'); } return j; }); });
  }
  function formData(form) {
    var o = {}; new FormData(form).forEach(function (v, k) { o[k] = v; }); return o;
  }
  function say(el, text, ok) { if (!el) { return; } el.hidden = false; el.textContent = text; el.classList.toggle('ok', !!ok); el.setAttribute('tabindex', '-1'); }

  /* ----- generic lead / newsletter forms ----- */
  [].forEach.call(document.querySelectorAll('form[data-dn-form]'), function (form) {
    var msg = form.querySelector('.dn-form-msg');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!form.checkValidity()) { form.reportValidity(); return; }
      var btn = form.querySelector('button[type=submit]'); btn.disabled = true;
      var d = formData(form); d.kind = form.getAttribute('data-dn-form'); d.consent = !!form.querySelector('[name=consent]:checked') || d.kind === 'newsletter';
      api('lead', 'POST', d).then(function (j) { say(msg, j.message, true); form.reset(); if (window.gtag) { window.gtag('event', 'generate_lead', { form: d.kind }); } })
        .catch(function (er) { say(msg, er.message, false); }).then(function () { btn.disabled = false; });
    });
  });

  /* ----- booking ----- */
  var form = document.querySelector('form[data-dn-booking]');
  if (!form) { return; }
  var B = C.booking || {}, dateEl = form.querySelector('[name=date]'), slotsEl = form.querySelector('[data-slots]'), timeEl = form.querySelector('[name=time]'), msg = form.querySelector('[data-msg]');
  var pad = function (n) { return (n < 10 ? '0' : '') + n; }, d0 = new Date();
  var iso = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  dateEl.min = iso(d0); var mx = new Date(); mx.setDate(mx.getDate() + (B.maxDays || 60)); dateEl.max = iso(mx);

  dateEl.addEventListener('change', function () {
    timeEl.value = ''; slotsEl.textContent = 'Loading…';
    api('slots?date=' + encodeURIComponent(dateEl.value), 'GET').then(function (j) {
      slotsEl.textContent = '';
      if (!j.slots.length) { slotsEl.textContent = 'No slots available on this date. Please try another day.'; return; }
      j.slots.forEach(function (s) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'dn-slot'; b.textContent = s; b.setAttribute('aria-pressed', 'false');
        b.addEventListener('click', function () { [].forEach.call(slotsEl.children, function (x) { x.setAttribute('aria-pressed', 'false'); }); b.setAttribute('aria-pressed', 'true'); timeEl.value = s; });
        slotsEl.appendChild(b);
      });
    }).catch(function (er) { slotsEl.textContent = er.message; });
  });

  function loadRazorpay() {
    return new Promise(function (res, rej) {
      if (window.Razorpay) { return res(); }
      var s = document.createElement('script'); s.src = 'https://checkout.razorpay.com/v1/checkout.js'; s.onload = res; s.onerror = function () { rej(new Error('Could not load the payment window. Check your connection.')); }; document.head.appendChild(s);
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!form.checkValidity()) { form.reportValidity(); return; }
    if (!timeEl.value) { say(msg, 'Please choose a date and a time slot.', false); return; }
    var btn = form.querySelector('button[type=submit]'); btn.disabled = true; say(msg, 'Reserving your slot…', false);
    var d = formData(form); d.consent = true;
    api('booking', 'POST', d).then(function (j) {
      if (j.mode === 'offline') { say(msg, j.message, true); form.reset(); slotsEl.textContent = ''; return; }
      return loadRazorpay().then(function () {
        return new Promise(function (resolve) {
          var rz = new window.Razorpay({
            key: j.key_id, amount: j.amount, currency: j.currency, order_id: j.order_id, name: j.name, description: j.description, prefill: j.prefill, theme: { color: '#0b7a55' },
            handler: function (r) {
              say(msg, 'Verifying payment…', false);
              api('booking/verify', 'POST', { booking_id: j.booking_id, token: j.token, razorpay_order_id: r.razorpay_order_id, razorpay_payment_id: r.razorpay_payment_id, razorpay_signature: r.razorpay_signature })
                .then(function (v) { say(msg, v.message, true); form.reset(); slotsEl.textContent = ''; if (window.gtag) { window.gtag('event', 'purchase', { transaction_id: r.razorpay_payment_id, value: j.amount / 100, currency: 'INR' }); } })
                .catch(function (er) { say(msg, er.message, false); }).then(resolve);
            },
            modal: { ondismiss: function () { say(msg, 'Payment not completed. Your slot is held for a few minutes – press Book again to retry, or WhatsApp us.', false); resolve(); } }
          });
          rz.on('payment.failed', function (r) { say(msg, 'Payment failed: ' + ((r.error && r.error.description) || 'please try again.'), false); });
          rz.open();
        });
      });
    }).catch(function (er) { say(msg, er.message, false); }).then(function () { btn.disabled = false; });
  });
})();

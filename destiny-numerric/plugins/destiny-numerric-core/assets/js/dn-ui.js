/*! Destiny Numerric – calculator UI. All calculation runs in the browser; nothing is sent to the server. */
(function () {
  'use strict';
  var E = window.DNEngine, CFG = window.DN_CONFIG || {}, I = CFG.interp || {};
  if (!E) { return; }

  /* ---------- tiny safe DOM helper (textContent only – no innerHTML) ---------- */
  function h(tag, attrs, kids) {
    var el = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'class') { el.className = attrs[k]; }
      else if (k === 'text') { el.textContent = attrs[k]; }
      else if (k.indexOf('on') === 0) { el.addEventListener(k.slice(2), attrs[k]); }
      else if (attrs[k] !== false && attrs[k] != null) { el.setAttribute(k, attrs[k]); }
    });
    [].concat(kids || []).forEach(function (c) { if (c != null && c !== false) { el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); } });
    return el;
  }
  var uid = 0;
  function field(label, input, hint) {
    var id = 'dn-f-' + (++uid); input.id = id;
    return h('div', { class: 'dn-field' }, [h('label', { for: id, text: label }), input, hint ? h('small', { class: 'dn-hint', text: hint }) : null]);
  }
  function list(items) { return h('ul', { class: 'dn-list' }, items.map(function (t) { return h('li', { text: t }); })); }
  function section(title, body) { return h('section', { class: 'dn-block' }, [h('h4', { text: title }), body]); }
  function para(t) { return h('p', { text: t }); }
  function kv(rows) {
    return h('dl', { class: 'dn-kv' }, rows.reduce(function (a, r) { return a.concat([h('dt', { text: r[0] }), h('dd', { text: String(r[1]) })]); }, []));
  }
  function badge(big, small) { return h('div', { class: 'dn-badge' }, [h('span', { class: 'dn-badge-n', text: String(big) }), h('span', { class: 'dn-badge-l', text: small })]); }
  function err(msg) { return h('div', { class: 'dn-error', role: 'alert', text: msg }); }

  var DISCLAIMER = I.disclaimer || 'Numerology is a traditional belief system and not a scientifically proven method of prediction.';

  /* ---------- shared result frame: print / PDF / share / book ---------- */
  function frame(title, summaryText, bookService, body, root) {
    var wrap = h('article', { class: 'dn-result', tabindex: '-1' });
    wrap.appendChild(h('header', { class: 'dn-result-head' }, [
      h('h3', { text: title }), h('p', { class: 'dn-brand-line', text: (CFG.siteName || 'Destiny Numerric') + ' · Chaldean Numerology' })
    ]));
    body.forEach(function (b) { wrap.appendChild(b); });
    wrap.appendChild(h('p', { class: 'dn-disclaimer', text: DISCLAIMER }));
    var share = h('button', { type: 'button', class: 'dn-btn dn-btn-ghost', text: 'Share Result', onclick: function () {
      var text = summaryText + ' — calculated at ' + (CFG.siteUrl || location.origin);
      if (navigator.share) { navigator.share({ title: title, text: text, url: CFG.siteUrl || location.href }).catch(function () {}); }
      else if (navigator.clipboard) { navigator.clipboard.writeText(text).then(function () { share.textContent = 'Copied ✓'; setTimeout(function () { share.textContent = 'Share Result'; }, 2000); }); }
      else { window.prompt('Copy this result:', text); }
    } });
    function printNow() { document.body.classList.add('dn-printing'); wrap.classList.add('dn-print-target'); window.print(); }
    window.addEventListener('afterprint', function () { document.body.classList.remove('dn-printing'); wrap.classList.remove('dn-print-target'); });
    var book = h('a', { class: 'dn-btn dn-btn-gold', href: (CFG.bookingUrl || '/book-a-consultation/') + (CFG.bookingUrl && CFG.bookingUrl.indexOf('?') > -1 ? '&' : '?') + 'service=' + encodeURIComponent(bookService), text: 'Book Personal Consultation' });
    var paid = CFG.paidReportUrl ? h('a', { class: 'dn-btn dn-btn-outline', href: CFG.paidReportUrl + (CFG.paidReportUrl.indexOf('?') > -1 ? '&' : '?') + 'service=' + encodeURIComponent(bookService), text: 'Get Detailed Paid Report' }) : null;
    wrap.appendChild(h('div', { class: 'dn-actions dn-noprint' }, [
      h('button', { type: 'button', class: 'dn-btn dn-btn-green', text: 'Print Result', onclick: printNow }),
      h('button', { type: 'button', class: 'dn-btn dn-btn-ghost', text: 'Download PDF Report', title: 'Opens your browser print dialog – choose "Save as PDF"', onclick: printNow }),
      share, book, paid
    ]));
    wrap.appendChild(h('p', { class: 'dn-privacy dn-noprint', text: 'Privacy: this calculation ran in your browser. Your date of birth and name were not sent to our server. Shared text contains the result only.' }));
    root.innerHTML = ''; root.appendChild(wrap); wrap.focus({ preventScroll: false });
    if (wrap.scrollIntoView) { wrap.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  }

  function numProfile(n) {
    var p = (I.numbers || {})[n]; if (!p) { return []; }
    return [
      section('Personality & characteristics', para(p.traits)),
      section('Strengths', list(p.strengths || [])),
      section('Challenges', list(p.challenges || [])),
      section('Life direction & tendencies', para(p.direction || '')),
      section('Supportive numbers (traditional chart)', para((p.supportive || []).join(', ') + '. Lists of "lucky" numbers vary between schools; treat them as traditional suggestions only.'))
    ];
  }
  function stepsBlock(title, lines) { return section(title, list(lines)); }

  function dobField() { return h('input', { type: 'text', inputmode: 'numeric', placeholder: 'DD/MM/YYYY', autocomplete: 'off', maxlength: '10', required: 'required' }); }
  function dobMask(inp) {
    inp.addEventListener('input', function () {
      var d = inp.value.replace(/\D/g, '').slice(0, 8), o = d.slice(0, 2);
      if (d.length > 2) { o += '/' + d.slice(2, 4); } if (d.length > 4) { o += '/' + d.slice(4); }
      inp.value = o;
    });
  }

  /* ---------- Modules ---------- */
  var modules = {};

  modules.driver = function (root) {
    var dob = dobField(); dobMask(dob);
    var out = h('div', { class: 'dn-out', 'aria-live': 'polite' });
    var form = h('form', { class: 'dn-form', novalidate: 'novalidate' }, [
      field('Date of birth', dob, 'Only the day of birth is used.'), h('button', { class: 'dn-btn dn-btn-gold', type: 'submit', text: 'Calculate Driver Number' })
    ]);
    form.addEventListener('submit', function (e) {
      e.preventDefault(); var r = E.driverNumber(dob.value);
      if (!r.ok) { out.innerHTML = ''; out.appendChild(err(r.error)); return; }
      var calc = r.compound ? 'Day ' + r.day + ' → ' + r.steps.join(' → ') : 'Day ' + r.day + ' is already a single digit.';
      frame('Driver Number ' + r.root, 'My Driver Number is ' + r.root + ' (' + r.planet + ').', 'Personal Numerology Consultation', [
        section('Your input', kv([['Date of birth', r.dob], ['Day used', r.day]])),
        h('div', { class: 'dn-hero-result' }, [badge(r.root, 'Driver Number'), kv([['Compound', r.compound || '—'], ['Ruling planet', r.planet + ' (Indian/Chaldean convention)']])]),
        stepsBlock('Step-by-step calculation', [calc, 'Driver Number = ' + r.root])
      ].concat(numProfile(r.root)).concat([
        section('About this number', para('The Driver Number (Moolank) comes from the day of birth only. It describes how a person tends to think and behave day to day. Master numbers such as 11 and 22 are reduced to a single digit (2 and 4) in this method.'))
      ]), out);
    });
    root.appendChild(form); root.appendChild(out);
  };

  modules.conductor = function (root) {
    var dob = dobField(); dobMask(dob);
    var out = h('div', { class: 'dn-out', 'aria-live': 'polite' });
    var form = h('form', { class: 'dn-form', novalidate: 'novalidate' }, [
      field('Complete date of birth', dob), h('button', { class: 'dn-btn dn-btn-gold', type: 'submit', text: 'Calculate Conductor Number' })
    ]);
    form.addEventListener('submit', function (e) {
      e.preventDefault(); var r = E.conductorNumber(dob.value);
      if (!r.ok) { out.innerHTML = ''; out.appendChild(err(r.error)); return; }
      var lines = [r.sumExpression].concat(r.steps.length ? r.steps : ['Total is already a single digit.']).concat(['Conductor Number = ' + r.root]);
      frame('Conductor Number ' + (r.compound ? r.compound + '/' : '') + r.root, 'My Conductor Number is ' + (r.compound ? r.compound + '/' : '') + r.root + ' (' + r.planet + ').', 'Personal Numerology Consultation', [
        section('Your input', kv([['Date of birth', r.dob]])),
        h('div', { class: 'dn-hero-result' }, [badge(r.root, 'Conductor Number'), kv([['Compound total', r.compound || '—'], ['Ruling planet', r.planet + ' (Indian/Chaldean convention)']])]),
        stepsBlock('Step-by-step calculation', lines)
      ].concat(numProfile(r.root)).concat([
        section('About this number', para('The Conductor Number (Bhagyank) adds every digit of the complete date of birth. It is traditionally read as the broader direction of life. The compound total (' + (r.compound || r.total) + ') is shown as well as the reduced root, because many practitioners read both.'))
      ]), out);
    });
    root.appendChild(form); root.appendChild(out);
  };

  modules.kua = function (root) {
    var dob = dobField(); dobMask(dob);
    var gender = h('select', { required: 'required' }, [h('option', { value: '', text: 'Select…' }), h('option', { value: 'male', text: 'Male' }), h('option', { value: 'female', text: 'Female' })]);
    var bound = h('select', {}, [h('option', { value: 'lichun', text: 'Chinese solar year – Li Chun (traditional)' }), h('option', { value: 'jan1', text: '1 January (simplified)' })]);
    var out = h('div', { class: 'dn-out', 'aria-live': 'polite' });
    var form = h('form', { class: 'dn-form', novalidate: 'novalidate' }, [
      field('Date of birth', dob), field('Gender (required by the traditional formula)', gender),
      field('Year-boundary convention', bound, 'Li Chun (about 3–5 February) starts the Chinese solar year, so January births belong to the previous year. The simplified method starts the year on 1 January. They can give different results for births in January–early February.'),
      h('button', { class: 'dn-btn dn-btn-gold', type: 'submit', text: 'Calculate Kua Number' })
    ]);
    form.addEventListener('submit', function (e) {
      e.preventDefault(); var r = E.kuaNumber(dob.value, { gender: gender.value, boundary: bound.value });
      if (!r.ok) { out.innerHTML = ''; out.appendChild(err(r.error)); return; }
      function dirs(o) { return h('ul', { class: 'dn-list dn-dirs' }, Object.keys(o).map(function (k) { return h('li', {}, [h('strong', { text: o[k] + ' · ' }), document.createTextNode(k)]); })); }
      frame('Kua Number ' + r.kua, 'My Kua Number is ' + r.kua + ' (' + r.group + ' Group).', 'Personal Numerology Consultation', [
        section('Your input', kv([['Date of birth', r.dob], ['Gender', r.gender === 'male' ? 'Male' : 'Female'], ['Year convention', r.boundary === 'lichun' ? 'Li Chun (solar year)' : '1 January'], ['Year used', r.effectiveYear]])),
        h('div', { class: 'dn-hero-result' }, [badge(r.kua, 'Kua Number'), kv([['Group', r.group + ' Group'], ['Method', 'Feng Shui (not Chaldean)']])]),
        stepsBlock('Step-by-step calculation', [
          'Year used: ' + r.effectiveYear + ' (' + r.centuryRule + ' rule)',
          'Last two digits ' + (r.yearDigits < 10 ? '0' : '') + r.yearDigits + ' → ' + r.yearDigitSum + ' → ' + r.yearRoot,
          (r.gender === 'male' ? 'Male: ' : 'Female: ') + r.formula,
          r.converted ? 'Kua 5 converted → Kua ' + r.kua + ' (' + (r.gender === 'male' ? 'male' : 'female') + ' convention)' : 'Kua Number = ' + r.kua
        ]),
        r.notes.length ? section('Notes', list(r.notes)) : null,
        section('Favourable directions', dirs(r.favourable)), section('Less favourable directions', dirs(r.unfavourable)),
        section('Brief interpretation', para((I.kua || {})[r.kua] || '')),
        section('About Kua', para('Kua is a Feng Shui (Eight Mansions) system from Chinese tradition. It is separate from Chaldean numerology and is never combined with Driver, Conductor or Name numbers on this site.'))
      ].filter(Boolean), out);
    });
    root.appendChild(form); root.appendChild(out);
  };

  function relation(a, b) {
    if (a === b) { return 'same number'; }
    var R = I.relations || {}, has = function (arr) { return (arr || []).some(function (p) { return (p[0] === a && p[1] === b) || (p[0] === b && p[1] === a); }); };
    return has(R.friendly) ? 'friendly' : has(R.challenging) ? 'challenging' : 'neutral';
  }

  modules.name = function (root) {
    var rows = h('div', { class: 'dn-names' });
    var type = h('select', {}, [h('option', { value: 'personal', text: 'Personal Name' }), h('option', { value: 'business', text: 'Business Name' })]);
    var dob = dobField(); dobMask(dob);
    var out = h('div', { class: 'dn-out', 'aria-live': 'polite' });
    function addRow(label, ph, removable) {
      var inp = h('input', { type: 'text', placeholder: ph, autocomplete: 'off', maxlength: '120' });
      var f = field(label, inp);
      if (removable) { f.appendChild(h('button', { type: 'button', class: 'dn-link', text: 'Remove', onclick: function () { f.remove(); } })); }
      rows.appendChild(f); return inp;
    }
    var main = addRow('Full name', 'e.g. Neeraj Kr Sharrma', false);
    addRow('Alternative spelling (optional)', 'e.g. a different spelling to compare', false);
    var form = h('form', { class: 'dn-form', novalidate: 'novalidate' }, [
      field('Name type', type), rows,
      h('button', { type: 'button', class: 'dn-btn dn-btn-outline', text: '+ Add another spelling to compare', onclick: function () { if (rows.children.length < 6) { addRow('Spelling ' + (rows.children.length + 1), 'Another spelling', true); } } }),
      field('Date of birth (optional – for Driver/Conductor compatibility)', dob),
      h('button', { class: 'dn-btn dn-btn-gold', type: 'submit', text: 'Analyse Chaldean Name Number' })
    ]);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var inputs = [].slice.call(rows.querySelectorAll('input')).map(function (i) { return i.value; });
      var results = E.compareNames(inputs);
      if (!inputs[0].trim()) { out.innerHTML = ''; out.appendChild(err('Please enter the full name.')); return; }
      for (var i = 0; i < results.length; i++) { if (!results[i].ok) { out.innerHTML = ''; out.appendChild(err(results[i].error)); return; } }
      var dr = null, cr = null;
      if (dob.value.trim()) {
        dr = E.driverNumber(dob.value); cr = E.conductorNumber(dob.value);
        if (!dr.ok) { out.innerHTML = ''; out.appendChild(err('Date of birth: ' + dr.error)); return; }
      }
      var first = results[0], isBiz = type.value === 'business';
      var blocks = [section('Your input', kv([['Name type', isBiz ? 'Business Name' : 'Personal Name']].concat(results.map(function (r, i) { return [i === 0 ? 'Name' : 'Spelling ' + (i + 1), r.name]; }))))];
      results.forEach(function (r, idx) {
        var chips = h('div', { class: 'dn-letters', role: 'list' }, r.letters.map(function (l) {
          return h('span', { class: 'dn-letter', role: 'listitem', 'aria-label': l.letter + ' equals ' + l.value }, [h('b', { text: l.letter }), h('i', { text: String(l.value) })]);
        }));
        var comp = (I.compound || {})[r.compound], rootP = (I.numbers || {})[r.root] || {};
        var b = [
          h('div', { class: 'dn-hero-result' }, [badge(r.compound + '/' + r.root, 'Compound / Root'), kv([['Compound number', r.compound], ['Root number', r.root], ['Planet (root)', r.planet]])]),
          section('Letter-by-letter values', chips),
          section('Calculation', list([r.sumExpression].concat(r.steps).concat(['Root number = ' + r.root]).concat(r.words.length > 1 ? ['By word: ' + r.words.map(function (w) { return w.word + ' = ' + w.total; }).join(', ')] : []))),
          r.ignored.length ? para('Ignored characters (not letters A–Z): ' + r.ignored.join(' ')) : null,
          section('Compound number ' + r.compound + ' – traditional meaning', para(comp || 'No traditional description is stored for compound ' + r.compound + '. You can add one in the admin Interpretations screen.')),
          section('Root number ' + r.root + ' – general interpretation', para(rootP.traits || '')),
          section('Strengths', list(rootP.strengths || [])), section('Challenges', list(rootP.challenges || []))
        ];
        if (dr && dr.ok) {
          b.push(section('Compatibility observations', list([
            'Driver ' + dr.root + ' (' + dr.planet + '): ' + (r.root === dr.root ? 'same as the name root number' : 'name root ' + r.root + ' is ' + relation(r.root, dr.root) + ' with it') + ' in the traditional planetary chart.',
            'Conductor ' + cr.root + ' (' + cr.planet + '): ' + (r.root === cr.root ? 'same as the name root number' : 'name root ' + r.root + ' is ' + relation(r.root, cr.root) + ' with it') + ' in the traditional planetary chart.',
            'These are observations from a general chart; practitioners differ, and a name is only one of many factors.'
          ])));
        }
        blocks.push(results.length > 1 ? section('Spelling ' + (idx + 1) + ': ' + r.name, h('div', {}, b.filter(Boolean))) : h('div', {}, b.filter(Boolean)));
      });
      if (results.length > 1) {
        var table = h('table', { class: 'dn-table' }, [
          h('thead', {}, [h('tr', {}, ['Spelling', 'Compound', 'Root', 'Planet'].map(function (t) { return h('th', { text: t }); }))]),
          h('tbody', {}, results.map(function (r) { return h('tr', {}, [r.name, r.compound, r.root, r.planet].map(function (t) { return h('td', { text: String(t) }); })); }))
        ]);
        blocks.splice(1, 0, section('Comparison of spellings', h('div', { class: 'dn-table-wrap' }, [table, para('This tool only shows the totals for each spelling. It does not recommend or change spellings. For a considered opinion, book a Name Correction & Analysis consultation.')])));
      }
      blocks.push(section('Method', para('Chaldean chart: 1=A,I,J,Q,Y · 2=B,K,R · 3=C,G,L,S · 4=D,M,T · 5=E,H,N,X · 6=U,V,W · 7=O,Z · 8=F,P. No letter carries 9. Total of all letters = compound number; digits of the compound are added to give the root. This is a traditional interpretation, not a scientifically proven prediction, and no name guarantees success, wealth, health or marriage.')));
      frame('Chaldean Name Number ' + first.compound + '/' + first.root, 'My name\'s Chaldean number is ' + first.compound + '/' + first.root + '.', isBiz ? 'Business Name Numerology' : 'Name Correction & Analysis', blocks, out);
    });
    root.appendChild(form); root.appendChild(out);
  };

  modules.loshu = function (root) {
    var dob = dobField(); dobMask(dob);
    var inc = h('input', { type: 'checkbox' });
    var out = h('div', { class: 'dn-out', 'aria-live': 'polite' });
    var form = h('form', { class: 'dn-form', novalidate: 'novalidate' }, [
      field('Full date of birth', dob),
      h('label', { class: 'dn-check' }, [inc, ' Also place Driver & Conductor numbers in the grid (a common Indian-school variant)']),
      h('button', { class: 'dn-btn dn-btn-gold', type: 'submit', text: 'Generate Lo Shu Grid' })
    ]);
    form.addEventListener('submit', function (e) {
      e.preventDefault(); var r = E.loShuGrid(dob.value, { includeDriverConductor: inc.checked });
      if (!r.ok) { out.innerHTML = ''; out.appendChild(err(r.error)); return; }
      var grid = h('div', { class: 'dn-grid', role: 'table', 'aria-label': 'Lo Shu grid' }, [].concat.apply([], r.grid).map(function (n) {
        var c = r.frequency[n];
        return h('div', { class: 'dn-cell' + (c ? ' is-present' : ' is-missing'), role: 'cell', 'aria-label': 'Number ' + n + (c ? ', appears ' + c + ' times' : ', missing') }, [
          h('span', { class: 'dn-cell-n', text: String(n) }), h('span', { class: 'dn-cell-c', text: c ? String(n).repeat(c) : '–' })]);
      }));
      var freqRows = []; for (var n = 1; n <= 9; n++) { freqRows.push(h('tr', {}, [h('td', { text: String(n) }), h('td', { text: String(r.frequency[n]) })])); }
      frame('Lo Shu Grid', 'Missing numbers in my Lo Shu grid: ' + (r.missing.join(', ') || 'none') + '.', 'Detailed Lo Shu Grid Analysis', [
        section('Your input', kv([['Date of birth', r.dob], ['Digits used', r.digits.join(' ')]].concat(r.extras.length ? [['Added', r.extras.map(function (x) { return x.label + ' ' + x.value; }).join(', ')]] : []))),
        section('Your Lo Shu grid', grid),
        section('Present numbers', para(r.present.join(', ') || 'None')),
        section('Missing numbers', para(r.missing.length ? r.missing.join(', ') : 'None – all nine numbers are present.')),
        section('Repeated numbers', para(r.repeated.length ? r.repeated.map(function (x) { return x.number + ' (×' + x.count + ')'; }).join(', ') : 'No number repeats.')),
        section('Number frequency', h('div', { class: 'dn-table-wrap' }, [h('table', { class: 'dn-table' }, [h('thead', {}, [h('tr', {}, [h('th', { text: 'Number' }), h('th', { text: 'Times' })])]), h('tbody', {}, freqRows)])])),
        section('Planes & arrows', list([
          'Complete lines (all three numbers present): ' + (r.completeLines.join('; ') || 'none'),
          'Empty lines (all three numbers missing): ' + (r.emptyLines.join('; ') || 'none'),
          'Planes: Mental 4-9-2, Emotional 3-5-7, Practical 8-1-6 (rows); Thought 4-3-8, Will 9-5-1, Action 2-7-6 (columns); Golden Yog 4-5-6 and Silver Yog 2-5-8 (diagonals).'
        ])),
        section('How this was calculated', list([
          'Digits of DD/MM/YYYY are placed on the traditional grid (4-9-2 / 3-5-7 / 8-1-6).',
          'Zeros are excluded (' + r.zerosExcluded + ' zero' + (r.zerosExcluded === 1 ? '' : 's') + ' ignored). Every other digit is counted, so repeated digits are shown as repeated in the cell and in the frequency table.',
          r.includeDriverConductor ? 'Driver and Conductor numbers were added as extra digits (variant switched on).' : 'Driver and Conductor numbers were not added (standard birth-date-only grid).'
        ]))
      ], out);
    });
    root.appendChild(form); root.appendChild(out);
  };

  /* ---------- tabs wrapper ---------- */
  var TITLES = { driver: 'Driver Number', conductor: 'Conductor Number', kua: 'Kua Number', name: 'Chaldean Name Number', loshu: 'Lo Shu Grid' };
  function mount(el) {
    var mod = el.getAttribute('data-module') || 'all';
    el.classList.add('dn-calc'); el.innerHTML = '';
    if (mod !== 'all') { if (modules[mod]) { modules[mod](el); } return; }
    var keys = Object.keys(TITLES), tabs = h('div', { class: 'dn-tabs', role: 'tablist' }), panels = h('div', { class: 'dn-panels' });
    var start = (location.hash || '').replace('#', ''); if (keys.indexOf(start) < 0) { start = 'driver'; }
    keys.forEach(function (k) {
      var panel = h('div', { class: 'dn-panel', role: 'tabpanel', id: 'dn-panel-' + k, hidden: 'hidden' }); modules[k](panel); panels.appendChild(panel);
      var tab = h('button', { type: 'button', role: 'tab', class: 'dn-tab', 'aria-controls': 'dn-panel-' + k, text: TITLES[k], onclick: function () { select(k); } });
      tab.dataset.key = k; tabs.appendChild(tab);
    });
    function select(k) {
      [].forEach.call(tabs.children, function (t) { var on = t.dataset.key === k; t.setAttribute('aria-selected', on); t.classList.toggle('is-active', on); });
      [].forEach.call(panels.children, function (p) { p.hidden = p.id !== 'dn-panel-' + k; });
    }
    el.appendChild(tabs); el.appendChild(panels); select(start);
  }
  function init() { [].forEach.call(document.querySelectorAll('[data-dn-calculator]'), mount); }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();

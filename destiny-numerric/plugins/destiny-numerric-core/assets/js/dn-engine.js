/*!
 * Destiny Numerric – calculation engine (pure functions, no DOM, no network).
 * Systems are kept strictly separate:
 *   - Chaldean birth numbers  : driverNumber(), conductorNumber()
 *   - Chaldean name numbers   : nameNumber(), compareNames()
 *   - Feng Shui Kua           : kuaNumber()      (NOT a Chaldean calculation)
 *   - Lo Shu grid             : loShuGrid()
 * Methodology is documented in docs/METHODOLOGY.md and on the website.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) { module.exports = factory(); }
  else { root.DNEngine = factory(); }
}(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  /** Traditional Chaldean chart. 9 is intentionally unassigned. */
  var CHALDEAN = {
    A: 1, I: 1, J: 1, Q: 1, Y: 1,
    B: 2, K: 2, R: 2,
    C: 3, G: 3, L: 3, S: 3,
    D: 4, M: 4, T: 4,
    E: 5, H: 5, N: 5, X: 5,
    U: 6, V: 6, W: 6,
    O: 7, Z: 7,
    F: 8, P: 8
  };

  /** Planet per number – Indian/Chaldean-school convention (documented on site). */
  var PLANETS = { 1: 'Sun', 2: 'Moon', 3: 'Jupiter', 4: 'Rahu', 5: 'Mercury', 6: 'Venus', 7: 'Ketu', 8: 'Saturn', 9: 'Mars' };

  function digitSum(n) {
    var s = 0, str = String(Math.abs(n));
    for (var i = 0; i < str.length; i++) { s += str.charCodeAt(i) - 48; }
    return s;
  }

  /** Reduce to a single digit (0-9). Master numbers (11, 22…) are NOT preserved. */
  function reduce(n) {
    while (n > 9) { n = digitSum(n); }
    return n;
  }

  /** Human-readable chain, e.g. 29 -> ["2 + 9 = 11", "1 + 1 = 2"]. */
  function reductionSteps(n) {
    var steps = [];
    while (n > 9) {
      var parts = String(n).split('');
      var next = digitSum(n);
      steps.push(parts.join(' + ') + ' = ' + next);
      n = next;
    }
    return steps;
  }

  function isLeap(y) { return (y % 4 === 0 && y % 100 !== 0) || y % 400 === 0; }
  function daysInMonth(m, y) { return [31, isLeap(y) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1]; }

  /**
   * Strict DD/MM/YYYY (also accepts - . separators). Returns {ok, day, month, year, text} or {ok:false, error}.
   */
  function parseDOB(input) {
    var m = /^\s*(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})\s*$/.exec(String(input == null ? '' : input));
    if (!m) { return { ok: false, error: 'Please enter the date as DD/MM/YYYY.' }; }
    var d = +m[1], mo = +m[2], y = +m[3];
    if (y < 1900 || y > 2100) { return { ok: false, error: 'Year must be between 1900 and 2100.' }; }
    if (mo < 1 || mo > 12) { return { ok: false, error: 'Month must be between 01 and 12.' }; }
    if (d < 1 || d > daysInMonth(mo, y)) { return { ok: false, error: 'That day does not exist in the chosen month and year.' }; }
    var pad = function (x) { return (x < 10 ? '0' : '') + x; };
    return { ok: true, day: d, month: mo, year: y, text: pad(d) + '/' + pad(mo) + '/' + y };
  }

  function withDOB(input, fn) {
    var p = typeof input === 'object' && input !== null && input.ok ? input : parseDOB(input);
    return p.ok ? fn(p) : p;
  }

  /** DRIVER (Moolank): day of birth reduced to one digit. */
  function driverNumber(input) {
    return withDOB(input, function (p) {
      var compound = p.day > 9 ? p.day : null;
      var root = reduce(p.day);
      var steps = reductionSteps(p.day);
      return { ok: true, dob: p.text, day: p.day, compound: compound, root: root, planet: PLANETS[root], steps: steps };
    });
  }

  /** CONDUCTOR (Bhagyank): every digit of DD/MM/YYYY added, then reduced. Compound total retained. */
  function conductorNumber(input) {
    return withDOB(input, function (p) {
      var pad = function (x) { return (x < 10 ? '0' : '') + x; };
      var digits = (pad(p.day) + pad(p.month) + p.year).split('').map(Number);
      var total = digits.reduce(function (a, b) { return a + b; }, 0);
      return {
        ok: true, dob: p.text, digits: digits, total: total,
        compound: total > 9 ? total : null, root: reduce(total), planet: PLANETS[reduce(total)],
        sumExpression: digits.join(' + ') + ' = ' + total, steps: reductionSteps(total)
      };
    });
  }

  /* ---------- Chaldean name numerology ---------- */

  /** Letters only (A–Z, case-insensitive). Spaces, hyphens, apostrophes, digits & accents are ignored and reported. */
  function nameNumber(name) {
    var raw = String(name == null ? '' : name);
    var normalised = raw.normalize ? raw.normalize('NFD').replace(/[̀-ͯ]/g, '') : raw;
    var letters = [], ignored = [];
    for (var i = 0; i < normalised.length; i++) {
      var ch = normalised.charAt(i).toUpperCase();
      if (CHALDEAN[ch] !== undefined) { letters.push({ letter: ch, value: CHALDEAN[ch] }); }
      else if (ch.trim() !== '' ) { ignored.push(ch); }
    }
    if (!letters.length) { return { ok: false, error: 'Please enter a name containing at least one letter (A–Z).' }; }
    var total = letters.reduce(function (a, l) { return a + l.value; }, 0);
    var words = normalised.trim().split(/[\s]+/).map(function (w) {
      var ls = w.toUpperCase().split('').filter(function (c) { return CHALDEAN[c] !== undefined; });
      return { word: w, total: ls.reduce(function (a, c) { return a + CHALDEAN[c]; }, 0), letters: ls.length };
    }).filter(function (w) { return w.letters > 0; });
    return {
      ok: true, name: raw.trim(), letters: letters, words: words, ignored: ignored,
      sumExpression: letters.map(function (l) { return l.value; }).join(' + ') + ' = ' + total,
      compound: total, root: reduce(total), planet: PLANETS[reduce(total)], steps: reductionSteps(total)
    };
  }

  /** Compare two or more spellings. Never re-spells or recommends one. */
  function compareNames(names) {
    return (names || []).filter(function (n) { return String(n).trim() !== ''; }).map(function (n) { return nameNumber(n); });
  }

  /* ---------- Feng Shui Kua ---------- */

  /** Approximate Li Chun (start of spring) day in February for a Gregorian year (solar-term formula, day-level). */
  function liChunDay(year) {
    var y = year % 100, C = year >= 2000 ? 3.87 : 4.6295;
    return Math.floor(y * 0.2422 + C) - Math.floor((y - 1) / 4);
  }

  var KUA_DIRECTIONS = {
    1: { group: 'East', good: { 'Sheng Chi (Wealth)': 'SE', 'Tien Yi (Health)': 'E', 'Yen Nien (Relationships)': 'S', 'Fu Wei (Stability)': 'N' }, bad: { 'Ho Hai (Mishaps)': 'W', 'Wu Kwei (Five Ghosts)': 'NE', 'Liu Sha (Six Killings)': 'NW', 'Chueh Ming (Total Loss)': 'SW' } },
    2: { group: 'West', good: { 'Sheng Chi (Wealth)': 'NE', 'Tien Yi (Health)': 'W', 'Yen Nien (Relationships)': 'NW', 'Fu Wei (Stability)': 'SW' }, bad: { 'Ho Hai (Mishaps)': 'E', 'Wu Kwei (Five Ghosts)': 'SE', 'Liu Sha (Six Killings)': 'S', 'Chueh Ming (Total Loss)': 'N' } },
    3: { group: 'East', good: { 'Sheng Chi (Wealth)': 'S', 'Tien Yi (Health)': 'N', 'Yen Nien (Relationships)': 'SE', 'Fu Wei (Stability)': 'E' }, bad: { 'Ho Hai (Mishaps)': 'SW', 'Wu Kwei (Five Ghosts)': 'NW', 'Liu Sha (Six Killings)': 'NE', 'Chueh Ming (Total Loss)': 'W' } },
    4: { group: 'East', good: { 'Sheng Chi (Wealth)': 'N', 'Tien Yi (Health)': 'S', 'Yen Nien (Relationships)': 'E', 'Fu Wei (Stability)': 'SE' }, bad: { 'Ho Hai (Mishaps)': 'NW', 'Wu Kwei (Five Ghosts)': 'SW', 'Liu Sha (Six Killings)': 'W', 'Chueh Ming (Total Loss)': 'NE' } },
    6: { group: 'West', good: { 'Sheng Chi (Wealth)': 'W', 'Tien Yi (Health)': 'NE', 'Yen Nien (Relationships)': 'SW', 'Fu Wei (Stability)': 'NW' }, bad: { 'Ho Hai (Mishaps)': 'SE', 'Wu Kwei (Five Ghosts)': 'E', 'Liu Sha (Six Killings)': 'N', 'Chueh Ming (Total Loss)': 'S' } },
    7: { group: 'West', good: { 'Sheng Chi (Wealth)': 'NW', 'Tien Yi (Health)': 'SW', 'Yen Nien (Relationships)': 'NE', 'Fu Wei (Stability)': 'W' }, bad: { 'Ho Hai (Mishaps)': 'N', 'Wu Kwei (Five Ghosts)': 'S', 'Liu Sha (Six Killings)': 'SE', 'Chueh Ming (Total Loss)': 'E' } },
    8: { group: 'West', good: { 'Sheng Chi (Wealth)': 'SW', 'Tien Yi (Health)': 'NW', 'Yen Nien (Relationships)': 'W', 'Fu Wei (Stability)': 'NE' }, bad: { 'Ho Hai (Mishaps)': 'S', 'Wu Kwei (Five Ghosts)': 'N', 'Liu Sha (Six Killings)': 'E', 'Chueh Ming (Total Loss)': 'SE' } },
    9: { group: 'East', good: { 'Sheng Chi (Wealth)': 'E', 'Tien Yi (Health)': 'SE', 'Yen Nien (Relationships)': 'N', 'Fu Wei (Stability)': 'S' }, bad: { 'Ho Hai (Mishaps)': 'NE', 'Wu Kwei (Five Ghosts)': 'W', 'Liu Sha (Six Killings)': 'SW', 'Chueh Ming (Total Loss)': 'NW' } }
  };

  /**
   * Kua number (Feng Shui – independent of Chaldean numerology).
   * opts.gender: 'male' | 'female'
   * opts.boundary: 'lichun' (Chinese solar year, default) | 'jan1'
   */
  function kuaNumber(input, opts) {
    opts = opts || {};
    var gender = opts.gender, boundary = opts.boundary || 'lichun';
    if (gender !== 'male' && gender !== 'female') { return { ok: false, error: 'Please select gender – the traditional Kua formula is gender-based.' }; }
    if (boundary !== 'lichun' && boundary !== 'jan1') { return { ok: false, error: 'Unknown year-boundary convention.' }; }
    return withDOB(input, function (p) {
      var effYear = p.year, notes = [], liChunBirthday = false;
      if (boundary === 'lichun') {
        var lc = liChunDay(p.year);
        if (p.month < 2 || (p.month === 2 && p.day < lc)) { effYear = p.year - 1; notes.push('Born before Li Chun (about ' + lc + ' Feb ' + p.year + '), so the Chinese solar year ' + effYear + ' is used.'); }
        if (p.month === 2 && p.day === lc) { liChunBirthday = true; notes.push('Born on the approximate Li Chun date – the exact time of the solar term decides the year; verify with an almanac.'); }
      }
      if (effYear < 1900) { return { ok: false, error: 'Kua calculation supports Chinese solar years from 1900.' }; }
      var yy = effYear % 100, yySum = digitSum(yy), yyRoot = reduce(yySum), after2000 = effYear >= 2000;
      var raw, formula;
      if (gender === 'male') {
        var base = after2000 ? 9 : 10;
        raw = base - yyRoot; formula = base + ' − ' + yyRoot + ' = ' + raw;
      } else {
        var add = after2000 ? 6 : 5;
        raw = yyRoot + add; formula = yyRoot + ' + ' + add + ' = ' + raw;
      }
      var kua = reduce(raw);
      if (raw > 9) { formula += ' → ' + kua; }
      var converted = false, original = kua;
      if (kua === 5) { converted = true; kua = gender === 'male' ? 2 : 8; notes.push('Kua 5 has no direction set; by convention a male uses Kua 2 and a female uses Kua 8.'); }
      var dirs = KUA_DIRECTIONS[kua];
      return {
        ok: true, dob: p.text, gender: gender, boundary: boundary, calendarYear: p.year, effectiveYear: effYear,
        yearDigits: yy, yearDigitSum: yySum, yearRoot: yyRoot, centuryRule: after2000 ? '2000 or later' : 'before 2000',
        formula: formula, rawKua: original, kua: kua, converted: converted, group: dirs.group,
        favourable: dirs.good, unfavourable: dirs.bad, notes: notes, liChunBirthday: liChunBirthday
      };
    });
  }

  /* ---------- Lo Shu grid ---------- */

  var GRID = [[4, 9, 2], [3, 5, 7], [8, 1, 6]];
  var LINES = {
    'Mental Plane (4-9-2)': [4, 9, 2], 'Emotional Plane (3-5-7)': [3, 5, 7], 'Practical Plane (8-1-6)': [8, 1, 6],
    'Thought Plane (4-3-8)': [4, 3, 8], 'Will Plane (9-5-1)': [9, 5, 1], 'Action Plane (2-7-6)': [2, 7, 6],
    'Golden Yog (4-5-6)': [4, 5, 6], 'Silver Yog (2-5-8)': [2, 5, 8]
  };

  /**
   * Lo Shu grid from DD/MM/YYYY digits. Zeros are excluded (no cell for 0).
   * Repeated digits are all counted (frequency). opts.includeDriverConductor adds those two numbers (a common Indian-school variant).
   */
  function loShuGrid(input, opts) {
    opts = opts || {};
    return withDOB(input, function (p) {
      var pad = function (x) { return (x < 10 ? '0' : '') + x; };
      var digits = (pad(p.day) + pad(p.month) + p.year).split('').map(Number);
      var used = digits.slice(), extras = [];
      if (opts.includeDriverConductor) {
        var d = driverNumber(p).root, c = conductorNumber(p).root;
        used.push(d, c); extras = [{ label: 'Driver', value: d }, { label: 'Conductor', value: c }];
      }
      var zeros = used.filter(function (x) { return x === 0; }).length;
      var freq = {}, i;
      for (i = 1; i <= 9; i++) { freq[i] = 0; }
      used.forEach(function (x) { if (x > 0) { freq[x]++; } });
      var present = [], missing = [], repeated = [];
      for (i = 1; i <= 9; i++) {
        if (freq[i] > 0) { present.push(i); } else { missing.push(i); }
        if (freq[i] > 1) { repeated.push({ number: i, count: freq[i] }); }
      }
      var complete = [], partial = [];
      Object.keys(LINES).forEach(function (k) {
        var have = LINES[k].filter(function (n) { return freq[n] > 0; }).length;
        if (have === 3) { complete.push(k); } else if (have === 0) { partial.push({ line: k, state: 'empty' }); }
      });
      var empty = partial.map(function (x) { return x.line; });
      return {
        ok: true, dob: p.text, digits: digits, extras: extras, zerosExcluded: zeros, grid: GRID,
        frequency: freq, present: present, missing: missing, repeated: repeated, completeLines: complete, emptyLines: empty,
        includeDriverConductor: !!opts.includeDriverConductor
      };
    });
  }

  return {
    CHALDEAN: CHALDEAN, PLANETS: PLANETS, KUA_DIRECTIONS: KUA_DIRECTIONS, GRID: GRID, LINES: LINES,
    reduce: reduce, reductionSteps: reductionSteps, digitSum: digitSum, isLeap: isLeap, parseDOB: parseDOB, liChunDay: liChunDay,
    driverNumber: driverNumber, conductorNumber: conductorNumber, nameNumber: nameNumber, compareNames: compareNames,
    kuaNumber: kuaNumber, loShuGrid: loShuGrid
  };
}));

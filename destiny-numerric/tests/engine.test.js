'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const E = require('../plugins/destiny-numerric-core/assets/js/dn-engine.js');

/* ---- DOB parsing & leap years ---- */
test('parseDOB accepts valid and rejects invalid dates', () => {
  assert.equal(E.parseDOB('15/08/1990').ok, true);
  assert.equal(E.parseDOB('5-8-1990').text, '05/08/1990');
  assert.equal(E.parseDOB('29/02/2000').ok, true, '2000 is a leap year');
  assert.equal(E.parseDOB('29/02/2024').ok, true);
  assert.equal(E.parseDOB('29/02/1900').ok, false, '1900 is not a leap year');
  assert.equal(E.parseDOB('29/02/2023').ok, false);
  assert.equal(E.parseDOB('31/04/2001').ok, false);
  assert.equal(E.parseDOB('00/01/2001').ok, false);
  assert.equal(E.parseDOB('01/13/2001').ok, false);
  assert.equal(E.parseDOB('1/1/1800').ok, false);
  assert.equal(E.parseDOB('').ok, false);
  assert.equal(E.parseDOB('abc').ok, false);
});

/* ---- Driver ---- */
test('driver: single-digit birthdays', () => {
  for (let d = 1; d <= 9; d++) {
    const r = E.driverNumber(`0${d}/03/1995`);
    assert.equal(r.root, d); assert.equal(r.compound, null); assert.deepEqual(r.steps, []);
  }
});
test('driver: double-digit birthdays from the brief', () => {
  assert.equal(E.driverNumber('15/08/1990').root, 6);
  assert.equal(E.driverNumber('23/01/1985').root, 5);
  const r = E.driverNumber('29/06/1988');
  assert.equal(r.root, 2); assert.equal(r.compound, 29);
  assert.deepEqual(r.steps, ['2 + 9 = 11', '1 + 1 = 2']);
});
test('driver: all days 1-31 reduce to 1-9, never master numbers', () => {
  for (let d = 1; d <= 31; d++) {
    const r = E.driverNumber(`${d}/01/2001`);
    assert.ok(r.root >= 1 && r.root <= 9);
  }
  assert.equal(E.driverNumber('11/01/2001').root, 2);
  assert.equal(E.driverNumber('22/01/2001').root, 4);
  assert.equal(E.driverNumber('10/01/2001').root, 1);
  assert.equal(E.driverNumber('30/01/2001').root, 3);
});
test('driver: leap day', () => {
  const r = E.driverNumber('29/02/2020');
  assert.equal(r.root, 2); assert.equal(r.compound, 29);
  assert.equal(E.driverNumber('29/02/2023').ok, false);
});
test('driver: planets', () => {
  assert.equal(E.driverNumber('01/01/2000').planet, 'Sun');
  assert.equal(E.driverNumber('08/01/2000').planet, 'Saturn');
  assert.equal(E.driverNumber('04/01/2000').planet, 'Rahu');
});

/* ---- Conductor ---- */
test('conductor: example from the brief keeps compound 33', () => {
  const r = E.conductorNumber('15/08/1990');
  assert.equal(r.total, 33); assert.equal(r.compound, 33); assert.equal(r.root, 6);
  assert.equal(r.sumExpression, '1 + 5 + 0 + 8 + 1 + 9 + 9 + 0 = 33');
  assert.deepEqual(r.steps, ['3 + 3 = 6']);
});
test('conductor: different birth years', () => {
  assert.equal(E.conductorNumber('01/01/2000').total, 4);
  assert.equal(E.conductorNumber('01/01/2000').compound, null);
  assert.equal(E.conductorNumber('01/01/2000').root, 4);
  assert.equal(E.conductorNumber('29/12/1999').total, 2 + 9 + 1 + 2 + 1 + 9 + 9 + 9);
  assert.equal(E.conductorNumber('29/12/1999').root, E.reduce(42));
  assert.equal(E.conductorNumber('31/12/2099').root, E.reduce(3 + 1 + 1 + 2 + 2 + 0 + 9 + 9));
  assert.equal(E.conductorNumber('29/02/1904').root, E.reduce(2 + 9 + 0 + 2 + 1 + 9 + 0 + 4));
});

/* ---- Name number ---- */
test('chaldean chart has no 9 and covers A-Z exactly once', () => {
  assert.equal(Object.keys(E.CHALDEAN).length, 26);
  assert.ok(!Object.values(E.CHALDEAN).includes(9));
});
test('name: worked example NEERAJ', () => {
  // N5 E5 E5 R2 A1 J1 = 19 -> 1
  const r = E.nameNumber('Neeraj');
  assert.equal(r.compound, 19); assert.equal(r.root, 1);
  assert.equal(r.sumExpression, '5 + 5 + 5 + 2 + 1 + 1 = 19');
  assert.deepEqual(r.steps, ['1 + 9 = 10', '1 + 0 = 1']);
});
test('name: spaces, hyphens, apostrophes, case and digits are ignored', () => {
  const a = E.nameNumber('Neeraj Kr Sharrma');
  const b = E.nameNumber('  NEERAJ   KR   SHARRMA ');
  const c = E.nameNumber("neeraj-kr sharr'ma");
  assert.equal(a.compound, b.compound); assert.equal(a.compound, c.compound);
  assert.deepEqual(c.ignored.sort(), ["'", '-']);
  assert.equal(E.nameNumber('A1').compound, 1);
});
test('name: repeated letters are each counted', () => {
  assert.equal(E.nameNumber('AAAA').compound, 4);
  assert.equal(E.nameNumber('Anna').compound, 1 + 5 + 5 + 1);
});
test('name: compound numbers above 9 retained, root reduced', () => {
  const r = E.nameNumber('Neeraj Kr Sharrma');
  // N5 E5 E5 R2 A1 J1 =19 ; K2 R2 =4 ; S3 H5 A1 R2 R2 M4 A1 =18  -> 41 -> 5
  assert.equal(r.compound, 41); assert.equal(r.root, 5);
  assert.deepEqual(r.words.map(w => w.total), [19, 4, 18]);
});
test('name: accents normalised, empty & non-letter rejected', () => {
  assert.equal(E.nameNumber('Renée').compound, E.nameNumber('Renee').compound);
  assert.equal(E.nameNumber('').ok, false);
  assert.equal(E.nameNumber('123 -').ok, false);
  assert.equal(E.nameNumber(null).ok, false);
});
test('name: every letter value matches the brief', () => {
  const expect = { 1: 'AIJQY', 2: 'BKR', 3: 'CGLS', 4: 'DMT', 5: 'EHNX', 6: 'UVW', 7: 'OZ', 8: 'FP' };
  for (const [v, ls] of Object.entries(expect)) for (const l of ls) assert.equal(E.nameNumber(l).compound, +v, l);
});
test('alternative spellings compare without altering input', () => {
  const res = E.compareNames(['Neeraj', 'Neeraaj', '', 'Niraj']);
  assert.equal(res.length, 3);
  assert.deepEqual(res.map(r => r.name), ['Neeraj', 'Neeraaj', 'Niraj']);
  assert.deepEqual(res.map(r => r.compound), [19, 20, 10]);
  assert.deepEqual(res.map(r => r.root), [1, 2, 1]);
});

/* ---- Kua ---- */
const kua = (d, g, b) => E.kuaNumber(d, { gender: g, boundary: b || 'jan1' });
test('kua: requires gender and a valid convention', () => {
  assert.equal(E.kuaNumber('15/08/1990', {}).ok, false);
  assert.equal(E.kuaNumber('15/08/1990', { gender: 'x' }).ok, false);
  assert.equal(E.kuaNumber('15/08/1990', { gender: 'male', boundary: 'zzz' }).ok, false);
});
test('kua: before 2000 male = 10 - reduce(yy)', () => {
  const r = kua('15/08/1990', 'male'); // 9+0=9 -> 10-9=1
  assert.equal(r.kua, 1); assert.equal(r.group, 'East'); assert.equal(r.formula, '10 − 9 = 1');
  assert.equal(kua('15/08/1985', 'male').kua, 10 - E.reduce(8 + 5 + 0)); // 13->4 -> 6
  assert.equal(kua('15/08/1985', 'male').kua, 6);
});
test('kua: before 2000 female = reduce(yy) + 5, reduced', () => {
  assert.equal(kua('15/08/1990', 'female').kua, 8); // 9+5=14->5 -> converted to 8
  assert.equal(kua('15/08/1985', 'female').kua, 9); // 4+5=9
  assert.equal(kua('15/08/1984', 'female').kua, 8);
});
test('kua: 2000 or later uses 9 (male) and +6 (female)', () => {
  const m = kua('10/10/2005', 'male'); // 0+5=5 -> 9-5=4
  assert.equal(m.kua, 4); assert.equal(m.centuryRule, '2000 or later');
  assert.equal(kua('10/10/2005', 'female').kua, E.reduce(5 + 6)); // 11 -> 2
  assert.equal(kua('10/10/2005', 'female').kua, 2);
  assert.equal(kua('01/06/2000', 'male').kua, 9);   // yy 0 -> 9-0
  assert.equal(kua('01/06/2000', 'female').kua, 6); // 0+6
  assert.equal(kua('01/06/1999', 'male').kua, 1); // 99 -> 18 -> 9 ; 10-9
});
test('kua 5 conversion is gender specific', () => {
  const m = kua('01/06/1991', 'male'); // 91 -> 10 -> 1 ; 10-1=9 ... not 5
  assert.equal(m.kua, 9);
  const m5 = kua('01/06/1995', 'male'); // 95 -> 14 -> 5 ; 10-5 = 5 -> male 2
  assert.equal(m5.rawKua, 5); assert.equal(m5.kua, 2); assert.equal(m5.converted, true); assert.equal(m5.group, 'West');
  const f5 = kua('01/06/1990', 'female'); // 9+5=14->5 -> female 8
  assert.equal(f5.rawKua, 5); assert.equal(f5.kua, 8); assert.equal(f5.converted, true);
  const m5b = kua('01/06/2004', 'male'); // 04 -> 4 ; 9-4 = 5 -> 2
  assert.equal(m5b.kua, 2);
  const f5b = kua('01/06/2008', 'female'); // 8+6=14->5 -> 8
  assert.equal(f5b.kua, 8);
});
test('kua: direction tables are complete and consistent', () => {
  for (const k of [1, 2, 3, 4, 6, 7, 8, 9]) {
    const d = E.KUA_DIRECTIONS[k];
    const all = [...Object.values(d.good), ...Object.values(d.bad)].sort();
    assert.deepEqual(all, ['E', 'N', 'NE', 'NW', 'S', 'SE', 'SW', 'W'], 'kua ' + k);
    const east = ['N', 'S', 'E', 'SE'];
    const goodSet = Object.values(d.good);
    assert.ok(d.group === 'East' ? goodSet.every(x => east.includes(x)) : goodSet.every(x => !east.includes(x)), 'kua ' + k + ' group');
  }
  assert.equal(E.KUA_DIRECTIONS[1].good['Sheng Chi (Wealth)'], 'SE');
  assert.equal(E.KUA_DIRECTIONS[8].good['Fu Wei (Stability)'], 'NE');
});
test('kua: Li Chun boundary vs 1 January', () => {
  // 15/01/1990 : Jan 1 convention uses 1990; Li Chun uses 1989
  const j = kua('15/01/1990', 'male', 'jan1'), l = kua('15/01/1990', 'male', 'lichun');
  assert.equal(j.effectiveYear, 1990); assert.equal(l.effectiveYear, 1989);
  assert.equal(j.kua, 1); assert.equal(l.kua, 10 - E.reduce(8 + 9)); // 17->8 -> 2
  assert.equal(l.kua, 2);
  // after Li Chun both agree
  assert.equal(kua('15/03/1990', 'male', 'lichun').effectiveYear, 1990);
  // century crossing: Jan 2000 under Li Chun is 1999 -> "before 2000" rule
  const c = kua('10/01/2000', 'male', 'lichun');
  assert.equal(c.effectiveYear, 1999); assert.equal(c.centuryRule, 'before 2000'); assert.equal(c.kua, 1);
  assert.equal(kua('10/01/2000', 'male', 'jan1').kua, 9);
});
test('li chun day approximation matches published dates', () => {
  const known = { 1990: 4, 2000: 4, 2020: 4, 2021: 3, 2023: 4, 2024: 4, 2025: 3 };
  for (const [y, d] of Object.entries(known)) assert.equal(E.liChunDay(+y), d, y);
  assert.equal(kua('02/02/2021', 'male', 'lichun').effectiveYear, 2020);
  assert.equal(kua('04/02/2021', 'male', 'lichun').effectiveYear, 2021);
  assert.equal(kua('03/02/2021', 'male', 'lichun').liChunBirthday, true);
});
test('kua: male and female results differ for the same birthday', () => {
  assert.notEqual(kua('15/08/1985', 'male').kua, kua('15/08/1985', 'female').kua);
});

/* ---- Lo Shu ---- */
test('loshu: zeros excluded, repeats counted', () => {
  const r = E.loShuGrid('15/08/1990');
  assert.deepEqual(r.digits, [1, 5, 0, 8, 1, 9, 9, 0]);
  assert.equal(r.zerosExcluded, 2);
  assert.deepEqual(r.present, [1, 5, 8, 9]);
  assert.deepEqual(r.missing, [2, 3, 4, 6, 7]);
  assert.deepEqual(r.repeated, [{ number: 1, count: 2 }, { number: 9, count: 2 }]);
  assert.equal(r.frequency[1], 2); assert.equal(r.frequency[0], undefined);
  assert.deepEqual(r.grid, [[4, 9, 2], [3, 5, 7], [8, 1, 6]]);
});
test('loshu: lines and planes', () => {
  const r = E.loShuGrid('15/08/1990'); // present 1 5 8 9
  assert.ok(r.completeLines.includes('Will Plane (9-5-1)'));
  assert.ok(!r.completeLines.includes('Practical Plane (8-1-6)'));
  assert.ok(r.emptyLines.includes('Action Plane (2-7-6)')); // 2, 7 and 6 all absent
});
test('loshu: optional driver & conductor inclusion', () => {
  const a = E.loShuGrid('15/08/1990'), b = E.loShuGrid('15/08/1990', { includeDriverConductor: true });
  assert.equal(b.extras.length, 2);
  assert.equal(b.frequency[6], a.frequency[6] + 2); // driver 6 and conductor 6
  assert.equal(b.missing.includes(6), false);
});
test('loshu: leap date and year 2000s', () => {
  const r = E.loShuGrid('29/02/2000');
  assert.deepEqual(r.digits, [2, 9, 0, 2, 2, 0, 0, 0]);
  assert.equal(r.frequency[2], 3);
  assert.equal(r.zerosExcluded, 4);
  assert.equal(E.loShuGrid('30/02/2000').ok, false);
});

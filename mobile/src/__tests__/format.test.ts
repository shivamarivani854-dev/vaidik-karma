import { addDays, clock, dateKey, istIso, mid, money, phone, slot, when } from '@/lib/format';

test('rupees use Indian grouping and hide empty paise', () => {
  expect(money(12345600)).toBe('₹1,23,456');
  expect(money(120840)).toBe('₹1,208.40');
  expect(money(-9560)).toBe('-₹95.60');
  expect(money(0)).toBe('₹0');
});

test('dates are always Indian dates', () => {
  // 20:00 UTC on 31 December is already 1 January in Lucknow.
  expect(dateKey('2026-12-31T20:00:00Z')).toBe('2027-01-01');
  expect(addDays('2026-12-31', 1)).toBe('2027-01-01');
  expect(istIso('2027-01-01', '17:00')).toBe('2027-01-01T17:00:00+05:30');
});

test('times read naturally in both languages', () => {
  expect(clock(17, 30, 'hi')).toBe('शाम 5:30');
  expect(clock(6, 0, 'hi')).toBe('सुबह 6');
  expect(clock(12, 0, 'en')).toBe('12 pm');
  expect(slot('2027-01-01T04:30:00Z', '2027-01-01T06:30:00Z', 'en')).toBe('10 am–12 pm');
  expect(slot('2027-01-01T00:30:00Z', '2027-01-01T02:30:00Z', 'en')).toBe('6–8 am');
  expect(slot('2027-01-01T00:30:00Z', '2027-01-01T02:30:00Z', 'hi')).toBe('सुबह 6–8');
  expect(when('2031-01-01T11:30:00Z', 'en')).toBe('Wed, 1 Jan, 5 pm');
});

test('phone numbers are easy to read', () => expect(phone('+919839012345')).toBe('98390 12345'));

test('days read naturally inside a sentence', () => {
  expect(mid('Tomorrow, 5 pm')).toBe('tomorrow, 5 pm');
  expect(mid('कल')).toBe('कल');
  expect(mid('Fri, 1 Jan')).toBe('Fri, 1 Jan');
});

/** Everything is shown in Indian time, whatever the phone's own clock zone is. */
const IST = 330 * 60_000;
const at = (iso: string | Date) => new Date(new Date(iso).getTime() + IST);

const MON = { en: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], hi: ['जन', 'फर', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुल', 'अग', 'सित', 'अक्टू', 'नव', 'दिस'] };
const DAY = { en: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], hi: ['रवि', 'सोम', 'मंगल', 'बुध', 'गुरु', 'शुक्र', 'शनि'] };
export type Lang = 'hi' | 'en';

export function money(paise: number): string {
  const s = Math.abs(paise);
  const r = String(Math.floor(s / 100));
  const p = s % 100;
  const g = r.length > 3 ? r.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + r.slice(-3) : r;
  return `${paise < 0 ? '-' : ''}₹${g}${p ? '.' + String(p).padStart(2, '0') : ''}`;
}

export const dateKey = (d: Date | string = new Date()) => at(d).toISOString().slice(0, 10);
export const addDays = (key: string, n: number) => new Date(Date.parse(key + 'T00:00:00Z') + n * 86_400_000).toISOString().slice(0, 10);
export const istIso = (key: string, time: string) => `${key}T${time}:00+05:30`;

export function dayParts(key: string, lang: Lang) {
  const d = new Date(key + 'T00:00:00Z');
  return { day: DAY[lang][d.getUTCDay()], num: d.getUTCDate(), month: MON[lang][d.getUTCMonth()] };
}

export function dayName(key: string, lang: Lang): string {
  const today = dateKey();
  if (key === today) return lang === 'hi' ? 'आज' : 'Today';
  if (key === addDays(today, 1)) return lang === 'hi' ? 'कल' : 'Tomorrow';
  const p = dayParts(key, lang);
  return `${p.day}, ${p.num} ${p.month}`;
}

/** The same words inside a sentence: "arrives tomorrow", not "arrives Tomorrow". */
export const mid = (s: string) => s.replace(/^(Today|Tomorrow)/, (w) => w.toLowerCase());

export function clock(hour: number, min: number, lang: Lang): string {
  const h = hour % 12 || 12;
  const m = min ? ':' + String(min).padStart(2, '0') : '';
  if (lang === 'hi') return `${hour < 4 ? 'रात' : hour < 12 ? 'सुबह' : hour < 16 ? 'दोपहर' : hour < 20 ? 'शाम' : 'रात'} ${h}${m}`;
  return `${h}${m} ${hour < 12 ? 'am' : 'pm'}`;
}

export const time = (iso: string, lang: Lang) => clock(at(iso).getUTCHours(), at(iso).getUTCMinutes(), lang);
export const day = (iso: string, lang: Lang) => dayName(dateKey(iso), lang);
export const when = (iso: string, lang: Lang) => `${day(iso, lang)}, ${time(iso, lang)}`;

/** "6–8 am" or "सुबह 6–8" */
export function slot(from: string, to: string, lang: Lang): string {
  const a = at(from).getUTCHours();
  const b = at(to).getUTCHours();
  if (lang === 'hi') return `${clock(a, 0, 'hi')}–${b % 12 || 12}`;
  return (a < 12) === (b < 12) ? `${a % 12 || 12}–${clock(b, 0, 'en')}` : `${clock(a, 0, 'en')}–${clock(b, 0, 'en')}`;
}

export const phone = (p: string) => p.replace(/^\+91(\d{5})(\d{5})$/, '$1 $2');
export const percent = (bp: number) => `${bp / 100}%`;

import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, View } from 'react-native';
import { DatePick, TimePick } from '@/features/dates';
import { ListEditor, payload, TotalBar, totals } from '@/features/editor';
import { api } from '@/lib/api';
import { dateKey, istIso } from '@/lib/format';
import { useGet, useRun, useT } from '@/lib/hooks';
import type { Kit, Line, OwnList, Puja } from '@/lib/types';
import { Art } from '@/ui/art';
import { Field, LinkText, Load, Screen, Section, T, Tag, Toggle } from '@/ui/kit';

type Template = Kit & { puja: Puja };

/** Step 1: pick a puja. Step 2: adjust the samagri. Step 3 is the share page. */
export default function NewList() {
  const { id, copy } = useLocalSearchParams<{ id?: string; copy?: string }>();
  const { t, n } = useT();
  const q = useGet<Template[]>('/pandit/templates', { priv: true, stale: 60_000 });
  const source = useGet<OwnList>(id || copy ? `/pandit/lists/${id ?? copy}` : null, { priv: true });
  const old = source.data;
  const [lines, setLines] = useState<Line[] | null>(null);
  const [puja, setPuja] = useState<Puja | null>(null);
  const [title, setTitle] = useState('');
  const [note, setNote] = useState('');
  const [day, setDay] = useState<string | null>(null);
  const [time, setTime] = useState<string | null>(null);
  const [keep, setKeep] = useState(false);
  const { busy, run } = useRun();
  const qc = useQueryClient();
  useEffect(() => {
    if (!old || lines) return;
    setLines(old.items); setPuja(old.puja); setTitle(copy && old.puja ? n(old.puja) : old.title); setNote(old.note ?? '');
    // A copy is for someone else, so the old date does not come along.
    if (old.puja_at && !copy) { setDay(dateKey(old.puja_at)); setTime(new Date(new Date(old.puja_at).getTime() + 330 * 60000).toISOString().slice(11, 16)); }
  }, [old, lines, copy, n]);
  const pick = (k: Template) => { setLines(k.items.map((l) => ({ ...l, qty: l.optional ? 0 : l.qty }))); setPuja(k.puja); setTitle(k.mine ? n(k) : n(k.puja)); };
  const save = () => run(async () => {
    const body = { title: title.trim(), note, puja: puja?.slug, puja_at: day ? istIso(day, time ?? '09:00') : null, items: payload(lines!), save_template: keep };
    const l = await api<OwnList>(id ? `/pandit/lists/${id}` : '/pandit/lists', { method: id ? 'PATCH' : 'POST', body });
    await qc.invalidateQueries();
    router.replace(`/pandit/list/${l.id}`);
  });
  if (!lines && (id || copy)) return <Screen title={t('Samagri list', 'सामग्री सूची')}><Load q={source}>{() => null}</Load></Screen>;
  if (!lines) {
    return (
      <Screen title={t('Which puja?', 'कौन सी पूजा?')}>
        <T>{t('Each puja comes with its usual samagri. You can change everything on the next page.', 'हर पूजा की सामान्य सामग्री भरी हुई है। अगले पन्ने पर सब बदल सकते हैं।')}</T>
        <Load q={q}>{(d) => <View className="gap-2">{d.map((k) => (
          <Pressable key={k.id} accessibilityRole="button" onPress={() => pick(k)} className="flex-row items-center gap-4 rounded-lg border border-line bg-paper p-3.5 active:bg-haldi-soft"><Art name={k.puja.art} size={46} /><View className="flex-1"><T v="title" className="text-[20px] leading-[29px]">{k.mine ? n(k) : n(k.puja)}</T><T v="small">{t(`${k.items.length} items`, `${k.items.length} सामग्री`)}</T></View>{k.mine ? <Tag tone="warn" label={t('Mine', 'मेरी')} /> : null}</Pressable>))}</View>}</Load>
        <LinkText label={t('Start with an empty list', 'खाली सूची से शुरू करें')} onPress={() => setLines([])} />
      </Screen>
    );
  }
  const sum = totals(lines);
  return (
    <Screen title={id ? t('Change list', 'सूची बदलें') : t('Samagri list', 'सामग्री सूची')} footer={<TotalBar paise={sum.paise} label={t(`${sum.count} items`, `${sum.count} सामग्री`)} action={id ? t('Save list', 'सूची सहेजें') : t('Get the link', 'लिंक बनाएं')} disabled={!sum.count || !title.trim()} busy={busy} onPress={save} />}>
      <Field label={t('Name on the list', 'सूची का नाम')} value={title} onChangeText={setTitle} maxLength={80} placeholder={t('Satyanarayan Katha, Sharma ji', 'सत्यनारायण कथा, शर्मा जी')} />
      <ListEditor lines={lines} onChange={setLines} title={puja ? n(puja) : t('Samagri', 'सामग्री')} />
      <Section title={t('Puja date (optional)', 'पूजा की तारीख (ज़रूरी नहीं)')}><DatePick value={day} onChange={setDay} />{day ? <TimePick value={time} onChange={setTime} /> : null}</Section>
      <Field label={t('Message to the yajman (optional)', 'यजमान के लिए संदेश (ज़रूरी नहीं)')} value={note} onChangeText={setNote} multiline maxLength={300} placeholder={t('Please keep a clean chowki ready.', 'एक साफ़ चौकी तैयार रखें।')} />
      {!id && puja ? <Toggle on={keep} onPress={() => setKeep(!keep)} label={t('Keep as my own template', 'इसे मेरी सूची के रूप में रखें')} sub={t('Next time it opens with these items', 'अगली बार यही सामग्री भरी मिलेगी')} /> : null}
    </Screen>
  );
}

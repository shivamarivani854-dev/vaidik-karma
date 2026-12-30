import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { Phone } from 'lucide-react-native';
import { ComponentRef, useEffect, useMemo, useRef, useState } from 'react';
import { Linking, ScrollView, View } from 'react-native';
import { DatePick, TimePick } from '@/features/dates';
import { PanditCode } from '@/features/pandit-code';
import { useQuoteDraft } from '@/features/quote-draft';
import { useTrip } from '@/features/trip';
import { api, ApiError } from '@/lib/api';
import { addDays, dateKey, day, dayName, istIso, mid, money, slot as slotText, time, when } from '@/lib/format';
import { useCart, useConfig, useGet, usePlace, useRun, useT, useToast } from '@/lib/hooks';
import { useSession, uuid } from '@/lib/session';
import type { Address, Order, PaymentInfo, Preview, Slot, Upload } from '@/lib/types';
import { Art } from '@/ui/art';
import { Bill, Button, Chip, Choice, LinkText, Load, Note, Panel, Screen, Section, T, Toggle } from '@/ui/kit';
import { Knot, Thread } from '@/ui/thread';

const WHY: Record<string, [string, string]> = {
  too_close_to_puja: ['Too close to the puja', 'पूजा के बहुत पास'], too_soon: ['Too soon', 'बहुत जल्दी'], perishable_cutoff: ['Flowers cannot come this early', 'फूल इतनी जल्दी नहीं'], full: ['Full', 'भर गया'], paused: ['Paused', 'रुका हुआ'],
};

export default function Checkout() {
  const { quote, upload } = useLocalSearchParams<{ quote?: string; upload?: string }>();
  const { t, n, lang } = useT();
  const mode = useSession((s) => s.mode);
  const qc = useQueryClient();
  const cart = useCart().data;
  const up = useGet<Upload>(upload ? `/uploads/${upload}` : null, { priv: true }).data;
  const edits = useQuoteDraft((s) => (s.id === quote ? s.items : null));
  const addresses = useGet<Address[]>('/addresses', { priv: true });
  const config = useConfig();
  const support = config?.company.support_phone;
  const codFee = money(config?.rules.cod_fee_paise ?? 2000);
  const { busy, run } = useRun();
  const show = useToast((s) => s.show);
  const placeName = usePlace();
  const key = useRef(uuid()); // the same key for every retry of this checkout, so it can only ever make one order

  const puja = up?.puja ?? cart?.puja;
  const [addressId, setAddress] = useState<string | null>(null);
  const { timed, pujaDay, pujaTime, slotDay, slotId, pay, points, put, clear } = useTrip();
  const [done, setDone] = useState(false);
  const [tried, setTried] = useState<string[]>([]); // days already found to be full

  // A press on the button goes to the first thing still missing, instead of doing nothing.
  const page = useRef<ComponentRef<typeof ScrollView>>(null);
  const spots = useRef<Record<string, number>>({});
  const mark = (name: string) => ({ onLayout: (e: { nativeEvent: { layout: { y: number } } }) => { spots.current[name] = e.nativeEvent.layout.y; } });
  const goTo = (name: string) => page.current?.scrollTo({ y: Math.max(0, (spots.current[name] ?? 0) - 12), animated: true });

  useEffect(() => {
    if (up?.puja_at && !pujaDay) put({ pujaDay: dateKey(up.puja_at), pujaTime: new Date(new Date(up.puja_at).getTime() + 330 * 60000).toISOString().slice(11, 16) });
  }, [up?.puja_at, pujaDay, put]);

  const list = addresses.data ?? [];
  const address = list.find((a) => a.id === addressId) ?? list[0];
  const forPuja = timed ?? !!(puja || up?.puja_at);
  const pujaAt = forPuja && pujaDay && pujaTime ? istIso(pujaDay, pujaTime) : null;
  const askTime = forPuja && !pujaAt;

  const today = dateKey();
  const days = useMemo(() => {
    if (!forPuja || !pujaDay) return Array.from({ length: 7 }, (_, i) => addDays(today, i));
    // Up to three days before the puja, nearest first.
    return [0, -1, -2, -3].map((d) => addDays(pujaDay, d)).filter((d) => d >= today);
  }, [forPuja, pujaDay, today]);
  const picked = slotDay && days.includes(slotDay) ? slotDay : null;
  const activeDay = picked ?? days.find((d) => !tried.includes(d)) ?? days[0];

  const body = { address_id: address?.id, puja_at: pujaAt, slot_id: slotId, slot_date: activeDay, payment_method: pay, use_points: points ? 1_000_000 : 0, ...(quote ? { quote_id: quote, quote_items: edits ?? undefined } : {}) };
  const preview = useQuery<Preview, ApiError>({ queryKey: ['preview', JSON.stringify(body), cart?.pandit?.id, cart?.items.length], queryFn: () => api<Preview>('/checkout/preview', { method: 'POST', body }), placeholderData: keepPreviousData, staleTime: 0, enabled: !done });
  const p = preview.data;
  const slots = useGet<Slot[]>(address?.zone && activeDay && !askTime ? `/slots?zone_id=${address.zone.id}&date=${activeDay}&perishable=${p?.perishable ? 1 : 0}${pujaAt ? `&puja_at=${encodeURIComponent(pujaAt)}` : ''}` : null);
  const chosen = slots.data?.find((s) => s.id === slotId && s.available);
  // Suggest a time so most people only have to agree. For a puja: close to it, so flowers are fresh, but not the very last slot.
  useEffect(() => {
    if (!slots.data || slots.data[0]?.date !== activeDay || slots.data.some((s) => s.id === slotId && s.available)) return;
    const free = slots.data.filter((s) => s.available);
    if (free.length) put({ slotId: (pujaAt ? (free[free.length - 2] ?? free[0]) : free[0]).id });
    else {
      if (slotId) put({ slotId: null });
      if (!picked && !tried.includes(activeDay)) setTried((x) => [...x, activeDay]); // nothing today: look at the next day by itself
    }
  }, [slots.data, slotId, activeDay, pujaAt, picked, tried, put]);
  useEffect(() => setTried([]), [pujaAt, address?.id]);

  const missing = !address ? t('Add an address', 'पता जोड़ें') : !address.zone ? t('Choose an address we deliver to', 'वह पता चुनें जहाँ डिलीवरी है') : forPuja && !pujaDay ? t('Choose the puja date', 'पूजा की तारीख चुनें') : askTime ? t('Choose the puja time', 'पूजा का समय चुनें') : !chosen ? t('Choose a delivery time', 'डिलीवरी का समय चुनें') : null;
  const where = !address || !address.zone ? 'where' : askTime ? 'puja' : 'slot';
  const stop = p?.problems.find((x) => !['SLOT_REQUIRED', 'ADDRESS_REQUIRED'].includes(x.code));

  const place = () => run(async () => {
    const r = await api<{ order: Order; payment: PaymentInfo | null }>('/orders', { method: 'POST', key: key.current, body: { ...body, expected_total_paise: p!.total_paise } });
    // Refresh everything except this page's own price check: its cart or quote is now used up.
    setDone(true); // the cart or quote is used up, so stop pricing it
    clear();
    qc.invalidateQueries({ predicate: (x) => x.queryKey[0] !== 'preview' });
    if (router.canDismiss()) router.dismissAll();
    router.replace(r.payment ? `/pay/${r.order.id}` : `/order/${r.order.id}?fresh=1`);
  }, (e) => {
    show(e.message, true);
    preview.refetch(); slots.refetch();
    return true;
  });

  return (
    <Screen scroller={page} title={t('Delivery and payment', 'डिलीवरी और भुगतान')} footer={p ? (<>
      {chosen && !missing ? <T className="text-center">{t('Arrives', 'पहुँचेगा')} <T className="font-semi">{mid(day(chosen.starts_at, lang))}, {slotText(chosen.starts_at, chosen.ends_at, lang)}</T></T> : null}
      <Button label={missing ?? (stop ? n(stop, 'message') : pay === 'cod' ? t(`Place order, pay ${money(p.total_paise)} at the door`, `ऑर्डर करें, ${money(p.total_paise)} दरवाज़े पर दें`) : p.total_paise ? t(`Pay ${money(p.total_paise)}`, `${money(p.total_paise)} का भुगतान करें`) : t('Place order with points', 'अंकों से ऑर्डर करें'))} disabled={!missing && (!!stop || preview.isFetching)} busy={busy} onPress={!address ? () => router.push('/address-form') : missing ? () => goTo(where) : place} />
    </>) : undefined}>
      <View {...mark('where')}><Load q={addresses}>
        {(all) => (
          <Section title={t('Where?', 'कहाँ?')} action={all.length ? { label: t('Add new', 'नया जोड़ें'), go: () => router.push('/address-form') } : undefined}>
            {all.length ? all.map((a) => <Choice key={a.id} on={a.id === address?.id} onPress={() => setAddress(a.id)} label={`${placeName(a.label)}, ${a.contact_name}`} sub={`${a.house}, ${a.street_area}, ${a.landmark}${a.zone ? '' : t('. We do not deliver here yet.', '। यहाँ अभी डिलीवरी नहीं है।')}`} />) : <Button v="line" label={t('Add an address', 'पता जोड़ें')} onPress={() => router.push('/address-form')} />}
            {address && !address.zone ? <Note tone="bad" action={{ label: t('Tell me when you deliver here', 'यहाँ शुरू हो तो बताएं'), go: () => run(async () => { await api('/leads', { method: 'POST', body: { type: 'expansion', area: `${address.street_area}, ${address.pincode}` } }); show(t('We will message you.', 'हम आपको संदेश भेजेंगे।')); }) }}>{t('This address is outside our delivery area.', 'यह पता हमारे डिलीवरी इलाके से बाहर है।')}</Note> : null}
            {address?.zone?.paused_reason ? <Note tone="warn">{address.zone.paused_reason}</Note> : null}
          </Section>
        )}
      </Load></View>

      <View {...mark('puja')}><Section title={t('When does the puja begin?', 'पूजा कब आरंभ होगी?')}>
        <Panel className="gap-3">
          <Toggle label={t('This is for a puja at a fixed time', 'यह तय समय की पूजा के लिए है')} on={forPuja} onPress={() => put({ timed: !forPuja, slotDay: null })} />
          {forPuja ? (
            <>
              <DatePick value={pujaDay} onChange={(d) => put({ pujaDay: d, slotDay: null, slotId: null })} />
              {pujaDay ? <><T v="strong">{t('What time does it begin?', 'किस समय आरंभ होगी?')}</T><TimePick value={pujaTime} onChange={(x) => put({ pujaTime: x, slotDay: null, slotId: null })} /></> : null}
              <T v="small">{t('We only offer times that arrive at least 2 hours before the puja.', 'हम वही समय दिखाते हैं जो पूजा से कम से कम 2 घंटे पहले पहुँचे।')}</T>
            </>
          ) : null}
        </Panel>
      </Section></View>

      {address?.zone && !askTime ? (
        <View {...mark('slot')}><Section title={t('When should we come?', 'हम कब आएं?')}>
          <View className="flex-row flex-wrap gap-2">{days.map((d) => <Chip key={d} label={dayName(d, lang)} on={d === activeDay} onPress={() => put({ slotDay: d, slotId: null })} />)}</View>
          {!picked && tried.length && activeDay !== days[0] && chosen ? <T v="small">{t(`We cannot arrive in time ${mid(dayName(days[0], lang))}, so we suggest ${mid(dayName(activeDay, lang))}.`, `${dayName(days[0], lang)} समय पर नहीं पहुँच सकते, इसलिए ${dayName(activeDay, lang)} सुझाया है।`)}</T> : null}
          <Load q={slots}>
            {(all) => all.some((s) => s.available) ? (
              <View className="flex-row flex-wrap gap-2">{all.map((s) => <Chip key={s.id} label={slotText(s.starts_at, s.ends_at, lang)} on={s.id === slotId} disabled={!s.available} sub={s.reason ? t(...WHY[s.reason]) : s.left <= 3 ? t(`${s.left} left`, `${s.left} बचे`) : undefined} onPress={() => put({ slotId: s.id })} />)}</View>
            ) : (
              <View className="gap-2">
                <Note tone="warn">{pujaAt && activeDay === days[0] && days.length === 1 ? t('We cannot reach you in time for this puja, so we will not take the order. Call us and we will try to help.', 'इस पूजा तक हम समय पर नहीं पहुँच सकते, इसलिए ऑर्डर नहीं लेंगे। फोन करें, हम मदद की कोशिश करेंगे।') : t('No time is free on this day. Try another day.', 'इस दिन कोई समय खाली नहीं है। दूसरा दिन चुनें।')}</Note>
                {support ? <Button small v="line" icon={Phone} label={t('Call us', 'फोन करें')} onPress={() => Linking.openURL(`tel:${support}`)} /> : null}
              </View>
            )}
          </Load>
          {chosen && pujaAt ? (
            <View className="flex-row items-center gap-2 rounded-lg bg-paper p-3.5" accessible accessibilityLabel={t(`Samagri arrives ${day(chosen.starts_at, lang)}, puja ${when(pujaAt, lang)}`, `सामग्री ${day(chosen.starts_at, lang)}, पूजा ${when(pujaAt, lang)}`)}>
              <View className="items-center"><Knot on /><T v="small" className="mt-1 text-center text-ink">{t('Samagri', 'सामग्री')}{'\n'}{slotText(chosen.starts_at, chosen.ends_at, lang)}</T></View>
              <View className="mb-10 flex-1"><Thread /></View>
              <View className="items-center"><Art name="diya" size={26} /><T v="small" className="mt-0.5 text-center text-ink">{t('Puja', 'पूजा')}{'\n'}{time(pujaAt, lang)}</T></View>
            </View>
          ) : null}
        </Section></View>
      ) : null}

      {mode === 'customer' ? <Section title={t('Pandit discount', 'पंडित छूट')}><PanditCode pandit={p?.pandit ?? null} onChange={() => preview.refetch()} /></Section> : null}
      {p?.points_available ? <Panel><Toggle on={points} onPress={() => put({ points: !points })} label={t('Pay with points', 'अंकों से भुगतान')} sub={t(`You have ${p.points_available} points, worth ${money(p.points_available * 100)}`, `आपके पास ${p.points_available} अंक हैं, कीमत ${money(p.points_available * 100)}`)} /></Panel> : null}

      <Section title={t('How will you pay?', 'भुगतान कैसे करेंगे?')}>
        <Choice on={pay === 'online'} onPress={() => put({ pay: 'online' })} label={t('Pay now', 'अभी भुगतान')} sub={t('UPI, card or net banking', 'UPI, कार्ड या नेट बैंकिंग')} />
        <Choice on={pay === 'cod'} disabled={p && !p.cod_allowed} onPress={() => put({ pay: 'cod' })} label={t('Pay at the door', 'दरवाज़े पर भुगतान')}
          sub={p && !p.cod_allowed ? (p.cod_reason === 'over_limit' ? t(`Only for orders up to ${money(p.cod_limit_paise)}`, `केवल ${money(p.cod_limit_paise)} तक के ऑर्डर पर`) : t('Not available on this account', 'इस खाते पर उपलब्ध नहीं')) : t(`Cash or UPI to the rider. ${codFee} charge.`, `राइडर को नकद या UPI। ${codFee} शुल्क।`)} />
      </Section>

      {p ? (
        <Section title={t('Bill', 'बिल')}>
          <Panel>
            <Bill total={[t('To pay', 'कुल भुगतान'), money(p.total_paise)]} rows={[
              [t(`Items (${p.items_count})`, `सामग्री (${p.items_count})`), money(p.subtotal_paise)],
              ...(p.discount_paise ? [[t('Pandit discount', 'पंडित छूट'), money(-p.discount_paise), 'good'] as [string, string, 'good']] : []),
              [t('Delivery', 'डिलीवरी'), !address?.zone ? '–' : p.delivery_fee_paise ? money(p.delivery_fee_paise) : t('Free', 'मुफ़्त')],
              ...(p.cod_fee_paise ? [[t('Pay at the door charge', 'दरवाज़े पर भुगतान शुल्क'), money(p.cod_fee_paise)] as [string, string]] : []),
              ...(p.points_paise ? [[t('Paid with points', 'अंकों से'), money(-p.points_paise), 'good'] as [string, string, 'good']] : []),
            ]} />
            {p.discount_capped ? <T v="small" className="mt-2">{t('You have reached the highest discount for one order.', 'एक ऑर्डर की सबसे ज़्यादा छूट मिल चुकी है।')}</T> : null}
            {p.pandit && !p.discount_paise && p.subtotal_paise < p.discount_min_order_paise ? <T v="small" className="mt-2">{t(`Add ${money(p.discount_min_order_paise - p.subtotal_paise)} more to get the Pandit discount.`, `पंडित छूट के लिए ${money(p.discount_min_order_paise - p.subtotal_paise)} की सामग्री और जोड़ें।`)}</T> : null}
            {p.delivery_fee_paise && p.free_above_paise ? <T v="small" className="mt-2">{t(`Delivery is free above ${money(p.free_above_paise)}.`, `${money(p.free_above_paise)} से ऊपर डिलीवरी मुफ़्त है।`)}</T> : null}
          </Panel>
          <T v="small">{t('Prices include GST. You can cancel free until packing starts.', 'दाम में GST शामिल है। पैकिंग शुरू होने तक मुफ़्त में रद्द कर सकते हैं।')}</T>
        </Section>
      ) : preview.error ? <Note tone="bad" action={{ label: t('Go back', 'वापस जाएं'), go: () => router.back() }}>{preview.error.message}</Note> : null}
      {!quote ? <LinkText label={t('Change items', 'सामग्री बदलें')} onPress={() => router.push('/cart')} /> : null}
    </Screen>
  );
}

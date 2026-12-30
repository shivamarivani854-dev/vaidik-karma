import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import { day, mid, money, slot, when } from '@/lib/format';
import { useT } from '@/lib/hooks';
import type { Order, OrderCard } from '@/lib/types';
import { Art } from '@/ui/art';
import { T, Tag } from '@/ui/kit';
import { Knot, Thread } from '@/ui/thread';

const LABEL: Record<string, [string, string, 'plain' | 'good' | 'warn' | 'bad']> = {
  pending_payment: ['Waiting for payment', 'भुगतान बाकी', 'warn'], placed: ['Order placed', 'ऑर्डर मिला', 'good'], confirmed: ['Confirmed', 'पक्का हुआ', 'good'], packing: ['Being packed', 'पैक हो रहा है', 'good'],
  packed: ['Packed', 'पैक हो गया', 'good'], out_for_delivery: ['On the way', 'रास्ते में', 'good'], delivered: ['Delivered', 'पहुँच गया', 'good'], completed: ['Delivered', 'पहुँच गया', 'plain'],
  delivery_failed: ['Could not deliver', 'डिलीवरी नहीं हो पाई', 'bad'], issue_reported: ['Problem reported', 'समस्या बताई गई', 'warn'], cancelled: ['Cancelled', 'रद्द', 'plain'], refunded: ['Cancelled', 'रद्द', 'plain'],
};
export function useStatus() {
  const { t } = useT();
  return (s: string) => { const [en, hi, tone] = LABEL[s] ?? [s, s, 'plain']; return { text: t(en, hi), tone }; };
}

export const isOpen = (s: string) => ['pending_payment', 'placed', 'confirmed', 'packing', 'packed', 'out_for_delivery', 'delivery_failed'].includes(s);

export function OrderRow({ o }: { o: OrderCard }) {
  const { t, n, lang } = useT();
  const s = useStatus()(o.status);
  return (
    <Pressable accessibilityRole="button" onPress={() => router.push(`/order/${o.id}`)} className="gap-3 rounded-lg border border-line bg-paper p-4 active:bg-paan-wash">
      <View className="flex-row items-start justify-between gap-3">
        <View className="flex-1"><T v="title" className="text-[20px]">{o.puja ? n(o.puja) : t('Shop order', 'दुकान से ऑर्डर')}</T><T v="small">{o.number}, {t(`${o.items_count} items`, `${o.items_count} सामग्री`)}</T></View>
        <T v="price">{money(o.total_paise)}</T>
      </View>
      <View className="flex-row items-center justify-between gap-3">
        <View className="flex-row gap-1">{o.arts.map((a) => <Art key={a} name={a} size={30} />)}</View>
        <Tag label={s.text} tone={s.tone} />
      </View>
      {isOpen(o.status) ? <T v="small" className="font-semi text-ink">{t('Arrives', 'पहुँचेगा')} {mid(day(o.slot_starts_at, lang))}, {slot(o.slot_starts_at, o.slot_ends_at, lang)}</T> : null}
    </Pressable>
  );
}

/** The kalawa ties one knot for every step that is done. It ends at the puja. */
export function Progress({ o }: { o: Order }) {
  const { t, n, lang } = useT();
  const seen: Record<string, string | undefined> = Object.fromEntries(o.timeline.map((x) => [x.status, x.at]));
  const stopped = ['cancelled', 'refunded'].includes(o.status);
  const steps: { key: string; title: string; note?: string }[] = stopped
    ? [{ key: 'placed', title: t('Order placed', 'ऑर्डर मिला') }, { key: 'cancelled', title: t('Cancelled', 'रद्द हुआ') }]
    : [
        { key: 'placed', title: t('Order placed', 'ऑर्डर मिला') },
        { key: 'packed', title: t('Packing and check', 'पैकिंग और जाँच') },
        { key: 'out_for_delivery', title: t('On the way', 'रास्ते में') },
        { key: 'delivered', title: t('Delivery', 'डिलीवरी'), note: `${day(o.slot_starts_at, lang)}, ${slot(o.slot_starts_at, o.slot_ends_at, lang)}` },
      ];
  const rows = steps.filter((s) => !stopped || seen[s.key] || s.key === 'cancelled').map((s) => ({ ...s, at: seen[s.key] ?? (s.key === 'cancelled' ? seen.refunded : undefined) }));
  if (o.puja_at && !stopped) rows.push({ key: 'puja', title: o.puja ? t(`${n(o.puja)} begins`, `${n(o.puja)} आरंभ`) : t('Puja begins', 'पूजा आरंभ'), note: when(o.puja_at, lang), at: new Date(o.puja_at) < new Date() ? o.puja_at : undefined });
  return (
    <View>
      {rows.map((s, i) => {
        const next = rows[i + 1];
        return (
          <View key={s.key} className="flex-row gap-4" accessible accessibilityLabel={`${s.title}. ${s.at ? t('Done', 'हो गया') : t('Not yet', 'अभी बाकी')}. ${s.at ? when(s.at, lang) : (s.note ?? '')}`}>
            <View className="w-5 items-center">
              {s.key === 'puja' ? <Art name="diya" size={24} /> : <Knot on={!!s.at} />}
              {next ? <Thread vertical faded={!next.at} /> : null}
            </View>
            <View className={`flex-1 ${next ? 'pb-5' : ''}`}><T v="strong" className={`leading-[20px] ${s.at || s.key === 'puja' ? '' : 'text-ink-faint'}`}>{s.title}</T><T v="small">{s.key === 'puja' ? s.note : s.at ? when(s.at, lang) : (s.note ?? '')}</T></View>
          </View>
        );
      })}
    </View>
  );
}

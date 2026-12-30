import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { Picture } from '@/features/parcha';
import { CartButton, Grid, useQty } from '@/features/shop';
import { money } from '@/lib/format';
import { useConfig, useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { ProductFull } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Button, Choice, Load, Panel, Screen, Section, Stepper, T, Tag } from '@/ui/kit';

export default function ProductPage() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t, n } = useT();
  const q = useGet<ProductFull>(`/products/${id}`);
  const care = useConfig()?.company;
  const { qtyOf, setQty, busy } = useQty();
  const tint = useSession((s) => s.mode) === 'pandit' ? colors.ink.DEFAULT : colors.paper;
  const [pick, setPick] = useState<string | null>(null);
  const v = q.data?.variants.find((x) => x.id === pick) ?? q.data?.variants.find((x) => x.sellable > 0) ?? q.data?.variants[0];
  const qty = v ? qtyOf(v.id) : 0;
  const fact = (a: string, b?: string | null) => (b ? <View key={a} className="flex-row justify-between gap-4 border-b border-line py-2"><T v="small">{a}</T><T v="small" className="shrink text-right text-ink">{b}</T></View> : null);
  return (
    <Screen title={q.data ? n(q.data) : ''} right={<CartButton tint={tint} />} footer={v && (qty > 0
      ? <View className="flex-row items-center justify-between"><T v="strong">{t('In your cart', 'आपके कार्ट में')}</T><Stepper qty={qty} max={v.sellable} label={n(q.data)} onChange={(x) => setQty(v.id, x, `/product/${id}`)} /></View>
      : <Button label={v.sellable ? t(`Add to cart, ${money(v.price_paise)}`, `कार्ट में डालें, ${money(v.price_paise)}`) : t('Not available today', 'आज उपलब्ध नहीं')} disabled={!v.sellable} busy={busy} onPress={() => setQty(v.id, 1, `/product/${id}`)} />)}>
      <Load q={q}>
        {(p) => (
          <View className="gap-6">
            <View className="h-[210px] items-center justify-center rounded-lg bg-paan-soft"><Picture p={p} size={150} /></View>
            <View className="gap-1.5">
              <T v="hero">{n(p)}</T>
              {v ? <View className="flex-row flex-wrap items-baseline gap-x-3"><T v="price" className="text-[24px] leading-[34px]">{money(v.price_paise)}</T>{v.mrp_paise > v.price_paise ? <T v="small">{t('MRP', 'एमआरपी')} <T v="small" className="line-through">{money(v.mrp_paise)}</T></T> : null}</View> : null}
              {v && v.mrp_paise > v.price_paise ? <T v="small">{t(`Lowest price in the last 30 days: ${money(p.low30[v.id] ?? v.price_paise)}`, `पिछले 30 दिन का सबसे कम दाम: ${money(p.low30[v.id] ?? v.price_paise)}`)}</T> : null}
              {p.is_perishable ? <Tag tone="good" label={t('Bought fresh that morning', 'उसी सुबह ताज़ा खरीदा जाता है')} /> : null}
              <T className="mt-1">{n(p, 'description')}</T>
            </View>
            {p.variants.length > 1 ? <Section title={t('Size', 'साइज़')}><View className="gap-2">{p.variants.map((x) => <Choice key={x.id} on={x.id === v?.id} label={n(x, 'label')} disabled={!x.sellable} sub={x.sellable ? undefined : t('Not available today', 'आज उपलब्ध नहीं')} onPress={() => setPick(x.id)} right={<T v="price">{money(x.price_paise)}</T>} />)}</View></Section> : null}
            <Panel>
              <T v="head" className="mb-1">{t('Details', 'विवरण')}</T>
              {fact(t('Net quantity', 'मात्रा'), n(v, 'label'))}
              {fact(t('Made or packed by', 'निर्माता या पैकर'), p.manufacturer)}
              {fact(t('Country of origin', 'मूल देश'), p.country_of_origin)}
              {fact(t('Best before', 'उपयोग अवधि'), p.shelf_life_days ? t(`${p.shelf_life_days} day(s)`, `${p.shelf_life_days} दिन`) : null)}
              {fact(t('Lab certificate', 'लैब प्रमाणपत्र'), p.certificate_no)}
              {fact(t('Customer care', 'ग्राहक सेवा'), care?.support_phone ?? care?.support_email)}
              <T v="small" className="pt-2">{t('Price includes GST. Puja items cannot be returned, but damaged, wrong or missing items are replaced or refunded if you tell us within 24 hours.', 'दाम में GST शामिल है। पूजा सामग्री वापस नहीं होती, पर टूटी, गलत या कम सामग्री 24 घंटे में बताने पर बदली या पैसे लौटाए जाते हैं।')}</T>
            </Panel>
            {p.related.length ? <Section title={t('Also in this shelf', 'इसी तरह की सामग्री')}><Grid items={p.related.slice(0, 4)} /></Section> : null}
          </View>
        )}
      </Load>
    </Screen>
  );
}

import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Linking, View } from 'react-native';
import { isOpen, Progress, useStatus } from '@/features/order';
import { Folded, Parcha, ParchaRow } from '@/features/parcha';
import { api } from '@/lib/api';
import { day, mid, money, slot } from '@/lib/format';
import { useGet, useRun, useSetCart, useT, useToast } from '@/lib/hooks';
import type { Cart, Order } from '@/lib/types';
import { Art } from '@/ui/art';
import { Bill, Button, LinkText, Load, Note, Panel, Screen, Section, Sheet, T, Tag } from '@/ui/kit';

export default function OrderPage() {
  const { id, fresh } = useLocalSearchParams<{ id: string; fresh?: string }>();
  const { t, n, lang } = useT();
  const q = useGet<Order>(`/orders/${id}`, { priv: true, every: 20_000 });
  const status = useStatus();
  const qc = useQueryClient();
  const setCart = useSetCart();
  const show = useToast((s) => s.show);
  const { busy, run } = useRun();
  const [ask, setAsk] = useState(false);
  const invoice = () => run(async () => Linking.openURL((await api<{ url: string }>(`/orders/${id}/invoice`)).url));
  const again = () => run(async () => { setCart(await api<Cart>(`/orders/${id}/reorder`, { method: 'POST' })); router.push('/cart'); });
  const cancel = () => run(async () => { await api(`/orders/${id}/cancel`, { method: 'POST' }); setAsk(false); await qc.invalidateQueries(); show(t('Order cancelled', 'ऑर्डर रद्द हुआ')); });
  return (
    <Screen title={q.data ? t(`Order ${q.data.number}`, `ऑर्डर ${q.data.number}`) : ''} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Load q={q}>
        {(o) => {
          const s = status(o.status);
          return (
            <View className="gap-5">
              {fresh ? (
                <View className="items-center gap-1 py-2"><Art name="kalash" size={84} /><T v="hero" className="text-center">{t('Order placed', 'ऑर्डर हो गया')}</T><T className="text-center">{t(`We come ${mid(day(o.slot_starts_at, lang))}, ${slot(o.slot_starts_at, o.slot_ends_at, lang)}.`, `हम ${day(o.slot_starts_at, lang)}, ${slot(o.slot_starts_at, o.slot_ends_at, lang)} बजे आएंगे।`)}</T></View>
              ) : (
                <View className="gap-1"><T v="hero">{o.puja ? n(o.puja) : t('Shop order', 'दुकान से ऑर्डर')}</T><View className="flex-row items-center gap-2"><Tag label={s.text} tone={s.tone} />{isOpen(o.status) ? <T v="small">{day(o.slot_starts_at, lang)}, {slot(o.slot_starts_at, o.slot_ends_at, lang)}</T> : null}</View></View>
              )}
              {o.status === 'pending_payment' ? <Button label={t(`Pay ${money(o.total_paise)}`, `${money(o.total_paise)} का भुगतान करें`)} onPress={() => router.push(`/pay/${o.id}`)} /> : null}
              {o.delivery_code ? (
                <View className="items-center rounded-lg bg-haldi p-4"><T v="strong">{t('Give this code to the rider', 'यह कोड राइडर को बताएं')}</T><T className="font-bold text-[42px] leading-[58px] tracking-[10px]" accessibilityLabel={o.delivery_code.split('').join(' ')}>{o.delivery_code}</T><T v="small" className="text-center text-ink">{t('Only after you have received your samagri.', 'सामग्री मिलने के बाद ही बताएं।')}</T></View>
              ) : null}
              {o.status === 'delivery_failed' ? <Note tone="bad">{t('We could not reach you. We will call you to fix a new time.', 'आपसे संपर्क नहीं हो पाया। नया समय तय करने के लिए हम फोन करेंगे।')}</Note> : null}
              {!isOpen(o.status) ? <Button v={o.can_report ? 'line' : 'main'} busy={busy} label={t('Order the same again', 'यही फिर से मंगाएं')} onPress={again} /> : null}
              <Panel><Progress o={o} /></Panel>
              {o.issues.map((i, k) => <Note key={k} tone={i.status === 'open' ? 'warn' : 'info'}>{i.status === 'open' ? t('We are looking into the problem you reported.', 'आपकी बताई समस्या हम देख रहे हैं।') : i.amount_paise ? t(`Problem solved. ${money(i.amount_paise)} given back.`, `समस्या हल हुई। ${money(i.amount_paise)} लौटाए गए।`) : t('The problem is solved.', 'समस्या हल हो गई।')}</Note>)}
              {o.can_report ? <Button v="line" label={t('Something is wrong with my samagri', 'सामग्री में कोई कमी है')} onPress={() => router.push(`/order/${o.id}/issue`)} /> : null}

              <Parcha title={t('Samagri', 'सामग्री')} sub={o.pandit ? t(`With ${o.pandit.name}`, `${o.pandit.name} के साथ`) : undefined}>
                <Folded items={o.items} render={(i) => <ParchaRow key={i.id} art={i.art ?? 'list'} name={n(i)} dim={i.status === 'removed'} sub={<View className="flex-row flex-wrap items-center gap-2"><T v="small">{[n(i, 'label'), `× ${i.qty}`].filter(Boolean).join(' ')}</T>{i.status === 'removed' ? <Tag tone="bad" label={t('Not available, not charged', 'उपलब्ध नहीं, पैसा नहीं लगा')} /> : i.status === 'substituted' ? <Tag tone="warn" label={t('Replaced', 'बदली गई')} /> : null}</View>} right={i.status === 'removed' ? null : <T>{money(i.unit_price_paise * i.qty)}</T>} />} />
              </Parcha>

              <Section title={t('Bill', 'बिल')}>
                <Panel>
                  <Bill total={[o.payment_method === 'cod' ? t('Pay at the door', 'दरवाज़े पर भुगतान') : t('Total', 'कुल'), money(o.total_paise)]} rows={[
                    [t('Items', 'सामग्री'), money(o.subtotal_paise)],
                    ...(o.discount_paise ? [[t('Pandit discount', 'पंडित छूट'), money(-o.discount_paise), 'good'] as [string, string, 'good']] : []),
                    [t('Delivery', 'डिलीवरी'), o.delivery_fee_paise ? money(o.delivery_fee_paise) : t('Free', 'मुफ़्त')],
                    ...(o.cod_fee_paise ? [[t('Pay at the door charge', 'दरवाज़े पर भुगतान शुल्क'), money(o.cod_fee_paise)] as [string, string]] : []),
                    ...(o.points_paise ? [[t('Paid with points', 'अंकों से'), money(-o.points_paise), 'good'] as [string, string, 'good']] : []),
                  ]} />
                  {o.refunds.map((r, k) => <T key={k} v="small" className="mt-2 text-paan">{r.status === 'processed' ? t(`${money(r.amount_paise)} sent back to you. Banks take 5 to 7 days.`, `${money(r.amount_paise)} लौटाए गए। बैंक 5 से 7 दिन लेता है।`) : t(`${money(r.amount_paise)} refund is being checked.`, `${money(r.amount_paise)} का रिफ़ंड देखा जा रहा है।`)}</T>)}
                </Panel>
              </Section>
              <Section title={t('Address', 'पता')}><Panel><T v="strong">{o.address.contact_name}</T><T>{o.address.house}, {o.address.street_area}</T><T>{o.address.landmark}, {o.address.city} {o.address.pincode}</T></Panel></Section>
              <View className="gap-2">
                {o.has_invoice ? <Button v="line" busy={busy} label={t('Open the invoice', 'बिल की रसीद खोलें')} onPress={invoice} /> : null}
                <LinkText label={t('Get help with this order', 'इस ऑर्डर में मदद लें')} onPress={() => router.push(`/help/new?order=${o.id}`)} />
                {o.can_cancel ? <LinkText label={t('Cancel this order', 'यह ऑर्डर रद्द करें')} onPress={() => setAsk(true)} /> : null}
              </View>
              <Sheet open={ask} onClose={() => setAsk(false)} title={t('Cancel this order?', 'ऑर्डर रद्द करें?')}>
                <T>{o.payment_method === 'cod' || o.status === 'pending_payment' ? t('You have not paid anything, so there is nothing to refund.', 'आपने कुछ भुगतान नहीं किया है, इसलिए रिफ़ंड नहीं होगा।') : t(`${money(o.total_paise)} goes back to the account you paid from, in 5 to 7 days.`, `${money(o.total_paise)} उसी खाते में 5 से 7 दिन में लौटेंगे।`)}</T>
                <Button v="danger" busy={busy} label={t('Cancel order', 'ऑर्डर रद्द करें')} onPress={cancel} />
                <Button v="soft" label={t('Keep it', 'रहने दें')} onPress={() => setAsk(false)} />
              </Sheet>
            </View>
          );
        }}
      </Load>
    </Screen>
  );
}

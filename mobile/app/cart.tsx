import { router } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { AddItemSheet, SizeSheet, TotalBar, totals } from '@/features/editor';
import { PanditCode } from '@/features/pandit-code';
import { EditRow, Folded, Parcha, variantOf } from '@/features/parcha';
import { useCartAction } from '@/features/shop';
import { money } from '@/lib/format';
import { useCart, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Line } from '@/lib/types';
import { Button, Empty, Load, Note, Screen, Section } from '@/ui/kit';

export default function CartPage() {
  const { t, n } = useT();
  const { token, mode } = useSession();
  const q = useCart();
  const { act, busy } = useCartAction();
  const [size, setSize] = useState<Line | null>(null);
  const [adding, setAdding] = useState(false);
  const items = q.data?.items ?? [];
  const sum = totals(items);
  const gone = items.filter((l) => variantOf(l).sellable < l.qty);
  const put = (list: { variant_id: string; qty: number }[]) => act({ path: '/cart/items', method: 'PUT', body: { items: list }, then: '/cart' });
  const shop = () => router.push(mode === 'pandit' ? '/pandit/shop' : '/puja');
  const empty = <Empty art="thali" title={t('Your cart is empty', 'आपका कार्ट खाली है')} body={mode === 'pandit' ? t('Pick samagri and pay with your points.', 'सामग्री चुनें और अंकों से भुगतान करें।') : t('Start with a puja kit, or send Pandit ji’s list.', 'पूजा किट से शुरू करें, या पंडित जी की सूची भेजें।')} action={{ label: mode === 'pandit' ? t('Open the shop', 'दुकान खोलें') : t('See puja kits', 'पूजा किट देखें'), go: shop }} />;
  if (!token) return <Screen title={t('Cart', 'कार्ट')}>{empty}</Screen>;
  return (
    <Screen title={t('Cart', 'कार्ट')} footer={items.length ? <TotalBar paise={sum.paise} label={t(`${sum.count} items, before discount`, `${sum.count} सामग्री, छूट से पहले`)} action={t('Next: delivery', 'आगे: डिलीवरी')} disabled={gone.length > 0 || busy} onPress={() => router.push('/checkout')} /> : undefined}>
      <Load q={q}>
        {(c) => !c.items.length ? empty : (
          <View className="gap-5">
            {c.price_changes.length ? <Note tone="warn">{t('Some prices changed since you added them: ', 'कुछ दाम बदल गए हैं: ')}{c.price_changes.map((x) => { const l = c.items.find((i) => i.variant_id === x.variant_id); return l ? `${n(l.product)} ${money(x.old_paise)} → ${money(x.new_paise)}` : ''; }).join(', ')}</Note> : null}
            {gone.length ? <Note tone="bad" action={{ label: t('Remove them', 'इन्हें हटाएं'), go: () => put(gone.map((l) => ({ variant_id: l.variant_id, qty: variantOf(l).sellable }))) }}>{t(`Not available right now: ${gone.map((l) => n(l.product)).join(', ')}`, `अभी उपलब्ध नहीं: ${gone.map((l) => n(l.product)).join(', ')}`)}</Note> : null}
            <Parcha title={c.puja ? n(c.puja) : c.list ? c.list.title : t('Your samagri', 'आपकी सामग्री')} sub={c.list && c.pandit ? t(`List from ${c.pandit.name}`, `${c.pandit.name} की सूची`) : undefined}>
              <Folded items={c.items} render={(l) => <EditRow key={l.variant_id} line={l} onQty={(qty) => put([{ variant_id: l.variant_id, qty }])} onSize={l.product.variants.length > 1 ? () => setSize(l) : undefined} />} />
            </Parcha>
            <Button v="line" label={t('Add another item', 'और सामग्री जोड़ें')} onPress={() => setAdding(true)} />
            {mode === 'customer' ? <Section title={t('Pandit discount', 'पंडित छूट')}><PanditCode pandit={c.pandit} /></Section> : null}
          </View>
        )}
      </Load>
      <SizeSheet product={size?.product ?? null} value={size?.variant_id} onClose={() => setSize(null)} onPick={(id) => size && id !== size.variant_id && put([{ variant_id: size.variant_id, qty: 0 }, { variant_id: id, qty: size.qty }])} />
      <AddItemSheet open={adding} onClose={() => setAdding(false)} onAdd={(p) => { const v = p.variants.find((x) => x.sellable > 0); if (v) put([{ variant_id: v.id, qty: (items.find((i) => i.variant_id === v.id)?.qty ?? 0) + 1 }]); }} />
    </Screen>
  );
}

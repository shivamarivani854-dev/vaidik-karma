import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { ListEditor, payload, TotalBar, totals } from '@/features/editor';
import { CartButton, useCartAction } from '@/features/shop';
import { useGet, useT } from '@/lib/hooks';
import type { Line, PujaFull } from '@/lib/types';
import { Art } from '@/ui/art';
import { Empty, Load, Note, Screen, T } from '@/ui/kit';

export default function PujaKit() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const { t, n } = useT();
  const q = useGet<PujaFull>(`/pujas/${slug}`, { stale: 60_000 });
  const [edited, setEdited] = useState<Line[] | null>(null);
  const { act, busy } = useCartAction();
  // Optional items start at zero, so nobody pays for something they did not choose.
  const lines = edited ?? q.data?.kit?.items.map((l) => ({ ...l, qty: l.optional ? 0 : l.qty })) ?? [];
  const sum = totals(lines);
  const gone = lines.filter((l) => l.qty > 0 && (l.product.variants.find((v) => v.id === l.variant_id)?.sellable ?? 0) < l.qty).length;
  const add = async () => {
    const c = await act({ path: '/cart/kits', method: 'POST', body: { puja: slug, items: payload(lines) }, then: '/cart' });
    if (c) router.push('/cart');
  };
  return (
    <Screen title={q.data ? n(q.data) : ''} right={<CartButton />} footer={sum.count > 0 ? <TotalBar paise={sum.paise} label={t(`${sum.count} items`, `${sum.count} सामग्री`)} action={t('Add kit to cart', 'किट कार्ट में डालें')} busy={busy} disabled={gone > 0} onPress={add} /> : undefined}>
      <Load q={q}>
        {(p) => (
          <View className="gap-5">
            <View className="flex-row items-center gap-4"><Art name={p.art} size={84} /><View className="flex-1"><T v="hero">{n(p)}</T><T>{n(p, 'description')}</T></View></View>
            {gone ? <Note tone="bad">{t('Some items are not available today. Take them out or choose another size.', 'कुछ सामग्री आज उपलब्ध नहीं है। उसे हटाएं या दूसरा साइज़ चुनें।')}</Note> : <T>{t('Already have something? Take it out. The price changes as you go.', 'कुछ घर में है? हटा दें। दाम साथ-साथ बदलता है।')}</T>}
            {p.kit ? <ListEditor lines={lines} onChange={setEdited} title={t('Samagri list', 'सामग्री सूची')} /> : <Empty title={t('This kit is being prepared', 'यह किट तैयार हो रही है')} body={t('Send us your list and we will price it.', 'अपनी सूची भेजें, हम दाम बताएंगे।')} action={{ label: t('Send a list', 'सूची भेजें'), go: () => router.push('/upload/new') }} />}
          </View>
        )}
      </Load>
    </Screen>
  );
}

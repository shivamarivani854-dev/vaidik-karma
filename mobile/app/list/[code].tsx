import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { ListEditor, payload, TotalBar, totals } from '@/features/editor';
import { Face } from '@/features/pandits';
import { useCartAction } from '@/features/shop';
import { money, percent, when } from '@/lib/format';
import { useConfig, useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Line, SharedList } from '@/lib/types';
import { Load, Note, Screen, T } from '@/ui/kit';
import { useEffect } from 'react';

/** Where a Pandit's WhatsApp link lands, in the app or in any browser. */
export default function Shared() {
  const { code } = useLocalSearchParams<{ code: string }>();
  const { t, n, lang } = useT();
  const { set, mode } = useSession();
  const q = useGet<SharedList>(`/lists/${code}`, { stale: 600_000 });
  const rules = useConfig()?.rules;
  const [edited, setEdited] = useState<Line[] | null>(null);
  const { act, busy } = useCartAction();
  const lines = edited ?? q.data?.items ?? [];
  const sum = totals(lines);
  useEffect(() => { if (mode === 'pandit') set({ mode: 'customer' }); set({ welcomed: true }); }, [mode, set]);
  const save = rules && sum.paise >= rules.discount_min_order_paise ? rules : null;
  const order = async () => {
    const c = await act({ path: '/cart/from-list', method: 'POST', body: { code, items: payload(lines) }, then: '/checkout' });
    if (c) router.push('/checkout');
  };
  return (
    <Screen title={t('List from Pandit ji', 'पंडित जी की सूची')} footer={q.data?.open ? <TotalBar paise={sum.paise} label={save ? t('before Pandit discount', 'पंडित छूट से पहले') : t(`${sum.count} items`, `${sum.count} सामग्री`)} action={t('Order this', 'यह मंगाएं')} disabled={!sum.count} busy={busy} onPress={order} /> : undefined}>
      <Load q={q}>{(l) => (
        <View className="gap-5">
          <View className="flex-row items-center gap-4"><Face p={{ name: l.pandit.name }} size={64} /><View className="flex-1"><T v="small">{t('Prepared for you by', 'आपके लिए तैयार की')}</T><T v="title">{l.pandit.name}</T>{l.pandit.area ? <T v="small">{l.pandit.area}</T> : null}</View></View>
          {!l.open ? <Note tone="warn">{t('This list is closed. Ask Pandit ji for a new link.', 'यह सूची बंद हो गई है। पंडित जी से नया लिंक मांगें।')}</Note> : save ? <Note>{t(`You get ${percent(save.discount_rate_bp)} off most items through ${l.pandit.name}, up to ${money(save.discount_cap_paise)}. It is taken off at checkout.`, `${l.pandit.name} के माध्यम से ज़्यादातर सामग्री पर ${percent(save.discount_rate_bp)} छूट, ${money(save.discount_cap_paise)} तक। भुगतान के समय घट जाएगी।`)}</Note> : null}
          {l.note ? <T>{l.note}</T> : null}
          <ListEditor lines={lines} onChange={setEdited} title={l.title} sub={[l.puja && l.title !== n(l.puja) ? n(l.puja) : null, l.puja_at ? when(l.puja_at, lang) : null].filter(Boolean).join(', ') || undefined} />
          <T v="small" className="text-center">{t('Delivered to your home in Lucknow, before the puja begins.', 'लखनऊ में आपके घर, पूजा से पहले।')}</T>
        </View>)}</Load>
    </Screen>
  );
}

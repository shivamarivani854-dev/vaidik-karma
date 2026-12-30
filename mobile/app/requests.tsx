import { router } from 'expo-router';
import { View } from 'react-native';
import { mid, when } from '@/lib/format';
import { useGet, useT } from '@/lib/hooks';
import type { Lead } from '@/lib/types';
import { Empty, Load, Panel, Screen, T, Tag } from '@/ui/kit';

export default function Requests() {
  const { t, n, lang } = useT();
  const q = useGet<Lead[]>('/leads', { priv: true });
  const kind: Record<string, string> = { booking: t('Puja booking', 'पूजा बुकिंग'), lagn: t('Lagn Vichar', 'लग्न विचार'), dosh: t('Dosh Nivaran', 'दोष निवारण'), kundali: t('Kundali', 'कुंडली'), callback: t('Call back', 'फोन अनुरोध'), expansion: t('Delivery in a new area', 'नए इलाके में डिलीवरी') };
  const state = (l: Lead): [string, 'good' | 'warn' | 'plain'] => l.status === 'confirmed' ? [t('Confirmed', 'पक्का हुआ'), 'good'] : ['closed', 'spam'].includes(l.status) ? [t('Closed', 'बंद'), 'plain'] : l.pandit_response === 'accepted' ? [t('Pandit ji accepted', 'पंडित जी ने स्वीकार किया'), 'good'] : l.status === 'contacted' ? [t('We called you', 'हमने फोन किया'), 'good'] : [t('We will call you', 'हम फोन करेंगे'), 'warn'];
  return (
    <Screen title={t('My requests', 'मेरे अनुरोध')} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Load q={q}>{(d) => d.length ? <View className="gap-3">{d.map((l) => { const [s, tone] = state(l); return (
        <Panel key={l.id} className="gap-1.5"><View className="flex-row flex-wrap items-center justify-between gap-2"><T v="title" className="shrink text-[20px]">{l.puja ? n(l.puja) : kind[l.type]}</T><Tag label={s} tone={tone} /></View>{l.pandit ? <T>{l.pandit.name}</T> : null}{l.preferred_at ? <T>{when(l.preferred_at, lang)}</T> : null}{l.status === 'new' && l.due_at ? <T v="small">{t(`We call by ${mid(when(l.due_at, lang))}.`, `${when(l.due_at, lang)} तक फोन करेंगे।`)}</T> : null}</Panel>); })}</View>
        : <Empty art="bell" title={t('No requests yet', 'अभी कोई अनुरोध नहीं')} action={{ label: t('Book a puja', 'पूजा बुक करें'), go: () => router.push('/book') }} />}</Load>
    </Screen>
  );
}

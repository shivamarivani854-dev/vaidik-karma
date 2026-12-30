import { useQueryClient } from '@tanstack/react-query';
import { View } from 'react-native';
import { api } from '@/lib/api';
import { when } from '@/lib/format';
import { useGet, useRun, useT, useToast } from '@/lib/hooks';
import type { Lead } from '@/lib/types';
import { Art } from '@/ui/art';
import { Button, Empty, Load, Panel, Screen, Section, T, Tag } from '@/ui/kit';

export default function Bookings() {
  const { t, n, lang } = useT();
  const q = useGet<Lead[]>('/pandit/bookings', { priv: true, every: 60_000 });
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const show = useToast((s) => s.show);
  const answer = (l: Lead, a: 'accept' | 'decline') => run(async () => { await api(`/pandit/bookings/${l.id}/${a}`, { method: 'POST' }); await qc.invalidateQueries(); show(a === 'accept' ? t('Accepted. We will call you with the details.', 'स्वीकार हुआ। विवरण के लिए हम फोन करेंगे।') : t('Declined. We will find another Pandit.', 'मना किया। हम दूसरे पंडित जी खोजेंगे।')); });
  const card = (l: Lead) => (
    <Panel key={l.id} className="gap-3">
      <View className="flex-row items-center gap-3"><Art name={l.puja?.art} size={50} /><View className="flex-1"><T v="title" className="text-[21px]">{l.puja ? n(l.puja) : t('Puja', 'पूजा')}</T><T v="small">{t(`${l.customer} ji`, `${l.customer} जी`)}{l.area ? `, ${l.area}` : ''}</T></View>{l.pandit_response ? <Tag tone={l.pandit_response === 'accepted' ? 'good' : 'plain'} label={l.pandit_response === 'accepted' ? t('Accepted', 'स्वीकार') : t('Declined', 'मना किया')} /> : null}</View>
      {l.preferred_at ? <T v="strong">{when(l.preferred_at, lang)}</T> : null}{l.note ? <T>{l.note}</T> : null}
      {!l.pandit_response ? <View className="flex-row gap-2"><Button small className="flex-1" label={t('Accept', 'स्वीकार करें')} busy={busy} onPress={() => answer(l, 'accept')} /><Button small className="flex-1" v="line" label={t('Decline', 'मना करें')} disabled={busy} onPress={() => answer(l, 'decline')} /></View> : null}
    </Panel>
  );
  return (
    <Screen title={t('Bookings', 'बुकिंग')} back={false} refresh={{ busy: q.isRefetching, go: q.refetch }}>
      <Load q={q}>{(d) => { const fresh = d.filter((l) => !l.pandit_response); const old = d.filter((l) => l.pandit_response); return d.length ? <View className="gap-6">{fresh.length ? <Section title={t('Waiting for your answer', 'आपके जवाब की प्रतीक्षा')}>{fresh.map(card)}</Section> : null}{old.length ? <Section title={t('Answered', 'जवाब दिया')}>{old.map(card)}</Section> : null}</View>
        : <Empty art="idol" title={t('No requests yet', 'अभी कोई अनुरोध नहीं')} body={t('When a yajman asks for you, the request comes here. A complete profile helps.', 'यजमान आपको बुलाएंगे तो अनुरोध यहाँ आएगा। पूरी प्रोफ़ाइल से मदद मिलती है।')} />; }}</Load>
    </Screen>
  );
}

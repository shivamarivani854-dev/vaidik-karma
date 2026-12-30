import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { api } from '@/lib/api';
import { when } from '@/lib/format';
import { useGet, useRun, useT } from '@/lib/hooks';
import type { Ticket } from '@/lib/types';
import { Button, Field, Load, Screen, T } from '@/ui/kit';

export default function TicketPage() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t, lang } = useT();
  const q = useGet<Ticket>(`/tickets/${id}`, { priv: true, every: 15_000 });
  const [text, setText] = useState('');
  const { busy, run } = useRun();
  const send = () => run(async () => { await api(`/tickets/${id}/messages`, { method: 'POST', body: { message: text } }); setText(''); await q.refetch(); });
  return (
    <Screen title={q.data?.number ?? ''} footer={<><Field label={t('Reply', 'जवाब')} value={text} onChangeText={setText} maxLength={2000} /><Button label={t('Send reply', 'जवाब भेजें')} disabled={!text.trim()} busy={busy} onPress={send} /></>}>
      <Load q={q}>{(x) => <View className="gap-3">{x.messages?.map((m, i) => <View key={i} className={`max-w-[86%] rounded-lg p-3.5 ${m.from === 'user' ? 'self-end bg-paan-soft' : 'self-start border border-line bg-paper'}`}><T>{m.body}</T><T v="small">{m.from === 'staff' ? 'Vaidik Karma, ' : ''}{when(m.at, lang)}</T></View>)}{x.messages?.length === 1 ? <T v="small" className="text-center">{t('We usually answer the same day.', 'हम आम तौर पर उसी दिन जवाब देते हैं।')}</T> : null}</View>}</Load>
    </Screen>
  );
}

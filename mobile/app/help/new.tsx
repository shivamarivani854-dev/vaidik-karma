import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { api } from '@/lib/api';
import { useRun, useT } from '@/lib/hooks';
import type { Ticket } from '@/lib/types';
import { Button, Chip, Field, Screen, T } from '@/ui/kit';

export default function NewTicket() {
  const { order } = useLocalSearchParams<{ order?: string }>();
  const { t } = useT();
  const [cat, setCat] = useState(order ? 'order' : 'other');
  const [message, setMessage] = useState('');
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const send = () => run(async () => { const x = await api<Ticket>('/tickets', { method: 'POST', body: { category: cat, message, order_id: order } }); qc.invalidateQueries({ queryKey: ['/tickets'] }); router.replace(`/help/${x.id}`); });
  return (
    <Screen title={t('Write to us', 'हमें लिखें')} footer={<Button label={t('Send message', 'संदेश भेजें')} disabled={message.trim().length < 5} busy={busy} onPress={send} />}>
      <View className="gap-2"><T v="strong">{t('What is it about?', 'किस बारे में है?')}</T><View className="flex-row flex-wrap gap-2">{([['order', 'An order', 'ऑर्डर'], ['payment', 'Payment', 'भुगतान'], ['points', 'Points', 'अंक'], ['account', 'My account', 'मेरा खाता'], ['grievance', 'A complaint', 'शिकायत'], ['other', 'Something else', 'कुछ और']] as const).map(([k, en, hi]) => <Chip key={k} label={t(en, hi)} on={cat === k} onPress={() => setCat(k)} />)}</View></View>
      <Field label={t('Your message', 'आपका संदेश')} value={message} onChangeText={setMessage} multiline maxLength={2000} style={{ minHeight: 140 }} />
    </Screen>
  );
}

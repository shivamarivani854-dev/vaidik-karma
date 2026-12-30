import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { View } from 'react-native';
import { api } from '@/lib/api';
import { phone } from '@/lib/format';
import { useGet, usePlace, useRun, useT } from '@/lib/hooks';
import type { Address } from '@/lib/types';
import { Button, Empty, LinkText, Load, Panel, Screen, T, Tag } from '@/ui/kit';

export default function Addresses() {
  const { t } = useT();
  const placeName = usePlace();
  const q = useGet<Address[]>('/addresses', { priv: true });
  const qc = useQueryClient();
  const { run } = useRun();
  const add = () => router.push('/address-form');
  return (
    <Screen title={t('Addresses', 'पते')} footer={q.data?.length ? <Button label={t('Add an address', 'पता जोड़ें')} onPress={add} /> : undefined}>
      <Load q={q}>{(d) => d.length ? <View className="gap-3">{d.map((a) => (
        <Panel key={a.id} className="gap-1">
          <View className="flex-row items-center gap-2"><T v="strong">{placeName(a.label)}</T>{a.is_default ? <Tag tone="good" label={t('Main', 'मुख्य')} /> : null}{!a.zone ? <Tag tone="bad" label={t('No delivery here yet', 'यहाँ डिलीवरी नहीं')} /> : null}</View>
          <T>{a.contact_name}, {phone(a.contact_phone)}</T><T className="text-ink-mid">{a.house}, {a.street_area}, {a.landmark}, {a.pincode}</T>
          <View className="flex-row gap-6"><LinkText label={t('Edit', 'बदलें')} onPress={() => router.push(`/address-form?id=${a.id}`)} /><LinkText label={t('Delete', 'हटाएं')} onPress={() => run(async () => { await api(`/addresses/${a.id}`, { method: 'DELETE' }); await qc.invalidateQueries(); })} /></View>
        </Panel>))}</View> : <Empty title={t('No address saved', 'कोई पता सहेजा नहीं')} body={t('Add where the puja will be. It can be a home, a temple or a hall.', 'जहाँ पूजा होगी वहाँ का पता जोड़ें। घर, मंदिर या हॉल, कुछ भी।')} action={{ label: t('Add an address', 'पता जोड़ें'), go: add }} />}</Load>
    </Screen>
  );
}

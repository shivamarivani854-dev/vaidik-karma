import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { PanditHead } from '@/features/pandits';
import { useConfig, useGet, useT } from '@/lib/hooks';
import type { PanditPublic, Puja } from '@/lib/types';
import { Chip, Empty, Load, Screen, T } from '@/ui/kit';

export default function Pandits() {
  const { t, n } = useT();
  const zones = useConfig()?.zones ?? [];
  const pujas = useGet<Puja[]>('/pujas', { stale: 60_000 }).data ?? [];
  const [zone, setZone] = useState<number | null>(null);
  const [puja, setPuja] = useState<string | null>(null);
  const q = useGet<PanditPublic[]>(`/pandits?${zone ? `zone=${zone}&` : ''}${puja ? `puja=${puja}` : ''}`);
  const strip = (kids: React.ReactNode) => <ScrollView horizontal showsHorizontalScrollIndicator={false} className="-mx-4" contentContainerStyle={{ gap: 8, paddingHorizontal: 16 }}>{kids}</ScrollView>;
  return (
    <Screen title={t('Find a Pandit', 'पंडित जी खोजें')}>
      <View className="gap-2"><T v="strong">{t('Your area', 'आपका इलाका')}</T>{strip(zones.map((z) => <Chip key={z.id} label={n(z)} on={zone === z.id} onPress={() => setZone(zone === z.id ? null : z.id)} />))}</View>
      <View className="gap-2"><T v="strong">{t('Puja', 'पूजा')}</T>{strip(pujas.map((p) => <Chip key={p.slug} label={n(p)} on={puja === p.slug} onPress={() => setPuja(puja === p.slug ? null : p.slug)} />))}</View>
      <Load q={q}>{(d) => d.length ? <View className="gap-3">{d.map((p) => <Pressable key={p.id} accessibilityRole="button" onPress={() => router.push(`/pandits/${p.id}`)} className="rounded-lg border border-line bg-paper p-4 active:bg-paan-soft"><PanditHead p={p} /></Pressable>)}</View>
        : <Empty art="idol" title={t('No Pandit matches yet', 'अभी कोई पंडित जी नहीं मिले')} body={t('Tell us the date and we will find one.', 'तारीख बताएं, हम खोज देंगे।')} action={{ label: t('Ask us to find one', 'हमसे खोजने को कहें'), go: () => router.push('/book') }} />}</Load>
    </Screen>
  );
}

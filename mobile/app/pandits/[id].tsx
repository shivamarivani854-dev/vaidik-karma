import { router, useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';
import { PanditHead } from '@/features/pandits';
import { useGet, useT } from '@/lib/hooks';
import type { PanditPublic } from '@/lib/types';
import { Button, Load, Panel, Row, Screen, Section, T } from '@/ui/kit';

export default function PanditPage() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t, n } = useT();
  const q = useGet<PanditPublic>(`/pandits/${id}`);
  return (
    <Screen title={q.data?.name ?? ''} footer={q.data ? <Button label={t('Request this Pandit', 'इन पंडित जी को बुलाएं')} onPress={() => router.push(`/book?pandit=${id}`)} /> : undefined}>
      <Load q={q}>{(p) => (
        <View className="gap-6">
          <PanditHead p={p} big />
          {p.bio ? <T>{p.bio}</T> : null}
          <Section title={t('Pujas performed', 'कौन सी पूजा कराते हैं')}><Panel className="py-1">{p.pujas.map((x, i) => <Row key={x.slug} art={x.art} title={n(x)} last={i === p.pujas.length - 1} />)}</Panel></Section>
          <Section title={t('Areas', 'इलाके')}><T>{p.zones.map((z) => n(z)).join(', ')}</T></Section>
          <T v="small">{t('We checked this Pandit’s identity and references. You settle the dakshina directly.', 'हमने इनकी पहचान और संदर्भ जाँचे हैं। दक्षिणा आप सीधे तय करते हैं।')}</T>
        </View>)}</Load>
    </Screen>
  );
}

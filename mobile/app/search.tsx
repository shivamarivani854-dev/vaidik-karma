import { useDeferredValue, useState } from 'react';
import { View } from 'react-native';
import { CartButton, Grid } from '@/features/shop';
import { useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Product } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Chip, Empty, Field, Load, Screen, T } from '@/ui/kit';
import { router } from 'expo-router';

export default function Search() {
  const { t } = useT();
  const { recent, set, mode } = useSession();
  const [q, setQ] = useState('');
  const term = useDeferredValue(q.trim());
  const res = useGet<{ items: Product[]; close_match?: boolean }>(term.length > 1 ? `/products?limit=30&q=${encodeURIComponent(term)}` : null);
  const remember = () => term.length > 1 && set({ recent: [term, ...recent.filter((r) => r !== term)].slice(0, 6) });
  const tips = recent.length ? recent : ['घी', 'kalash', 'mauli', 'नारियल', 'agarbatti', 'havan'];
  return (
    <Screen title={t('Search', 'खोजें')} right={<CartButton tint={mode === 'pandit' ? colors.ink.DEFAULT : colors.paper} />}>
      <Field label={t('What do you need?', 'क्या चाहिए?')} value={q} onChangeText={setQ} autoFocus returnKeyType="search" onSubmitEditing={remember} onEndEditing={remember} hint={t('Hindi, English or Hinglish, any spelling.', 'हिंदी, English या Hinglish, कोई भी वर्तनी।')} />
      {term.length > 1 ? (
        <Load q={res}>{(d) => d.items.length ? <View className="gap-3">{d.close_match ? <T>{t(`Nothing is spelled “${term}”. Did you mean one of these?`, `“${term}” नहीं मिला। क्या आप इनमें से कुछ खोज रहे हैं?`)}</T> : null}<Grid items={d.items} /></View> : <Empty art="list" title={t('Nothing found', 'कुछ नहीं मिला')} body={t('Send us a photo of your list and we will find it for you.', 'अपनी सूची की फोटो भेजें, हम ढूँढकर देंगे।')} action={{ label: t('Send a list', 'सूची भेजें'), go: () => router.push('/upload/new') }} />}</Load>
      ) : (
        <View className="gap-2"><T v="strong">{recent.length ? t('Searched before', 'पहले खोजा') : t('People often search', 'लोग अक्सर खोजते हैं')}</T><View className="flex-row flex-wrap gap-2">{tips.map((x) => <Chip key={x} label={x} onPress={() => setQ(x)} />)}</View></View>
      )}
    </Screen>
  );
}

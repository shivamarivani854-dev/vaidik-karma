import { router } from 'expo-router';
import { Search } from 'lucide-react-native';
import { useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Category, Product } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Chip, Load, Screen } from '@/ui/kit';
import { CartButton, Grid } from './shop';

/** The shop. Customers and Pandits use the same one; Pandits can pay with points at checkout. */
export function Shopfront({ start, back }: { start?: string; back?: boolean }) {
  const { t, n } = useT();
  const pandit = useSession((s) => s.mode === 'pandit');
  const tint = pandit ? colors.ink.DEFAULT : colors.paper;
  const [cat, setCat] = useState<string | null>(start ?? null);
  const [seen, setSeen] = useState(start);
  if (start !== seen) { setSeen(start); setCat(start ?? null); }
  const cats = useGet<Category[]>('/categories', { stale: 300_000 }).data ?? [];
  const q = useGet<{ items: Product[] }>(`/products?limit=40${cat ? `&category=${cat}` : ''}`);
  return (
    <Screen title={t('Shop', 'दुकान')} back={!!back} right={<><Pressable accessibilityRole="button" accessibilityLabel={t('Search', 'खोजें')} onPress={() => router.push('/search')} className="h-12 w-12 items-center justify-center"><Search size={24} color={tint} /></Pressable><CartButton tint={tint} /></>}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} className="-mx-4" contentContainerStyle={{ gap: 8, paddingHorizontal: 16 }}>
        <Chip label={t('All', 'सभी')} on={!cat} onPress={() => setCat(null)} />
        {cats.map((c) => <Chip key={c.slug} label={n(c)} on={cat === c.slug} onPress={() => setCat(c.slug)} />)}
      </ScrollView>
      <Load q={q}>{(d) => <View><Grid items={d.items} /></View>}</Load>
    </Screen>
  );
}

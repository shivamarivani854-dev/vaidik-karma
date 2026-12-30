import { router } from 'expo-router';
import { Search } from 'lucide-react-native';
import { useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { useGet, usePages, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Category, Product, Shelf } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Chip, Load, More, Screen, Section, T } from '@/ui/kit';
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
  const shelves = useGet<Shelf[]>(cat ? null : '/shelves');
  const one = usePages<Product>(cat ? `/products?limit=20&category=${cat}` : null);
  return (
    // A new key per category, so it opens at the top and not where the last one was scrolled to.
    <Screen key={cat ?? 'all'} title={t('Shop', 'दुकान')} back={!!back} right={<CartButton tint={tint} />}>
      <Pressable accessibilityRole="search" accessibilityLabel={t('Search samagri', 'सामग्री खोजें')} onPress={() => router.push('/search')} className="min-h-[48px] flex-row items-center gap-3 rounded-lg border border-[#9DB0A6] bg-paper px-3.5">
        <Search size={20} color={colors.ink.mid} /><T className="text-ink-mid">{t('Search ghee, roli, नारियल', 'घी, roli, नारियल खोजें')}</T>
      </Pressable>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} className="-mx-4" contentContainerStyle={{ gap: 8, paddingHorizontal: 16 }}>
        <Chip label={t('All', 'सभी')} on={!cat} onPress={() => setCat(null)} />
        {[...cats].sort((a, b) => Number(b.slug === start) - Number(a.slug === start)).map((c) => <Chip key={c.slug} label={n(c)} on={cat === c.slug} onPress={() => setCat(c.slug)} />)}
      </ScrollView>
      {cat ? <Load q={one}>{(d) => <View className="gap-4"><Grid items={d} /><More q={one} /></View>}</Load> : (
        <Load q={shelves}>
          {(d) => <View className="gap-8">{d.map((s) => <Section key={s.slug} title={n(s)} action={s.count > s.products.length ? { label: t(`See all ${s.count}`, `सभी ${s.count} देखें`), go: () => setCat(s.slug) } : undefined}><Grid items={s.products} /></Section>)}</View>}
        </Load>
      )}
    </Screen>
  );
}

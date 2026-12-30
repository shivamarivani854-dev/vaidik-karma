import { PropsWithChildren, ReactNode } from 'react';
import { Image, Pressable, View } from 'react-native';
import { useT } from '@/lib/hooks';
import { money } from '@/lib/format';
import type { Line, Product, Variant } from '@/lib/types';
import { Art } from '@/ui/art';
import { Stepper, T, Tag } from '@/ui/kit';

/**
 * The parcha: a samagri list the way a Pandit writes one, on ruled paper with a red margin.
 * Every list in the app uses it: kits, shared lists, the cart, quotes and orders.
 */
export function Parcha({ title, sub, children, foot }: PropsWithChildren<{ title?: string; sub?: string; foot?: ReactNode }>) {
  return (
    <View className="overflow-hidden rounded border border-line bg-paper">
      <View pointerEvents="none" className="absolute bottom-0 top-0 w-[4px] border-x border-kumkum/50" style={{ left: 62 }} />
      {title ? (
        <View className="border-b border-[#BFD3DE] py-3 pl-[78px] pr-4">
          <T v="title">{title}</T>
          {sub ? <T v="small">{sub}</T> : null}
        </View>
      ) : null}
      {children}
      {foot ? <View className="py-3 pl-[78px] pr-4">{foot}</View> : null}
    </View>
  );
}

export function Picture({ p, size = 44 }: { p: { art: string | null; image?: string | null }; size?: number }) {
  return p.image ? <Image source={{ uri: p.image }} style={{ width: size, height: size, borderRadius: 4 }} /> : <Art name={p.art} size={size} />;
}

export function ParchaRow({ art, image, name, sub, right, below, dim, onPress }: { art: string | null; image?: string | null; name: string; sub?: ReactNode; right?: ReactNode; below?: ReactNode; dim?: boolean; onPress?: () => void }) {
  return (
    <View className="flex-row border-b border-[#D9E5EB]">
      <View className={`w-[62px] items-center justify-center py-2 ${dim ? 'opacity-35' : ''}`}><Picture p={{ art, image }} size={38} /></View>
      <View className="flex-1 justify-center gap-1 py-2.5 pl-4 pr-3">
        <View className="flex-row items-center gap-2">
          <Pressable disabled={!onPress} accessibilityRole={onPress ? 'button' : undefined} onPress={onPress} className={`min-h-[44px] flex-1 justify-center ${dim ? 'opacity-50' : ''}`}>
            <T v="strong" className={dim ? 'line-through' : ''}>{name}</T>
            {typeof sub === 'string' ? <T v="small">{sub}</T> : sub}
          </Pressable>
          {right}
        </View>
        {below}
      </View>
    </View>
  );
}

export const variantOf = (l: { product: Product; variant_id: string }): Variant => l.product.variants.find((v) => v.id === l.variant_id) ?? l.product.variants[0];
export const lineTotal = (l: Line) => (variantOf(l)?.price_paise ?? 0) * l.qty;

/** One line that can be changed: quantity with the stepper, size by tapping the name. */
export function EditRow({ line, onQty, onSize }: { line: Line; onQty: (n: number) => void; onSize?: () => void }) {
  const { t, n } = useT();
  const v = variantOf(line);
  const short = v.sellable < line.qty;
  return (
    <ParchaRow art={line.product.art} image={line.product.image} name={n(line.product)} dim={line.qty === 0} onPress={onSize}
      sub={
        <View className="flex-row flex-wrap items-center gap-x-2">
          <T v="small">{n(v, 'label')}</T>
          <T v="small" className="font-semi text-ink">{money(v.price_paise)}</T>
          {line.product.variants.length > 1 && onSize ? <T v="small" className="font-semi text-paan underline">{t('Change size', 'साइज़ बदलें')}</T> : null}
          {short && line.qty > 0 ? <Tag tone="bad" label={v.sellable ? t(`Only ${v.sellable} left`, `केवल ${v.sellable} बचे`) : t('Not available today', 'आज उपलब्ध नहीं')} /> : null}
        </View>
      }
      right={line.qty === 0
        ? <Pressable accessibilityRole="button" onPress={() => onQty(1)} className="min-h-[44px] justify-center rounded-lg border border-paan px-4 active:bg-paan-soft"><T className="font-semi text-paan">{t('Add', 'जोड़ें')}</T></Pressable>
        : <Stepper qty={line.qty} max={Math.max(v.sellable, 1)} onChange={onQty} label={n(line.product)} />} />
  );
}

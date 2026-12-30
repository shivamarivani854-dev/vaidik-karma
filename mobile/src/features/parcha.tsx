import { ChevronDown, ChevronUp } from 'lucide-react-native';
import { PropsWithChildren, ReactNode, useState } from 'react';
import { Image, Pressable, View } from 'react-native';
import { useT } from '@/lib/hooks';
import { money } from '@/lib/format';
import type { Line, Product, Variant } from '@/lib/types';
import { colors } from '@/theme/tokens';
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

export function ParchaRow({ art, image, name, sub, right, below, dim, onPress, hint }: { hint?: string; art: string | null; image?: string | null; name: string; sub?: ReactNode; right?: ReactNode; below?: ReactNode; dim?: boolean; onPress?: () => void }) {
  return (
    <View className="flex-row border-b border-[#D9E5EB]">
      <View className={`w-[62px] items-center justify-center py-2 ${dim ? 'opacity-35' : ''}`}><Picture p={{ art, image }} size={38} /></View>
      <View className="flex-1 justify-center gap-1 py-1.5 pl-4 pr-3">
        <View className="flex-row items-center gap-2">
          <Pressable disabled={!onPress} accessibilityRole={onPress ? 'button' : undefined} accessibilityHint={hint} onPress={onPress} className={`min-h-[44px] flex-1 justify-center ${dim ? 'opacity-50' : ''}`}>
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
    <ParchaRow art={line.product.art} image={line.product.image} name={n(line.product)} dim={line.qty === 0} onPress={onSize} hint={onSize ? t('Change size', 'साइज़ बदलें') : undefined}
      sub={
        <View className="flex-row flex-wrap items-center gap-x-2">
          <T v="small" className="font-semi text-ink">{money(v.price_paise)}</T>
          {onSize ? <View className="shrink flex-row items-center gap-0.5"><T v="small" className="shrink font-semi text-paan underline">{n(v, 'label')}</T><ChevronDown size={16} color={colors.paan.DEFAULT} /></View> : <T v="small">{n(v, 'label')}</T>}
          {short && line.qty > 0 ? <Tag tone="bad" label={v.sellable ? t(`Only ${v.sellable} left`, `केवल ${v.sellable} बचे`) : t('Not available today', 'आज उपलब्ध नहीं')} /> : null}
        </View>
      }
      right={line.qty === 0
        ? <Pressable accessibilityRole="button" onPress={() => onQty(1)} className="min-h-[44px] justify-center rounded-lg border border-paan px-4 active:bg-paan-soft"><T className="font-semi text-paan">{t('Add', 'जोड़ें')}</T></Pressable>
        : <Stepper qty={line.qty} max={Math.max(v.sellable, 1)} onChange={onQty} label={n(line.product)} />} />
  );
}

/** Shows the first few lines of a long list, with one tap for the rest. Short lists are shown whole. */
export function Folded<X>({ items, render, show = 4 }: { items: X[]; render: (x: X) => ReactNode; show?: number }) {
  const { t } = useT();
  const [open, setOpen] = useState(false);
  const long = items.length > show + 2;
  const rest = items.length - show;
  return (
    <>
      {(long && !open ? items.slice(0, show) : items).map(render)}
      {long ? (
        <Pressable accessibilityRole="button" accessibilityState={{ expanded: open }} onPress={() => setOpen(!open)} className="min-h-[52px] flex-row items-center gap-2 border-b border-[#D9E5EB] pl-[78px] pr-4 active:bg-paan-wash">
          <T v="strong" className="flex-1 text-paan">{open ? t('Show fewer', 'कम दिखाएं') : t(`See and change ${rest} more`, `और ${rest} सामग्री देखें या बदलें`)}</T>
          {open ? <ChevronUp size={22} color={colors.paan.DEFAULT} /> : <ChevronDown size={22} color={colors.paan.DEFAULT} />}
        </Pressable>
      ) : null}
    </>
  );
}

/** A heading inside a list, with what that part costs. */
export function ParchaHead({ title, right }: { title: string; right?: string }) {
  return <View className="flex-row justify-between gap-3 border-b border-[#D9E5EB] bg-paan-wash py-2 pl-[78px] pr-4"><T v="small" className="shrink font-semi text-ink">{title}</T>{right ? <T v="small">{right}</T> : null}</View>;
}

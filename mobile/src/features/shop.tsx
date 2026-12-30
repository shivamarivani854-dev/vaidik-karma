import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { api } from '@/lib/api';
import { useCart, useRun, useSetCart, useT, useToast } from '@/lib/hooks';
import { money } from '@/lib/format';
import { Pending, useSession } from '@/lib/session';
import type { Cart, Product } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Stepper, T } from '@/ui/kit';
import { SizeSheet } from './editor';
import { Picture } from './parcha';
import { ShoppingBag } from 'lucide-react-native';

/** Sends a change to the cart. A guest is asked to log in first, and the change then runs by itself. */
export function useCartAction() {
  const { busy, run } = useRun();
  const setCart = useSetCart();
  const act = async (p: Pending) => {
    const s = useSession.getState();
    if (!s.token) {
      s.set({ pending: p });
      router.push('/login');
      return undefined;
    }
    return run(async () => {
      const c = await api<Cart>(p.path, { method: p.method, body: p.body });
      setCart(c);
      return c;
    });
  };
  return { busy, act };
}

export function useQty() {
  const cart = useCart().data;
  const { act, busy } = useCartAction();
  const show = useToast((s) => s.show);
  const { t } = useT();
  const qtyOf = (variantId: string) => cart?.items.find((i) => i.variant_id === variantId)?.qty ?? 0;
  const setQty = async (variantId: string, qty: number, then = '/cart') => {
    const first = qtyOf(variantId) === 0 && qty > 0;
    const c = await act({ path: '/cart/items', method: 'PUT', body: { items: [{ variant_id: variantId, qty }] }, then });
    if (c && first) show(t('Added to cart', 'कार्ट में जुड़ गया'));
  };
  return { cart, qtyOf, setQty, busy };
}

export function CartButton({ tint = colors.paper }: { tint?: string }) {
  const cart = useCart().data;
  const { t } = useT();
  const count = cart?.items.length ?? 0;
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={t(`Cart, ${count} items`, `कार्ट, ${count} सामग्री`)} onPress={() => router.push('/cart')} className="h-12 w-12 items-center justify-center active:opacity-60">
      <ShoppingBag size={24} color={tint} />
      {count > 0 ? <View className="absolute right-0.5 top-0.5 h-5 min-w-[20px] items-center justify-center rounded-full bg-kumkum px-1"><T className="font-bold text-[12px] leading-[17px] text-white">{count}</T></View> : null}
    </Pressable>
  );
}

export function ProductCard({ p }: { p: Product }) {
  const { t, n } = useT();
  const { qtyOf, setQty, cart } = useQty();
  const [open, setOpen] = useState(false);
  const inCart = cart?.items.find((i) => i.product.id === p.id);
  const v = p.variants.find((x) => x.id === inCart?.variant_id) ?? p.variants[0];
  const qty = qtyOf(v.id);
  const any = p.variants.some((x) => x.sellable > 0);
  return (
    <View className="flex-1 rounded-lg border border-line bg-paper">
      <Pressable accessibilityRole="button" accessibilityLabel={n(p)} onPress={() => router.push(`/product/${p.id}`)} className="gap-1 p-3 pb-2 active:opacity-70">
        <View className="h-[92px] items-center justify-center"><Picture p={p} size={74} /></View>
        <T v="strong" numberOfLines={2} className="min-h-[48px]">{n(p)}</T>
        <T v="small">{n(v, 'label')}</T>
        <View className="flex-row items-baseline gap-2"><T v="price">{money(v.price_paise)}</T>{v.mrp_paise > v.price_paise ? <T v="small" className="line-through">{money(v.mrp_paise)}</T> : null}</View>
      </Pressable>
      <View className="mt-auto p-3 pt-0">
        {qty > 0 ? <View className="items-center"><Stepper qty={qty} max={v.sellable} label={n(p)} onChange={(x) => setQty(v.id, x)} /></View> : (
          <Pressable accessibilityRole="button" accessibilityLabel={`${t('Add', 'जोड़ें')} ${n(p)}`} disabled={!any} onPress={() => (p.variants.length > 1 ? setOpen(true) : setQty(v.id, 1))} className={`min-h-[44px] items-center justify-center rounded-lg border ${any ? 'border-paan active:bg-paan-soft' : 'border-line'}`}>
            <T className={`font-semi ${any ? 'text-paan' : 'text-ink-faint'}`}>{any ? t('Add', 'जोड़ें') : t('Not available', 'उपलब्ध नहीं')}</T>
          </Pressable>
        )}
      </View>
      <SizeSheet product={open ? p : null} onClose={() => setOpen(false)} onPick={(id) => setQty(id, qtyOf(id) + 1)} />
    </View>
  );
}

export function Grid({ items }: { items: Product[] }) {
  const rows: Product[][] = [];
  for (let i = 0; i < items.length; i += 2) rows.push(items.slice(i, i + 2));
  return <View className="gap-3">{rows.map((r) => <View key={r[0].id} className="flex-row gap-3">{r.map((p) => <ProductCard key={p.id} p={p} />)}{r.length < 2 ? <View className="flex-1" /> : null}</View>)}</View>;
}

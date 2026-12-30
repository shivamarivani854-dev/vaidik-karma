import { Plus } from 'lucide-react-native';
import { useDeferredValue, useState } from 'react';
import { Pressable, View } from 'react-native';
import { useGet, useT } from '@/lib/hooks';
import { money } from '@/lib/format';
import type { Category, Line, Product } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Button, Choice, Field, Load, Row, Sheet, T } from '@/ui/kit';
import { EditRow, lineTotal, Parcha, ParchaHead, variantOf } from './parcha';

/** Choose a size. Used from kits, lists, the cart and product cards. */
export function SizeSheet({ product, value, onPick, onClose }: { product: Product | null; value?: string; onPick: (variantId: string) => void; onClose: () => void }) {
  const { t, n } = useT();
  return (
    <Sheet open={!!product} onClose={onClose} title={product ? n(product) : ''}>
      {product?.variants.map((v) => (
        <Choice key={v.id} label={n(v, 'label')} sub={v.sellable ? undefined : t('Not available today', 'आज उपलब्ध नहीं')} disabled={!v.sellable} on={v.id === value} onPress={() => { onPick(v.id); onClose(); }}
          right={<View className="items-end"><T v="price">{money(v.price_paise)}</T>{v.mrp_paise > v.price_paise ? <T v="small" className="line-through">{money(v.mrp_paise)}</T> : null}</View>} />
      ))}
    </Sheet>
  );
}

export function AddItemSheet({ open, onClose, onAdd }: { open: boolean; onClose: () => void; onAdd: (p: Product) => void }) {
  const { t, n } = useT();
  const [q, setQ] = useState('');
  const term = useDeferredValue(q.trim());
  const res = useGet<{ items: Product[] }>(open ? `/products?limit=30&q=${encodeURIComponent(term)}` : null);
  return (
    <Sheet open={open} onClose={onClose} title={t('Add an item', 'सामग्री जोड़ें')}>
      <Field label={t('Search', 'खोजें')} value={q} onChangeText={setQ} placeholder={t('ghee, roli, नारियल', 'घी, roli, नारियल')} autoFocus />
      <Load q={res}>
        {(d) => d.items.length ? (
          <View>{d.items.map((p) => <Row key={p.id} art={p.art} title={n(p)} sub={`${n(p.variants[0], 'label')}, ${money(p.variants[0].price_paise)}`} onPress={() => { onAdd(p); onClose(); }} right={<Plus size={22} color={colors.paan.DEFAULT} />} />)}</View>
        ) : <T className="py-6 text-center text-ink-mid">{t('Nothing matches. Try another spelling.', 'कुछ नहीं मिला। दूसरी वर्तनी आज़माएं।')}</T>}
      </Load>
    </Sheet>
  );
}

/** An editable samagri list. Kits, shared lists and the Pandit's list builder all use this. */
export function ListEditor({ lines, onChange, title, sub }: { lines: Line[]; onChange: (l: Line[]) => void; title?: string; sub?: string }) {
  const { t, n } = useT();
  const cats = useGet<Category[]>('/categories', { stale: 300_000 }).data ?? [];
  const [size, setSize] = useState<number | null>(null);
  const [adding, setAdding] = useState(false);
  // Long lists are split by shelf, so "do I have this?" can be answered a few items at a time.
  const shelves = lines.length > 8 ? [...cats.map((c) => c.slug), null] : [null];
  const shelfOf = (l: Line) => (cats.some((c) => c.slug === l.product.category) ? l.product.category : null);
  const patch = (i: number, p: Partial<Line>) => onChange(lines.map((l, k) => (k === i ? { ...l, ...p } : l)));
  return (
    <>
      <Parcha title={title} sub={sub} foot={
        <Pressable accessibilityRole="button" onPress={() => setAdding(true)} className="min-h-[44px] flex-row items-center gap-2 active:opacity-60">
          <Plus size={20} color={colors.paan.DEFAULT} /><T v="strong" className="text-paan">{t('Add another item', 'और सामग्री जोड़ें')}</T>
        </Pressable>
      }>
        {shelves.map((s) => {
          const rows = lines.map((l, i) => ({ l, i })).filter(({ l }) => shelves.length === 1 || shelfOf(l) === s);
          if (!rows.length) return null;
          const cat = cats.find((c) => c.slug === s);
          return (
            <View key={s ?? 'rest'}>
              {shelves.length > 1 ? <ParchaHead title={cat ? n(cat) : t('Other items', 'अन्य सामग्री')} right={money(rows.reduce((x, { l }) => x + lineTotal(l), 0))} /> : null}
              {rows.map(({ l, i }) => <EditRow key={l.product.id} line={l} onQty={(qty) => patch(i, { qty })} onSize={l.product.variants.length > 1 ? () => setSize(i) : undefined} />)}
            </View>
          );
        })}
      </Parcha>
      <SizeSheet product={size === null ? null : lines[size].product} value={size === null ? undefined : lines[size].variant_id} onClose={() => setSize(null)} onPick={(variant_id) => size !== null && patch(size, { variant_id })} />
      <AddItemSheet open={adding} onClose={() => setAdding(false)} onAdd={(product) => {
        const i = lines.findIndex((l) => l.product.id === product.id);
        if (i >= 0) patch(i, { qty: lines[i].qty + 1 });
        else onChange([...lines, { product, variant_id: (product.variants.find((v) => v.sellable > 0) ?? product.variants[0]).id, qty: 1 }]);
      }} />
    </>
  );
}

export const totals = (lines: Line[]) => ({ paise: lines.reduce((s, l) => s + variantOf(l).price_paise * l.qty, 0), count: lines.filter((l) => l.qty > 0).length });
export const payload = (lines: Line[]) => lines.filter((l) => l.qty > 0).map((l) => ({ variant_id: l.variant_id, qty: l.qty }));

export function TotalBar({ paise, label, action, onPress, busy, disabled, note }: { paise: number; label: string; action: string; onPress: () => void; busy?: boolean; disabled?: boolean; note?: string }) {
  return (
    <View className="flex-row items-center gap-4">
      <View className="shrink"><T v="price" className="text-[20px]">{money(paise)}</T><T v="small">{label}</T></View>
      <View className="flex-1"><Button label={action} onPress={onPress} busy={busy} disabled={disabled} />{note ? <T v="small" className="mt-1 text-center">{note}</T> : null}</View>
    </View>
  );
}

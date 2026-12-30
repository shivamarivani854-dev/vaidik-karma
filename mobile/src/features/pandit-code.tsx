import { BadgeCheck } from 'lucide-react-native';
import { useState } from 'react';
import { View } from 'react-native';
import { api } from '@/lib/api';
import { useConfig, useRun, useSetCart, useT } from '@/lib/hooks';
import { money, percent } from '@/lib/format';
import type { Cart } from '@/lib/types';
import { colors } from '@/theme/tokens';
import { Button, Field, LinkText, Panel, T } from '@/ui/kit';

/** Pandit ji's code. Typed codes, list links and the last Pandit used all show up here. */
export function PanditCode({ pandit, onChange }: { pandit: { name: string; area: string | null; verified: boolean; source: string } | null; onChange?: () => void }) {
  const { t } = useT();
  const { busy, run } = useRun();
  const setCart = useSetCart();
  const rules = useConfig()?.rules;
  const [code, setCode] = useState('');
  const [err, setErr] = useState<string | null>(null);
  const save = (work: () => Promise<Cart>) => run(async () => { setCart(await work()); setCode(''); setErr(null); onChange?.(); }, (e) => { setErr(e.message); return true; });
  if (pandit) {
    return (
      <Panel>
        <View className="flex-row items-center gap-3">
          <View className="flex-1">
            <View className="flex-row items-center gap-1.5"><T v="strong" className="shrink">{pandit.name}</T>{pandit.verified ? <BadgeCheck size={18} color={colors.paan.DEFAULT} accessibilityLabel={t('Verified', 'सत्यापित')} /> : null}</View>
            <T v="small">{pandit.source === 'remembered' ? t('Your Pandit from last time. ', 'पिछली बार वाले पंडित जी। ') : ''}{pandit.area}</T>
          </View>
          <LinkText label={t('Remove', 'हटाएं')} onPress={() => save(() => api<Cart>('/cart/pandit', { method: 'DELETE' }))} />
        </View>
      </Panel>
    );
  }
  return (
    <Panel className="gap-3">
      <Field label={t("Pandit ji's code or mobile number", 'पंडित जी का कोड या मोबाइल नंबर')} value={code} error={err} autoCapitalize="characters" autoCorrect={false} onChangeText={(v) => { setCode(v); setErr(null); }}
        hint={rules ? t(`You save ${percent(rules.discount_rate_bp)} on most items, up to ${money(rules.discount_cap_paise)}, on orders from ${money(rules.discount_min_order_paise)}.`, `${money(rules.discount_min_order_paise)} से ऊपर के ऑर्डर पर ज़्यादातर सामग्री में ${percent(rules.discount_rate_bp)} छूट, ${money(rules.discount_cap_paise)} तक।`) : undefined} />
      <Button small v="line" label={t('Use this code', 'यह कोड लगाएं')} disabled={code.trim().length < 4} busy={busy} onPress={() => save(() => api<Cart>('/cart/pandit', { method: 'POST', body: { code } }))} />
    </Panel>
  );
}

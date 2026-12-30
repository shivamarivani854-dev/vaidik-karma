import { ComponentRef, useEffect, useRef } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { addDays, clock, dateKey, dayName, dayParts } from '@/lib/format';
import { useT } from '@/lib/hooks';
import { T } from '@/ui/kit';

/** A row of calendar leaves, like the tear-off calendar on the wall. */
export function DatePick({ value, onChange, days = 45, from = 0 }: { value: string | null; onChange: (key: string) => void; days?: number; from?: number }) {
  const { lang } = useT();
  const start = addDays(dateKey(), from);
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingVertical: 2 }}>
      {Array.from({ length: days }, (_, i) => addDays(start, i)).map((k) => {
        const p = dayParts(k, lang);
        const on = k === value;
        return (
          <Pressable key={k} accessibilityRole="button" accessibilityLabel={dayName(k, lang)} accessibilityState={{ selected: on }} onPress={() => onChange(k)} className={`w-[62px] overflow-hidden rounded border ${on ? 'border-paan' : 'border-line'}`}>
            <View className={`items-center py-0.5 ${on ? 'bg-paan' : 'bg-kumkum'}`}><T className="font-semi text-[13px] leading-[19px] text-white">{p.month}</T></View>
            <View className={`items-center pb-1.5 pt-0.5 ${on ? 'bg-paan-soft' : 'bg-paper'}`}><T className="font-bold text-[22px] leading-[31px]">{p.num}</T><T v="small" className="leading-[18px]">{p.day}</T></View>
          </Pressable>
        );
      })}
    </ScrollView>
  );
}

const TIMES = Array.from({ length: 35 }, (_, i) => [Math.floor(i / 2) + 5, (i % 2) * 30] as const);
export function TimePick({ value, onChange }: { value: string | null; onChange: (t: string) => void }) {
  const { lang } = useT();
  const strip = useRef<ComponentRef<typeof ScrollView>>(null);
  // Open at the chosen time, or at 8 in the morning.
  useEffect(() => {
    const i = TIMES.findIndex(([h, m]) => `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}` === (value ?? '08:00'));
    const id = setTimeout(() => strip.current?.scrollTo({ x: Math.max(0, i * 88 - 88), animated: false }), 50);
    return () => clearTimeout(id);
    // Only when it first appears, so the strip never jumps under a finger.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);
  return (
    <ScrollView ref={strip} horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingVertical: 2 }}>
      {TIMES.map(([h, m]) => {
        const k = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
        const on = k === value;
        return (
          <Pressable key={k} accessibilityRole="button" accessibilityState={{ selected: on }} onPress={() => onChange(k)} className={`min-h-[44px] justify-center rounded border px-3 ${on ? 'border-paan bg-paan' : 'border-line bg-paper'}`}>
            <T className={`font-medium text-[15px] ${on ? 'text-white' : ''}`}>{clock(h, m, lang)}</T>
          </Pressable>
        );
      })}
    </ScrollView>
  );
}

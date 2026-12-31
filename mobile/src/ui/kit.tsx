import { router } from 'expo-router';
import { ArrowLeft, Check, Minus, Plus, RefreshCw, Trash2, X } from 'lucide-react-native';
import { ComponentProps, ComponentRef, PropsWithChildren, ReactNode, Ref, useState } from 'react';
import { ActivityIndicator, KeyboardAvoidingView, Modal, Platform, Pressable, RefreshControl, ScrollView, Text, TextInput, TextProps, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ApiError } from '@/lib/api';
import { useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import { colors, fonts } from '@/theme/tokens';
import { Art } from './art';
import { Thread } from './thread';

/** Text styles. Puja names and page titles use Tiro; everything people read to act uses Mukta. */
const TEXT = {
  hero: 'font-display text-[30px] leading-[40px] text-ink',
  title: 'font-display text-[23px] leading-[32px] text-ink',
  head: 'font-semi text-[18px] leading-[26px] text-ink',
  strong: 'font-semi text-[16px] leading-[24px] text-ink',
  body: 'font-body text-[16px] leading-[24px] text-ink',
  small: 'font-body text-[14px] leading-[21px] text-ink-mid',
  price: 'font-bold text-[17px] leading-[24px] text-ink',
} as const;

export function T({ v = 'body', className = '', ...p }: TextProps & { v?: keyof typeof TEXT }) {
  return <Text {...p} className={`${TEXT[v]} ${className}`} accessibilityRole={p.accessibilityRole ?? (v === 'hero' || v === 'title' || v === 'head' ? 'header' : undefined)} />;
}

const BTN = {
  main: ['bg-paan active:bg-paan-deep', 'text-white', colors.paper],
  gold: ['bg-haldi active:bg-[#DDA00F]', 'text-ink', colors.ink.DEFAULT],
  line: ['border border-paan bg-paper active:bg-paan-soft', 'text-paan', colors.paan.DEFAULT],
  soft: ['bg-paan-soft active:bg-[#CADFD3]', 'text-paan', colors.paan.DEFAULT],
  danger: ['border border-kumkum bg-paper active:bg-kumkum-soft', 'text-kumkum', colors.kumkum.DEFAULT],
} as const;

type Icon = typeof Check;
export function Button({ label, onPress, v = 'main', busy, disabled, icon: I, small, className = '' }: { label: string; onPress?: () => void; v?: keyof typeof BTN; busy?: boolean; disabled?: boolean; icon?: Icon; small?: boolean; className?: string }) {
  const [box, text, tint] = BTN[v];
  const off = disabled || busy;
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label} accessibilityState={{ disabled: !!off, busy: !!busy }} disabled={off} onPress={onPress}
      className={`flex-row items-center justify-center gap-2 rounded-lg ${small ? 'min-h-[44px] px-4 py-1.5' : 'min-h-[52px] px-5 py-2'} ${box} ${off ? 'opacity-50' : ''} ${className}`}>
      {busy ? <ActivityIndicator color={tint} /> : I ? <I size={small ? 18 : 20} color={tint} /> : null}
      <Text className={`font-semi text-center ${small ? 'text-[15px] leading-[22px]' : 'text-[17px] leading-[25px]'} ${text} shrink`}>{label}</Text>
    </Pressable>
  );
}

export function LinkText({ label, onPress, className = '' }: { label: string; onPress: () => void; className?: string }) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} hitSlop={8} className={`min-h-[44px] min-w-[44px] justify-center active:opacity-60 ${className}`}>
      <Text className="font-semi text-[15px] leading-[22px] text-paan underline">{label}</Text>
    </Pressable>
  );
}

export function Bar({ title, right, back = true, sub }: { title: string; right?: ReactNode; back?: boolean; sub?: string }) {
  const { top } = useSafeAreaInsets();
  const { t } = useT();
  const pandit = useSession((s) => s.mode === 'pandit');
  const tint = pandit ? colors.ink.DEFAULT : colors.paper;
  return (
    <View>
      <View className={`${pandit ? 'bg-haldi' : 'bg-paan'} px-2 pb-2`} style={{ paddingTop: top + 6 }}>
        <View className="w-full max-w-[640px] flex-row items-center self-center">
          {back ? (
            <Pressable accessibilityRole="button" accessibilityLabel={t('Back', 'पीछे')} className="h-12 w-12 items-center justify-center active:opacity-60" onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))}>
              <ArrowLeft size={24} color={tint} />
            </Pressable>
          ) : <View className="w-3" />}
          <View className="min-h-[48px] flex-1 justify-center">
            <Text accessibilityRole="header" numberOfLines={1} className="font-semi text-[19px] leading-[27px]" style={{ color: tint }}>{title}</Text>
            {sub ? <Text numberOfLines={1} className="font-body text-[14px] leading-[20px]" style={{ color: tint }}>{sub}</Text> : null}
          </View>
          {right}
        </View>
      </View>
      <Thread />
    </View>
  );
}

/** A page: bar on top, scrolling middle, optional action pinned at the bottom. */
export function Screen({ title, sub, right, back, header, footer, children, refresh, scroller, pad = true, bg = 'bg-paan-wash' }: PropsWithChildren<{ scroller?: Ref<ComponentRef<typeof ScrollView>>; title?: string; sub?: string; right?: ReactNode; back?: boolean; header?: ReactNode; footer?: ReactNode; refresh?: { busy: boolean; go: () => void }; pad?: boolean; bg?: string }>) {
  const { bottom } = useSafeAreaInsets();
  return (
    // Android 15 and later draw the app behind the keyboard, so both systems need this or the footer button is covered.
    <KeyboardAvoidingView behavior="padding" className={`flex-1 ${bg}`}>
      {header ?? (title !== undefined ? <Bar title={title} sub={sub} right={right} back={back} /> : null)}
      <ScrollView ref={scroller} className="flex-1" keyboardShouldPersistTaps="handled" contentContainerStyle={{ paddingBottom: 28 + (footer ? 0 : bottom) }}
        refreshControl={refresh ? <RefreshControl refreshing={refresh.busy} onRefresh={refresh.go} tintColor={colors.paan.DEFAULT} colors={[colors.paan.DEFAULT]} /> : undefined}>
        <View className={`w-full max-w-[640px] self-center ${pad ? 'gap-5 px-4 pt-5' : ''}`}>{children}</View>
      </ScrollView>
      {footer ? (
        <View className="border-t border-line bg-paper px-4 pt-3" style={{ paddingBottom: bottom + 12 }}>
          <View className="w-full max-w-[608px] gap-2 self-center">{footer}</View>
        </View>
      ) : null}
    </KeyboardAvoidingView>
  );
}

export function Panel({ children, className = '' }: PropsWithChildren<{ className?: string }>) {
  return <View className={`rounded-lg border border-line bg-paper p-4 ${className}`}>{children}</View>;
}

export function Section({ title, action, children }: PropsWithChildren<{ title: string; action?: { label: string; go: () => void } }>) {
  return (
    <View className="gap-3">
      <View className="flex-row items-center justify-between">
        <T v="title" className="shrink">{title}</T>
        {action ? <LinkText label={action.label} onPress={action.go} /> : null}
      </View>
      {children}
    </View>
  );
}

export function Row({ title, sub, art, icon: I, onPress, right, last }: { title: string; sub?: string | null; art?: string | null; icon?: Icon; onPress?: () => void; right?: ReactNode; last?: boolean }) {
  return (
    <Pressable accessibilityRole={onPress ? 'button' : undefined} disabled={!onPress} onPress={onPress} className={`min-h-[60px] flex-row items-center gap-3 py-3 active:bg-paan-wash ${last ? '' : 'border-b border-line'}`}>
      {art ? <Art name={art} size={40} /> : I ? <I size={22} color={colors.paan.DEFAULT} /> : null}
      <View className="flex-1">
        <T v="strong">{title}</T>
        {sub ? <T v="small">{sub}</T> : null}
      </View>
      {right}
    </Pressable>
  );
}

export function Field({ label, hint, error, className = '', ...p }: ComponentProps<typeof TextInput> & { label: string; hint?: string; error?: string | null }) {
  const [on, setOn] = useState(false);
  return (
    <View className={`gap-1.5 ${className}`}>
      <T v="strong">{label}</T>
      <TextInput {...p} accessibilityLabel={label} accessibilityHint={hint} placeholderTextColor={colors.ink.faint} onFocus={() => setOn(true)} onBlur={() => setOn(false)}
        style={[{ fontFamily: fonts.body, fontSize: 17, color: colors.ink.DEFAULT, textAlignVertical: p.multiline ? 'top' : 'center', ...(Platform.OS === 'web' ? { outlineStyle: 'none' as never } : {}) }, p.style]}
        className={`rounded-lg border bg-paper px-3.5 ${p.multiline ? 'min-h-[96px] py-3' : 'min-h-[52px]'} ${error ? 'border-kumkum' : on ? 'border-paan' : 'border-[#9DB0A6]'}`} />
      {error ? <T v="small" className="text-kumkum" accessibilityLiveRegion="polite">{error}</T> : hint ? <T v="small">{hint}</T> : null}
    </View>
  );
}

export function Chip({ label, on, onPress, disabled, sub }: { label: string; on?: boolean; onPress: () => void; disabled?: boolean; sub?: string }) {
  return (
    <Pressable accessibilityRole="button" accessibilityState={{ selected: !!on, disabled: !!disabled }} disabled={disabled} onPress={onPress}
      className={`min-h-[44px] justify-center rounded-lg border px-3.5 py-1.5 ${on ? 'border-paan bg-paan' : disabled ? 'border-line bg-paan-wash' : 'border-[#9DB0A6] bg-paper active:bg-paan-soft'}`}>
      <Text className={`font-medium text-[15px] leading-[22px] ${on ? 'text-white' : disabled ? 'text-ink-faint line-through' : 'text-ink'}`}>{label}</Text>
      {sub ? <Text className={`font-body text-[13px] leading-[18px] ${on ? 'text-white' : 'text-ink-faint'}`}>{sub}</Text> : null}
    </Pressable>
  );
}

export function Choice({ label, sub, on, onPress, disabled, right }: { label: string; sub?: string; on: boolean; onPress: () => void; disabled?: boolean; right?: ReactNode }) {
  return (
    <Pressable accessibilityRole="radio" accessibilityState={{ checked: on, disabled: !!disabled }} disabled={disabled} onPress={onPress}
      className={`min-h-[56px] flex-row items-center gap-3 rounded-lg border bg-paper px-3.5 py-3 ${on ? 'border-2 border-paan' : 'border-line'} ${disabled ? 'opacity-55' : 'active:bg-paan-wash'}`}>
      <View className={`h-6 w-6 items-center justify-center rounded-full border-2 ${on ? 'border-paan bg-paan' : 'border-[#9DB0A6]'}`}>{on ? <Check size={14} color="#fff" strokeWidth={3} /> : null}</View>
      <View className="flex-1"><T v="strong">{label}</T>{sub ? <T v="small">{sub}</T> : null}</View>
      {right}
    </Pressable>
  );
}

export function Toggle({ label, sub, on, onPress }: { label: string; sub?: string; on: boolean; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="switch" accessibilityState={{ checked: on }} accessibilityLabel={label} onPress={onPress} className="min-h-[56px] flex-row items-center gap-3 py-2">
      <View className="flex-1"><T v="strong">{label}</T>{sub ? <T v="small">{sub}</T> : null}</View>
      <View className={`h-8 w-14 justify-center rounded-full px-1 ${on ? 'items-end bg-paan' : 'items-start bg-[#9DB0A6]'}`}><View className="h-6 w-6 rounded-full bg-white" /></View>
    </Pressable>
  );
}

export function Stepper({ qty, max = 99, onChange, label }: { qty: number; max?: number; onChange: (n: number) => void; label: string }) {
  const { t } = useT();
  const cell = 'h-11 w-11 items-center justify-center active:bg-paan-soft';
  return (
    <View className="flex-row items-center rounded-lg border border-paan bg-paper">
      <Pressable accessibilityRole="button" accessibilityLabel={`${label}: ${qty > 1 ? t('one less', 'एक कम') : t('remove', 'हटाएं')}`} className={cell} onPress={() => onChange(qty - 1)}>
        {qty > 1 ? <Minus size={18} color={colors.paan.DEFAULT} /> : <Trash2 size={17} color={colors.paan.DEFAULT} />}
      </Pressable>
      <T v="strong" className="min-w-[24px] text-center" accessibilityLabel={`${label}: ${qty}`}>{qty}</T>
      <Pressable accessibilityRole="button" accessibilityLabel={`${label}: ${t('one more', 'एक और')}`} disabled={qty >= max} className={`${cell} ${qty >= max ? 'opacity-30' : ''}`} onPress={() => onChange(qty + 1)}>
        <Plus size={18} color={colors.paan.DEFAULT} />
      </Pressable>
    </View>
  );
}

export function Note({ children, tone = 'info', action }: PropsWithChildren<{ tone?: 'info' | 'warn' | 'bad'; action?: { label: string; go: () => void } }>) {
  const c = { info: 'border-paan bg-paan-soft', warn: 'border-haldi bg-haldi-soft', bad: 'border-kumkum bg-kumkum-soft' }[tone];
  return (
    <View className={`rounded-lg border-l-4 px-3.5 py-3 ${c}`}>
      <T className="text-[15px] leading-[23px]">{children}</T>
      {action ? <LinkText label={action.label} onPress={action.go} /> : null}
    </View>
  );
}

export function Tag({ label, tone = 'plain' }: { label: string; tone?: 'plain' | 'good' | 'warn' | 'bad' }) {
  const c = { plain: ['bg-paan-wash', 'text-ink-mid'], good: ['bg-paan-soft', 'text-paan'], warn: ['bg-haldi-soft', 'text-haldi-deep'], bad: ['bg-kumkum-soft', 'text-kumkum'] }[tone];
  return <View className={`self-start rounded px-2 py-0.5 ${c[0]}`}><Text className={`font-semi text-[13px] leading-[19px] ${c[1]}`}>{label}</Text></View>;
}

export function Empty({ art = 'kalash', title, body, action }: { art?: string; title: string; body?: string; action?: { label: string; go: () => void } }) {
  return (
    <View className="items-center gap-2 px-6 py-12">
      <Art name={art} size={88} />
      <T v="title" className="mt-2 text-center">{title}</T>
      {body ? <T className="text-center text-ink-mid">{body}</T> : null}
      {action ? <Button className="mt-3" label={action.label} onPress={action.go} /> : null}
    </View>
  );
}

/** Loading, failed or ready: every page that reads from the backend uses this. */
export function Load<D>({ q, children }: { q: { data?: D; error: ApiError | null; isPending: boolean; refetch: () => void }; children: (d: D) => ReactNode }) {
  const { t } = useT();
  if (q.data !== undefined) return <>{children(q.data)}</>;
  if (q.error) {
    return (
      <View className="items-center gap-3 px-6 py-16">
        <T v="head" className="text-center">{q.error.status === 404 ? t('We could not find this', 'यह नहीं मिला') : t('This did not load', 'यह खुल नहीं पाया')}</T>
        <T className="text-center text-ink-mid">{q.error.message}</T>
        <Button v="line" icon={RefreshCw} label={t('Try again', 'फिर कोशिश करें')} onPress={() => q.refetch()} />
      </View>
    );
  }
  return <View className="items-center py-20" accessibilityLabel={t('Loading', 'खुल रहा है')}><ActivityIndicator size="large" color={colors.paan.DEFAULT} /></View>;
}

export function Sheet({ open, onClose, title, children }: PropsWithChildren<{ open: boolean; onClose: () => void; title: string }>) {
  const { bottom } = useSafeAreaInsets();
  const { t } = useT();
  return (
    <Modal visible={open} transparent animationType="slide" onRequestClose={onClose}>
      <KeyboardAvoidingView behavior="padding" className="flex-1">
      <Pressable className="flex-1 bg-black/50" onPress={onClose} accessibilityLabel={t('Close', 'बंद करें')} />
      <View className="max-h-[85%] w-full max-w-[640px] self-center rounded-t-2xl bg-paper px-4 pt-3" style={{ paddingBottom: bottom + 16 }}>
        <View className="flex-row items-center justify-between">
          <T v="head" className="flex-1">{title}</T>
          <Pressable accessibilityRole="button" accessibilityLabel={t('Close', 'बंद करें')} onPress={onClose} className="h-11 w-11 items-center justify-center"><X size={22} color={colors.ink.DEFAULT} /></Pressable>
        </View>
        <ScrollView keyboardShouldPersistTaps="handled"><View className="gap-3 pb-2 pt-1">{children}</View></ScrollView>
      </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

export function Toast() {
  const { msg, bad } = useToast();
  const { bottom } = useSafeAreaInsets();
  if (!msg) return null;
  return (
    <View pointerEvents="none" className="absolute inset-x-4 items-center" style={{ bottom: bottom + 92 }}>
      <View accessibilityLiveRegion="assertive" accessibilityRole="alert" className={`max-w-[560px] rounded-lg px-4 py-3 ${bad ? 'bg-kumkum' : 'bg-ink'}`}><Text className="font-medium text-[15px] leading-[22px] text-white">{msg}</Text></View>
    </View>
  );
}

export function Bill({ rows, total }: { rows: [string, string, ('good' | 'plain')?][]; total: [string, string] }) {
  return (
    <View className="gap-1.5">
      {rows.map(([a, b, tone]) => (
        <View key={a} className="flex-row justify-between gap-4"><T className={`shrink ${tone === 'good' ? 'text-paan' : ''}`}>{a}</T><T className={tone === 'good' ? 'font-semi text-paan' : ''}>{b}</T></View>
      ))}
      <View className="mt-1.5 flex-row justify-between border-t border-ink pt-2.5"><T v="head">{total[0]}</T><T v="head" className="font-bold">{total[1]}</T></View>
    </View>
  );
}

export function More({ q }: { q: { hasNextPage: boolean; isFetchingNextPage: boolean; fetchNextPage: () => void } }) {
  const { t } = useT();
  return q.hasNextPage ? <Button v="line" busy={q.isFetchingNextPage} label={t('Show more', 'और दिखाएं')} onPress={() => q.fetchNextPage()} /> : null;
}

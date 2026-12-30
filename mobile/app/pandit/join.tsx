import { useQueryClient } from '@tanstack/react-query';
import * as ImagePicker from 'expo-image-picker';
import { router } from 'expo-router';
import { Camera } from 'lucide-react-native';
import { useState } from 'react';
import { View } from 'react-native';
import { Face, LANGUAGES, useLangName } from '@/features/pandits';
import { api, toForm } from '@/lib/api';
import { useConfig, useGet, useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Puja, User } from '@/lib/types';
import { Art } from '@/ui/art';
import { Button, Chip, Field, Panel, Screen, Section, T, Toggle } from '@/ui/kit';

const TITLES = [['Pandit', 'पंडित'], ['Acharya', 'आचार्य'], ['Purohit', 'पुरोहित'], ['Shastri', 'शास्त्री']] as const;

/** Joining as a Pandit, and later editing the same profile. */
export default function Join() {
  const { t, n } = useT();
  const { user, token, set } = useSession();
  const p = user?.pandit;
  const c = useConfig();
  const pujas = useGet<Puja[]>('/pujas', { stale: 60_000 }).data ?? [];
  const lang = useLangName();
  const qc = useQueryClient();
  const show = useToast((s) => s.show);
  const { busy, run } = useRun();
  const photo = useRun();
  const [f, setF] = useState({ title: p?.title ?? 'Pandit', display_name: p?.display_name ?? user?.name ?? '', area: p?.area ?? '', experience: p ? String(p.experience_years) : '', languages: p?.languages ?? ['Hindi', 'Sanskrit'], pujas: p?.pujas.map((x) => x.slug) ?? [], zones: p?.zones.map((z) => z.id) ?? [], bio: p?.bio ?? '', is_listed: p?.is_listed ?? true });
  const put = (x: Partial<typeof f>) => setF((o) => ({ ...o, ...x }));
  const flip = <X,>(list: X[], x: X) => (list.includes(x) ? list.filter((y) => y !== x) : [...list, x]);
  const r = c?.rules;

  if (!token) {
    return (
      <Screen title={t('For Pandits', 'पंडित जी के लिए')} footer={<Button label={t('Join with my mobile number', 'मोबाइल नंबर से जुड़ें')} onPress={() => router.push('/login?next=/pandit/join')} />}>
        <View className="items-center gap-3 pt-4"><Art name="book" size={108} /><T v="hero" className="text-center">{t('Your list, their doorstep', 'सूची आपकी, पहुँचाना हमारा')}</T></View>
        <Panel className="gap-4">
          {[[t('Send the samagri list on WhatsApp', 'WhatsApp पर सामग्री सूची भेजें'), t('Pick a puja, adjust the items and share one link.', 'पूजा चुनें, सामग्री ठीक करें और एक लिंक भेजें।')], [t('Your yajman gets a discount', 'यजमान को छूट मिलती है'), t('Everything reaches their home before the puja.', 'सब कुछ पूजा से पहले उनके घर पहुँचता है।')], [t('You earn points', 'आपको अंक मिलते हैं'), r ? t(`${r.points_silver_bp / 100}% to ${r.points_platinum_bp / 100}% of each order, to spend on samagri here.`, `हर ऑर्डर का ${r.points_silver_bp / 100}% से ${r.points_platinum_bp / 100}%, यहीं सामग्री पर खर्च करें।`) : '']].map(([a, b]) => <View key={a}><T v="head">{a}</T><T className="text-ink-mid">{b}</T></View>)}
        </Panel>
      </Screen>
    );
  }

  // The button says what is still missing, instead of just going grey.
  const missing = f.display_name.trim().length < 3 ? t('Enter your full name', 'पूरा नाम लिखें') : !f.area.trim() ? t('Tell us where you live', 'बताएं आप कहाँ रहते हैं') : f.experience === '' ? t('Add your years of experience', 'अनुभव के वर्ष लिखें')
    : !f.pujas.length ? t('Choose at least one puja', 'कम से कम एक पूजा चुनें') : !f.zones.length ? t('Choose at least one area', 'कम से कम एक इलाका चुनें') : !f.languages.length ? t('Choose at least one language', 'कम से कम एक भाषा चुनें') : null;
  const save = () => run(async () => {
    const { experience, ...rest } = f;
    const u = await api<User>(p ? '/pandit/profile' : '/pandit/register', { method: p ? 'PATCH' : 'POST', body: { ...rest, experience_years: Number(experience) } });
    set({ user: u, mode: 'pandit' });
    await qc.invalidateQueries();
    if (p) { show(t('Profile saved', 'प्रोफ़ाइल सहेजी गई')); router.back(); } else router.replace('/pandit/kyc');
  });
  const pickPhoto = () => photo.run(async () => {
    const x = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [1, 1], quality: 0.7 });
    if (x.canceled) return;
    set({ user: await api<User>('/pandit/photo', { method: 'POST', form: await toForm({}, { photo: [{ uri: x.assets[0].uri, name: 'photo.jpg', type: x.assets[0].mimeType ?? 'image/jpeg' }] }) }) });
  });
  return (
    <Screen title={p ? t('My Pandit profile', 'मेरी पंडित प्रोफ़ाइल') : t('About you', 'आपके बारे में')} footer={<Button label={missing ?? (p ? t('Save profile', 'प्रोफ़ाइल सहेजें') : t('Continue', 'आगे बढ़ें'))} disabled={!!missing} busy={busy} onPress={save} />}>
      {p ? <View className="flex-row items-center gap-4"><Face p={p} size={84} /><Button small v="line" icon={Camera} busy={photo.busy} label={p.photo ? t('Change photo', 'फोटो बदलें') : t('Add photo', 'फोटो जोड़ें')} onPress={pickPhoto} /></View> : <T>{t('Yajman see this when they look for a Pandit. Your number is never shown.', 'पंडित जी खोजते समय यजमान यह देखेंगे। आपका नंबर कभी नहीं दिखता।')}</T>}
      <View className="gap-2"><T v="strong">{t('How are you addressed?', 'आपको क्या कहते हैं?')}</T><View className="flex-row flex-wrap gap-2">{TITLES.map(([en, hi]) => <Chip key={en} label={t(en, hi)} on={f.title === en} onPress={() => put({ title: en })} />)}</View></View>
      <Field label={t('Full name', 'पूरा नाम')} value={f.display_name} onChangeText={(display_name) => put({ display_name })} />
      <Field label={t('Where do you live?', 'आप कहाँ रहते हैं?')} value={f.area} onChangeText={(area) => put({ area })} placeholder={t('Aliganj', 'अलीगंज')} />
      <Field label={t('Years of experience', 'कितने वर्ष का अनुभव')} value={f.experience} keyboardType="number-pad" maxLength={2} onChangeText={(v) => put({ experience: v.replace(/\D/g, '') })} />
      <Section title={t('Pujas you perform', 'कौन सी पूजा कराते हैं')}><View className="flex-row flex-wrap gap-2">{pujas.map((x) => <Chip key={x.slug} label={n(x)} on={f.pujas.includes(x.slug)} onPress={() => put({ pujas: flip(f.pujas, x.slug) })} />)}</View></Section>
      <Section title={t('Areas you go to', 'किन इलाकों में जाते हैं')}><View className="flex-row flex-wrap gap-2">{c?.zones.map((z) => <Chip key={z.id} label={n(z)} on={f.zones.includes(z.id)} onPress={() => put({ zones: flip(f.zones, z.id) })} />)}</View></Section>
      <Section title={t('Languages', 'भाषाएं')}><View className="flex-row flex-wrap gap-2">{LANGUAGES.map((l) => <Chip key={l} label={lang(l)} on={f.languages.includes(l)} onPress={() => put({ languages: flip(f.languages, l) })} />)}</View></Section>
      <Field label={t('A few words about you (optional)', 'अपने बारे में कुछ शब्द (ज़रूरी नहीं)')} value={f.bio} onChangeText={(bio) => put({ bio })} multiline maxLength={600} />
      {p ? <Toggle on={f.is_listed} onPress={() => put({ is_listed: !f.is_listed })} label={t('Show me in the Pandit directory', 'पंडित सूची में मुझे दिखाएं')} sub={t('Turn this off when you cannot take bookings', 'बुकिंग न ले सकें तो बंद करें')} /> : null}
      {p ? <Button v="line" label={t('ID proof and PAN', 'पहचान पत्र और PAN')} onPress={() => router.push('/pandit/kyc')} /> : null}
    </Screen>
  );
}

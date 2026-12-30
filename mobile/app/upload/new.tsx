import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { DatePick, TimePick } from '@/features/dates';
import { PhotoPick } from '@/features/photos';
import { api, Picked, toForm } from '@/lib/api';
import { istIso } from '@/lib/format';
import { useCart, useGet, useRun, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { Puja, Upload } from '@/lib/types';
import { Button, Chip, Field, Screen, Section, T } from '@/ui/kit';

export default function NewUpload() {
  const { t, n } = useT();
  const token = useSession((s) => s.token);
  const pujas = useGet<Puja[]>('/pujas', { stale: 60_000 }).data ?? [];
  const known = useCart().data?.pandit;
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const [files, setFiles] = useState<Picked[]>([]);
  const [puja, setPuja] = useState<string | null>(null);
  const [day, setDay] = useState<string | null>(null);
  const [time, setTime] = useState<string | null>(null);
  const [code, setCode] = useState('');
  const [note, setNote] = useState('');
  const [err, setErr] = useState<string | null>(null);
  const send = () => {
    if (!token) return router.push('/login?next=/upload/new');
    return run(async () => {
      const u = await api<Upload>('/uploads', { method: 'POST', form: await toForm({ puja, puja_at: day ? istIso(day, time ?? '09:00') : null, pandit_code: code.trim(), note }, { 'files[]': files }) });
      qc.invalidateQueries();
      router.replace(`/upload/${u.id}`);
    }, (e) => { if (e.code.includes('CODE') || e.code === 'SELF_REFERRAL') { setErr(e.message); return true; } });
  };
  return (
    <Screen title={t('Send your list', 'अपनी सूची भेजें')} footer={<Button label={token ? t('Get the price', 'दाम पता करें') : t('Log in and send', 'लॉग इन करके भेजें')} disabled={!files.length} busy={busy} onPress={send} />}>
      <T>{t('Send Pandit ji’s list as he wrote it. We price it within 30 minutes, from 7 am to 9 pm.', 'पंडित जी की सूची जैसी लिखी है वैसी भेजें। सुबह 7 से रात 9 तक, 30 मिनट में दाम बताते हैं।')}</T>
      <Section title={t('The list', 'सूची')}><PhotoPick files={files} onChange={setFiles} pdf /><T v="small">{t('Up to 3 photos. Keep the whole page in the frame, in good light.', '3 फोटो तक। पूरा पन्ना, अच्छी रोशनी में।')}</T></Section>
      <Section title={t('Which puja?', 'कौन सी पूजा?')}><ScrollView horizontal showsHorizontalScrollIndicator={false} className="-mx-4" contentContainerStyle={{ gap: 8, paddingHorizontal: 16 }}>{pujas.map((p) => <Chip key={p.slug} label={n(p)} on={puja === p.slug} onPress={() => setPuja(puja === p.slug ? null : p.slug)} />)}</ScrollView></Section>
      <Section title={t('When?', 'कब?')}><DatePick value={day} onChange={setDay} from={1} />{day ? <TimePick value={time} onChange={setTime} /> : null}</Section>
      <View className="gap-4">
        <Field label={t("Pandit ji's code or number (optional)", 'पंडित जी का कोड या नंबर (ज़रूरी नहीं)')} value={code} error={err} autoCapitalize="characters" onChangeText={(v) => { setCode(v); setErr(null); }} placeholder={known?.name} hint={t('You get the Pandit discount.', 'आपको पंडित छूट मिलेगी।')} />
        <Field label={t('Anything we should know? (optional)', 'कुछ बताना है? (ज़रूरी नहीं)')} value={note} onChangeText={setNote} multiline maxLength={500} />
      </View>
    </Screen>
  );
}

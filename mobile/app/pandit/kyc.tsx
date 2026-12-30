import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { PhotoPick } from '@/features/photos';
import { api, Picked, toForm } from '@/lib/api';
import { useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { User } from '@/lib/types';
import { Button, Choice, Field, LinkText, Note, Panel, Screen, Section, T, Tag } from '@/ui/kit';

export default function Kyc() {
  const { t } = useT();
  const { user, set } = useSession();
  const p = user?.pandit;
  const [type, setType] = useState<string | null>(null);
  const [files, setFiles] = useState<Picked[]>([]);
  const [pan, setPan] = useState('');
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const show = useToast((s) => s.show);
  const docs: [string, string, string?][] = [['voter_id', t('Voter ID', 'वोटर कार्ड')], ['driving_licence', t('Driving licence', 'ड्राइविंग लाइसेंस')], ['passport', t('Passport', 'पासपोर्ट')], ['masked_aadhaar', t('Masked Aadhaar', 'मास्क्ड आधार'), t('Only the copy that hides the first 8 digits', 'केवल वह प्रति जिसमें पहले 8 अंक छिपे हों')], ['pan', t('PAN card', 'PAN कार्ड'), t('Needed only to spend more than ₹20,000 of points in a year', 'केवल साल में ₹20,000 से अधिक अंक खर्च करने पर ज़रूरी')]];
  const panOk = type !== 'pan' || /^[A-Z]{5}\d{4}[A-Z]$/.test(pan);
  const send = () => run(async () => {
    set({ user: await api<User>('/pandit/kyc', { method: 'POST', form: await toForm({ doc_type: type, pan: type === 'pan' ? pan : null }, { file: files }) }) });
    await qc.invalidateQueries(); show(t('Document sent', 'दस्तावेज़ भेजा गया')); router.replace('/pandit');
  });
  const status: Record<string, [string, 'warn' | 'good' | 'bad']> = { submitted: [t('Being checked', 'जाँच में'), 'warn'], approved: [t('Approved', 'स्वीकृत'), 'good'], rejected: [t('Send again', 'फिर भेजें'), 'bad'] };
  return (
    <Screen title={t('ID proof', 'पहचान पत्र')} footer={<Button label={t('Send for checking', 'जाँच के लिए भेजें')} disabled={!type || !files.length || !panOk} busy={busy} onPress={send} />}>
      <T>{t('We check one ID and call you. After that you get the Verified badge and your points are released.', 'हम एक पहचान पत्र जाँचकर फोन करेंगे। फिर सत्यापित चिह्न मिलेगा और अंक जारी होंगे।')}</T>
      {p?.kyc.length ? <Panel className="gap-2">{p.kyc.map((d) => <View key={d.doc_type} className="flex-row items-center justify-between"><T>{docs.find((x) => x[0] === d.doc_type)?.[1]}</T><Tag label={status[d.status]?.[0] ?? d.status} tone={status[d.status]?.[1]} /></View>)}</Panel> : null}
      <Section title={t('Choose a document', 'दस्तावेज़ चुनें')}>{docs.map(([k, a, b]) => <Choice key={k} on={type === k} onPress={() => setType(k)} label={a} sub={b} />)}</Section>
      {type === 'masked_aadhaar' ? <Note tone="warn">{t('Do not send a copy that shows your full Aadhaar number. We never store it.', 'ऐसी प्रति न भेजें जिसमें पूरा आधार नंबर दिखे। हम उसे नहीं रखते।')}</Note> : null}
      {type === 'pan' ? <Field label={t('PAN number', 'PAN नंबर')} value={pan} autoCapitalize="characters" maxLength={10} onChangeText={(v) => setPan(v.toUpperCase())} error={pan.length === 10 && !panOk ? t('Check this number', 'नंबर जाँचें') : null} /> : null}
      {type ? <Section title={t('Photo of the document', 'दस्तावेज़ की फोटो')}><PhotoPick files={files} onChange={setFiles} max={1} pdf /></Section> : null}
      {p?.status === 'applied' ? <LinkText label={t('Do this later', 'बाद में करें')} onPress={() => router.replace('/pandit')} /> : null}
    </Screen>
  );
}

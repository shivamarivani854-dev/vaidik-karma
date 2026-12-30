import * as Clipboard from 'expo-clipboard';
import { Copy, Share2 } from 'lucide-react-native';
import { useState } from 'react';
import { View } from 'react-native';
import { StatusNote } from '@/features/pandit';
import { shareText, whatsapp } from '@/features/share';
import { api } from '@/lib/api';
import { phone } from '@/lib/format';
import { useRun, useT, useToast } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { User } from '@/lib/types';
import { Button, Field, LinkText, Panel, Screen, Sheet, T } from '@/ui/kit';
import { QrCode } from '@/ui/qr';

export default function MyCode() {
  const { t } = useT();
  const { user, set } = useSession();
  const p = user?.pandit;
  const show = useToast((s) => s.show);
  const { busy, run } = useRun();
  const [edit, setEdit] = useState(false);
  const [code, setCode] = useState('');
  const [err, setErr] = useState<string | null>(null);
  if (!p || !user) return null;
  const text = t(`Order puja samagri on Vaidik Karma with my code ${p.code} and get a discount.`, `वैदिक कर्म पर मेरे कोड ${p.code} से पूजा सामग्री मंगाएं और छूट पाएं।`);
  const save = () => run(async () => { set({ user: await api<User>('/pandit/code', { method: 'PATCH', body: { code } }) }); setEdit(false); show(t('Code changed', 'कोड बदल गया')); }, (e) => { setErr(e.message); return true; });
  return (
    <Screen title={t('My code', 'मेरा कोड')} footer={<Button icon={Share2} label={t('Send on WhatsApp', 'WhatsApp पर भेजें')} onPress={() => whatsapp(text)} />}>
      <StatusNote p={p} />
      <Panel className="items-center gap-3 py-6"><T v="title" className="text-center">{p.name}</T><QrCode value={p.code} label={t(`QR code for ${p.code}`, `${p.code} का QR कोड`)} /><T selectable className="font-bold text-[36px] leading-[50px] tracking-[3px]">{p.code}</T><T className="text-center text-ink-mid">{t(`Your yajman can type this code, or your number ${phone(user.phone)}, at checkout.`, `यजमान भुगतान के समय यह कोड या आपका नंबर ${phone(user.phone)} डाल सकते हैं।`)}</T></Panel>
      <View className="flex-row gap-2"><Button small v="soft" className="flex-1" icon={Copy} label={t('Copy code', 'कोड कॉपी करें')} onPress={async () => { await Clipboard.setStringAsync(p.code); show(t('Code copied', 'कोड कॉपी हुआ')); }} /><Button small v="soft" className="flex-1" icon={Share2} label={t('Other apps', 'दूसरे ऐप')} onPress={() => shareText(text)} /></View>
      {!p.code_changed ? <LinkText label={t('Choose my own code (once only)', 'अपनी पसंद का कोड चुनें (केवल एक बार)')} onPress={() => { setCode(p.code); setErr(null); setEdit(true); }} /> : null}
      <Sheet open={edit} onClose={() => setEdit(false)} title={t('Choose your code', 'अपना कोड चुनें')}>
        <Field label={t('New code', 'नया कोड')} value={code} error={err} autoCapitalize="characters" maxLength={12} onChangeText={(v) => { setCode(v.toUpperCase().replace(/[^A-Z0-9]/g, '')); setErr(null); }} hint={t('5 to 12 English letters and numbers. You cannot change it again. Links you already shared keep working.', '5 से 12 अंग्रेज़ी अक्षर और अंक। दोबारा नहीं बदलेगा। पहले भेजे लिंक चलते रहेंगे।')} />
        <Button label={t('Save code', 'कोड सहेजें')} busy={busy} disabled={code.length < 5 || code === p.code} onPress={save} />
      </Sheet>
    </Screen>
  );
}

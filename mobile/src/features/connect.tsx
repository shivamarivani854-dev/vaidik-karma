import { useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { apiRoot } from '@/lib/api';
import { useT } from '@/lib/hooks';
import { serverAddress } from '@/lib/server-address';
import { useSession } from '@/lib/session';
import { Button, Field, LinkText, Note, Panel, Screen, T } from '@/ui/kit';

/** Test APK only: where is the backend running? */
export function Connect() {
  const { t, lang } = useT();
  const set = useSession((s) => s.set);
  const qc = useQueryClient();
  const [text, setText] = useState('');
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState<string | null>(null);
  const go = async () => {
    const server = serverAddress(text);
    if (!server) return setErr(t('Type it like 192.168.1.5', 'ऐसे लिखें: 192.168.1.5'));
    setBusy(true);
    const stop = new AbortController();
    const timer = setTimeout(() => stop.abort(), 8000);
    try {
      const r = await fetch(apiRoot(server) + '/config', { headers: { Accept: 'application/json' }, signal: stop.signal });
      if (!r.ok || !(await r.json()).rules) throw new Error();
      qc.clear();
      set({ server });
    } catch {
      setErr(t('No answer from this address.', 'इस पते से जवाब नहीं मिला।'));
    } finally {
      clearTimeout(timer);
      setBusy(false);
    }
  };
  return (
    <Screen title="Vaidik Karma Test" back={false} footer={<Button label={t('Connect', 'जोड़ें')} busy={busy} disabled={!text.trim()} onPress={go} />}>
      <T v="title">{t('Connect to your computer', 'अपने कंप्यूटर से जोड़ें')}</T>
      <Panel className="gap-2">
        <T>{t('1. Keep the phone and computer on the same Wi-Fi.', '1. फोन और कंप्यूटर एक ही Wi-Fi पर रखें।')}</T>
        <T>{t('2. On the computer, in the backend folder, run:', '2. कंप्यूटर पर backend फ़ोल्डर में यह चलाएं:')}</T>
        <T selectable className="rounded bg-paan-wash px-3 py-2 font-semi">php artisan vkk:serve</T>
        <T>{t('3. Type the address it shows.', '3. जो पता दिखे वह यहाँ लिखें।')}</T>
      </Panel>
      <Field label={t('Address', 'पता')} value={text} error={err} autoCapitalize="none" autoCorrect={false} placeholder="192.168.1.5" keyboardType="url" onChangeText={(v) => { setText(v); setErr(null); }} onSubmitEditing={go} />
      {err ? <Note tone="warn">{t('Is the backend still running? If it is, allow PHP through the computer’s firewall and try again.', 'क्या बैकएंड चल रहा है? चल रहा हो तो कंप्यूटर के फ़ायरवॉल में PHP को अनुमति दें और फिर कोशिश करें।')}</Note> : null}
      <LinkText label={lang === 'hi' ? 'Switch to English' : 'हिंदी में बदलें'} onPress={() => set({ lang: lang === 'hi' ? 'en' : 'hi' })} />
    </Screen>
  );
}

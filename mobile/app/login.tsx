import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { api } from '@/lib/api';
import { phone as show } from '@/lib/format';
import { useRun, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { User } from '@/lib/types';
import { Button, Field, LinkText, Note, Screen, T } from '@/ui/kit';

export default function Login() {
  const { t, lang } = useT();
  const { next } = useLocalSearchParams<{ next?: string }>();
  const { busy, run } = useRun();
  const qc = useQueryClient();
  const [step, setStep] = useState<'phone' | 'code' | 'name'>('phone');
  const [num, setNum] = useState('');
  const [code, setCode] = useState('');
  const [name, setName] = useState('');
  const [err, setErr] = useState<string | null>(null);
  const [wait, setWait] = useState(0);
  const [test, setTest] = useState<string | null>(null);

  useEffect(() => {
    if (wait <= 0) return;
    const id = setTimeout(() => setWait(wait - 1), 1000);
    return () => clearTimeout(id);
  }, [wait]);

  const send = (channel: 'whatsapp' | 'sms' = 'whatsapp') => run(async () => {
    const r = await api<{ resend_after: number; test_code: string | null }>('/auth/otp/request', { method: 'POST', body: { phone: num, channel } });
    setTest(r.test_code); setWait(r.resend_after); setCode(''); setErr(null); setStep('code');
  }, (e) => { setErr(e.message); return true; });

  /** Whatever the guest was doing carries on from here. */
  const finish = async () => {
    const s = useSession.getState();
    const p = s.pending;
    s.set({ pending: null, welcomed: true });
    if (p) {
      await run(() => api(p.path, { method: p.method, body: p.body }));
      await qc.invalidateQueries();
      return router.replace(p.then as never);
    }
    if (next === '/pandit/join' && s.user?.pandit) {
      s.set({ mode: 'pandit' });
      return router.replace('/pandit');
    }
    if (next) return router.replace(next as never);
    return router.canGoBack() ? router.back() : router.replace('/');
  };

  const verify = (value: string) => run(async () => {
    const r = await api<{ token: string; user: User; is_new: boolean }>('/auth/otp/verify', { method: 'POST', body: { phone: num, code: value, language: lang } });
    await useSession.getState().signIn(r.token, r.user);
    if (r.is_new) setStep('name'); else await finish();
  }, (e) => { setErr(e.message); setCode(''); return true; });

  const saveName = () => run(async () => {
    const user = await api<User>('/me', { method: 'PATCH', body: { name: name.trim() } });
    useSession.getState().set({ user });
    await finish();
  });

  if (step === 'name') {
    return (
      <Screen title={t('Your name', 'आपका नाम')} back={false} footer={<Button label={t('Continue', 'आगे बढ़ें')} disabled={name.trim().length < 2} busy={busy} onPress={saveName} />}>
        <Field label={t('What should we call you?', 'आपको किस नाम से पुकारें?')} value={name} onChangeText={setName} autoFocus autoComplete="name" hint={t('The rider will ask for this name.', 'राइडर इसी नाम से पूछेगा।')} />
      </Screen>
    );
  }
  if (step === 'code') {
    return (
      <Screen title={t('Enter the code', 'कोड डालें')} footer={<Button label={t('Log in', 'लॉग इन करें')} disabled={code.length !== 6} busy={busy} onPress={() => verify(code)} />}>
        <T>{t(`We sent a 6-digit code on WhatsApp to ${show('+91' + num)}.`, `${show('+91' + num)} पर WhatsApp से 6 अंकों का कोड भेजा है।`)}</T>
        <Field label={t('Code', 'कोड')} value={code} error={err} keyboardType="number-pad" autoFocus maxLength={6} autoComplete="one-time-code" textContentType="oneTimeCode" style={{ letterSpacing: 8, fontSize: 24 }}
          onChangeText={(v) => { const d = v.replace(/\D/g, ''); setCode(d); setErr(null); if (d.length === 6 && !busy) verify(d); }} />
        {test ? <Note tone="warn">{t(`Test mode: the code is ${test}.`, `टेस्ट मोड: कोड ${test} है।`)}</Note> : null}
        {wait > 0 ? <T v="small">{t(`You can ask for a new code in ${wait} seconds.`, `${wait} सेकंड बाद नया कोड मांग सकते हैं।`)}</T> : (
          <>
            <LinkText label={t('Send the code again on WhatsApp', 'WhatsApp पर फिर से भेजें')} onPress={() => send()} />
            <LinkText label={t('Send it by SMS instead', 'SMS से भेजें')} onPress={() => send('sms')} />
          </>
        )}
        <LinkText label={t('Change the number', 'नंबर बदलें')} onPress={() => { setStep('phone'); setErr(null); }} />
      </Screen>
    );
  }
  return (
    <Screen title={t('Log in', 'लॉग इन')} footer={<Button label={t('Get a code', 'कोड पाएं')} disabled={num.length !== 10} busy={busy} onPress={() => send()} />}>
      <Field label={t('Mobile number', 'मोबाइल नंबर')} value={num} error={err} keyboardType="phone-pad" maxLength={13} autoFocus autoComplete="tel" placeholder="98390 12345" onChangeText={(v) => { setNum(v.replace(/\D/g, '').replace(/^(91|0)(?=\d{10}$)/, '').slice(0, 10)); setErr(null); }}
        hint={t('We send a code on WhatsApp. You do not need a password.', 'WhatsApp पर कोड आएगा। पासवर्ड नहीं चाहिए।')} />
      <T v="small">{t('By continuing you accept our terms and privacy notice.', 'आगे बढ़ने पर आप हमारे नियम और गोपनीयता सूचना स्वीकार करते हैं।')}</T>
      <LinkText label={t('Read them', 'इन्हें पढ़ें')} onPress={() => router.push('/legal')} />
    </Screen>
  );
}

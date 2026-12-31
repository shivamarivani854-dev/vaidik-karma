import { router } from 'expo-router';
import { Bell, FileText, Globe, IdCard, LifeBuoy, LogOut, MapPin, Phone, Repeat, Server, ShieldCheck, ShoppingBag, Sparkles, User as UserIcon } from 'lucide-react-native';
import { View } from 'react-native';
import { api, TEST_BUILD } from '@/lib/api';
import { phone } from '@/lib/format';
import { useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import { useQueryClient } from '@tanstack/react-query';
import { Button, Panel, Row, Screen, T } from '@/ui/kit';

/** One account page for both modes. The switch between customer and Pandit lives here. */
export function Account() {
  const { t, lang } = useT();
  const { user, mode, set, signOut, server } = useSession();
  const qc = useQueryClient();
  const pandit = mode === 'pandit';
  const go = (p: string) => () => router.push(p as never);
  const needs = (p: string) => () => router.push((user ? p : `/login?next=${encodeURIComponent(p)}`) as never);
  const language = () => {
    const next = lang === 'hi' ? 'en' : 'hi';
    set({ lang: next });
    if (user) api('/me', { method: 'PATCH', body: { language: next } }).catch(() => {});
  };
  const flip = () => { set({ mode: pandit ? 'customer' : 'pandit' }); router.replace(pandit ? '/home' : '/pandit'); };
  const leave = async () => { await api('/auth/logout', { method: 'POST' }).catch(() => {}); await signOut(); qc.clear(); router.replace('/home'); };
  return (
    <Screen title={t('Account', 'खाता')} back={false}>
      {user ? <View><T v="hero">{user.name ?? t('Namaste', 'नमस्ते')}</T><T className="text-ink-mid">{phone(user.phone)}</T></View> : <View className="gap-3"><T v="hero">{t('Namaste', 'नमस्ते')}</T><Button label={t('Log in', 'लॉग इन करें')} onPress={go('/login')} /></View>}
      <Panel className="py-1">
        {user?.pandit ? <Row icon={Repeat} title={pandit ? t('Switch to customer mode', 'ग्राहक मोड में जाएं') : t('Switch to Pandit mode', 'पंडित मोड में जाएं')} sub={pandit ? t('Order samagri for your own home', 'अपने घर के लिए सामग्री मंगाएं') : t('Lists, points and bookings', 'सूची, अंक और बुकिंग')} onPress={flip} last />
          : <Row icon={Sparkles} title={t('Are you a Pandit?', 'क्या आप पंडित हैं?')} sub={t('Share samagri lists and earn points', 'सामग्री सूची भेजें और अंक पाएं')} onPress={go('/pandit/join')} last />}
      </Panel>
      <Panel className="py-1">
        <Row icon={UserIcon} title={t('My name', 'मेरा नाम')} sub={user?.name} onPress={needs('/profile')} />
        {pandit ? <Row icon={IdCard} title={t('My Pandit profile', 'मेरी पंडित प्रोफ़ाइल')} sub={t('Photo, pujas, areas and ID', 'फोटो, पूजा, इलाके और पहचान')} onPress={go('/pandit/join')} /> : null}
        {pandit ? <Row icon={ShoppingBag} title={t('My samagri orders', 'मेरे सामग्री ऑर्डर')} onPress={go('/pandit/orders')} /> : null}
        <Row icon={MapPin} title={t('Addresses', 'पते')} onPress={needs('/addresses')} />
        {!pandit ? <Row icon={Phone} title={t('My requests', 'मेरे अनुरोध')} sub={t('Bookings and free services', 'बुकिंग और निःशुल्क सेवाएं')} onPress={needs('/requests')} /> : null}
        <Row icon={Bell} title={t('Notifications', 'सूचनाएं')} onPress={needs('/notifications')} />
        <Row icon={Globe} title={lang === 'hi' ? 'Switch to English' : 'हिंदी में बदलें'} onPress={language} last />
      </Panel>
      <Panel className="py-1">
        <Row icon={LifeBuoy} title={t('Help and complaints', 'मदद और शिकायत')} onPress={go('/help')} />
        <Row icon={ShieldCheck} title={t('Privacy and my data', 'गोपनीयता और मेरा डेटा')} onPress={needs('/privacy')} />
        {TEST_BUILD ? <Row icon={Server} title={t('Computer it is connected to', 'किस कंप्यूटर से जुड़ा है')} sub={server} onPress={async () => { await signOut(); qc.clear(); set({ server: null }); }} /> : null}
        <Row icon={FileText} title={t('Terms and company details', 'नियम और कंपनी की जानकारी')} onPress={go('/legal')} last={!user} />
        {user ? <Row icon={LogOut} title={t('Log out', 'लॉग आउट')} onPress={leave} last /> : null}
      </Panel>
    </Screen>
  );
}

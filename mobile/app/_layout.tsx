import '../global.css';
import { Mukta_400Regular, Mukta_500Medium, Mukta_600SemiBold, Mukta_700Bold } from '@expo-google-fonts/mukta';
import { TiroDevanagariHindi_400Regular } from '@expo-google-fonts/tiro-devanagari-hindi';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { useFonts } from 'expo-font';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { TEST_BUILD, VERSION } from '@/lib/api';
import { useConfig, useGet, useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import type { User } from '@/lib/types';
import { Connect } from '@/features/connect';
import { Empty, Toast } from '@/ui/kit';

SplashScreen.preventAutoHideAsync().catch(() => {});
const client = new QueryClient();
const older = (a: string, b: string) => {
  const [x, y] = [a, b].map((v) => v.split('.').map(Number));
  for (let i = 0; i < 3; i++) if ((x[i] ?? 0) !== (y[i] ?? 0)) return (x[i] ?? 0) < (y[i] ?? 0);
  return false;
};

function App() {
  const server = useSession((s) => s.server);
  return TEST_BUILD && !server ? <><StatusBar style="light" /><Connect /><Toast /></> : <Main />;
}

function Main() {
  const mode = useSession((s) => s.mode);
  const min = useConfig()?.min_version;
  const { t } = useT();
  // Keeps verification status, tier and name fresh after staff change them.
  const me = useGet<User>('/me', { priv: true, stale: 60_000 }).data;
  useEffect(() => {
    if (me) useSession.setState({ user: me });
  }, [me]);
  if (min && older(VERSION, min)) return <View className="flex-1 justify-center bg-paan-wash"><Empty title={t('Please update the app', 'ऐप अपडेट करें')} body={t('This version is too old to place orders safely. Update it from the Play Store.', 'यह संस्करण पुराना हो गया है। Play Store से अपडेट करें।')} /></View>;
  return (
    <>
      <StatusBar style={mode === 'pandit' ? 'dark' : 'light'} />
      <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: '#F1F6F3' } }} />
      <Toast />
    </>
  );
}

export default function Layout() {
  // Fonts ship inside the app, so Hindi looks the same on every phone.
  const [loaded, failed] = useFonts({ Mukta_400Regular, Mukta_500Medium, Mukta_600SemiBold, Mukta_700Bold, TiroDevanagariHindi_400Regular });
  const ready = useSession((s) => s.ready) && (loaded || !!failed);
  useEffect(() => {
    if (ready) SplashScreen.hideAsync().catch(() => {});
  }, [ready]);
  if (!ready) return null;
  return <QueryClientProvider client={client}><SafeAreaProvider><App /></SafeAreaProvider></QueryClientProvider>;
}

import { Tabs } from 'expo-router';
import { House } from 'lucide-react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useT } from '@/lib/hooks';
import { colors, fonts } from '@/theme/tokens';

export type TabItem = { name: string; en: string; hi: string; icon: typeof House };
export function AppTabs({ items }: { items: TabItem[] }) {
  const { t } = useT();
  const { bottom } = useSafeAreaInsets();
  return (
    <Tabs screenOptions={{ headerShown: false, tabBarActiveTintColor: colors.paan.DEFAULT, tabBarInactiveTintColor: colors.ink.mid, tabBarLabelStyle: { fontFamily: fonts.semi, fontSize: 13, lineHeight: 19 }, tabBarStyle: { backgroundColor: colors.paper, borderTopColor: colors.line, height: 70 + bottom, paddingBottom: bottom + 6, paddingTop: 4 }, tabBarLabelPosition: 'below-icon' }}>
      {items.map(({ name, en, hi, icon: I }) => <Tabs.Screen key={name} name={name} options={{ title: t(en, hi), tabBarIcon: ({ color }) => <I size={24} color={color as string} /> }} />)}
    </Tabs>
  );
}

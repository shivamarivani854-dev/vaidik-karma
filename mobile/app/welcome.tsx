import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useT } from '@/lib/hooks';
import { useSession } from '@/lib/session';
import { Art } from '@/ui/art';
import { LinkText, T } from '@/ui/kit';
import { Thread } from '@/ui/thread';

export default function Welcome() {
  const { t, lang } = useT();
  const set = useSession((s) => s.set);
  const { top, bottom } = useSafeAreaInsets();
  const go = (path: string) => { set({ welcomed: true }); router.replace(path as never); };
  const door = (art: string, title: string, body: string, path: string) => (
    <Pressable accessibilityRole="button" onPress={() => go(path)} className="flex-row items-center gap-4 rounded-lg border border-line bg-paper p-4 active:bg-paan-soft">
      <Art name={art} size={60} />
      <View className="flex-1"><T v="title" className="text-[21px] leading-[30px]">{title}</T><T v="small">{body}</T></View>
    </Pressable>
  );
  return (
    <View className="flex-1 bg-paan-wash">
      <View className="flex-1 bg-paan px-6" style={{ paddingTop: top + 20 }}>
        <View className="w-full max-w-[560px] flex-1 self-center">
          <View className="flex-row justify-end gap-2">
            {(['hi', 'en'] as const).map((l) => (
              <Pressable key={l} accessibilityRole="button" accessibilityState={{ selected: lang === l }} onPress={() => set({ lang: l })} className={`min-h-[44px] justify-center rounded-lg px-4 ${lang === l ? 'bg-haldi' : 'border border-white/50'}`}>
                <T className={`font-semi ${lang === l ? '' : 'text-white'}`}>{l === 'hi' ? 'हिंदी' : 'English'}</T>
              </Pressable>
            ))}
          </View>
          <View className="flex-1 justify-center gap-4 py-6">
            <Art name="kalash" size={112} />
            <T v="hero" className="text-[36px] leading-[50px] text-white">{t('Vaidik Karma', 'वैदिक कर्म')}</T>
            <T className="max-w-[340px] text-[19px] leading-[29px] text-white">{t('Everything for your puja, at your door before it begins.', 'पूजा की पूरी सामग्री, आरंभ से पहले आपके घर।')}</T>
          </View>
        </View>
      </View>
      <Thread size={8} />
      <View className="w-full max-w-[608px] gap-3 self-center px-6 pt-6" style={{ paddingBottom: bottom + 16 }}>
        {door('thali', t('I need samagri', 'मुझे सामग्री चाहिए'), t('For a puja at home, or for the daily mandir', 'घर की पूजा या रोज़ के मंदिर के लिए'), '/home')}
        {door('book', t('I am a Pandit', 'मैं पंडित हूँ'), t('Share lists with yajman and earn points', 'यजमान को सूची भेजें और अंक पाएं'), '/pandit/join')}
        <LinkText className="self-center" label={t('Terms and privacy', 'नियम और गोपनीयता')} onPress={() => router.push('/legal')} />
      </View>
    </View>
  );
}

import * as Clipboard from 'expo-clipboard';
import { Linking, Platform, Share } from 'react-native';
import { useT } from '@/lib/hooks';
import type { OwnList } from '@/lib/types';

export const whatsapp = (text: string) => Linking.openURL(`https://wa.me/?text=${encodeURIComponent(text)}`);
export const shareText = (text: string) => (Platform.OS === 'web' && typeof navigator.share !== 'function' ? Clipboard.setStringAsync(text) : Share.share({ message: text }));

export function useListMessage() {
  const { t } = useT();
  return (l: OwnList) => t(`${l.title}\n${l.items.length} items for the puja. Check the list and order it to your home, with my discount:\n${l.url}`, `${l.title}\nपूजा की ${l.items.length} सामग्री। सूची देखें और मेरी छूट के साथ घर मंगाएं:\n${l.url}`);
}

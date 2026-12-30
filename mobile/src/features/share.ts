import * as Clipboard from 'expo-clipboard';
import { Linking, Platform, Share } from 'react-native';

export const whatsapp = (text: string) => Linking.openURL(`https://wa.me/?text=${encodeURIComponent(text)}`);
export const shareText = (text: string) => (Platform.OS === 'web' && typeof navigator.share !== 'function' ? Clipboard.setStringAsync(text) : Share.share({ message: text }));

import * as DocumentPicker from 'expo-document-picker';
import * as ImagePicker from 'expo-image-picker';
import { Camera, FileText, Image as ImageIcon, X } from 'lucide-react-native';
import { Image, Platform, Pressable, View } from 'react-native';
import type { Picked } from '@/lib/api';
import { useT, useToast } from '@/lib/hooks';
import { colors } from '@/theme/tokens';
import { Button, T } from '@/ui/kit';

const fromAsset = (a: ImagePicker.ImagePickerAsset): Picked => ({ uri: a.uri, name: a.fileName ?? `photo-${Date.now()}.jpg`, type: a.mimeType ?? 'image/jpeg' });

export function PhotoPick({ files, onChange, max = 3, pdf }: { files: Picked[]; onChange: (f: Picked[]) => void; max?: number; pdf?: boolean }) {
  const { t } = useT();
  const show = useToast((s) => s.show);
  const left = max - files.length;
  const camera = async () => {
    const p = await ImagePicker.requestCameraPermissionsAsync();
    if (!p.granted) return show(t('Allow the camera in your phone settings, or choose a photo instead.', 'फोन की सेटिंग में कैमरा चालू करें, या फोटो चुनें।'), true);
    const r = await ImagePicker.launchCameraAsync({ quality: 0.7 });
    if (!r.canceled) onChange([...files, ...r.assets.map(fromAsset)].slice(0, max));
  };
  const gallery = async () => {
    const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.7, allowsMultipleSelection: left > 1, selectionLimit: left });
    if (!r.canceled) onChange([...files, ...r.assets.map(fromAsset)].slice(0, max));
  };
  const doc = async () => {
    const r = await DocumentPicker.getDocumentAsync({ type: 'application/pdf', copyToCacheDirectory: true });
    if (!r.canceled) onChange([...files, ...r.assets.map((a) => ({ uri: a.uri, name: a.name, type: 'application/pdf' }))].slice(0, max));
  };
  return (
    <View className="gap-3">
      {files.length ? (
        <View className="flex-row flex-wrap gap-3">
          {files.map((f, i) => (
            <View key={f.uri} className="h-[120px] w-[96px] items-center justify-center overflow-hidden rounded border border-line bg-paper">
              {f.type === 'application/pdf' ? <><FileText size={32} color={colors.paan.DEFAULT} /><T v="small" numberOfLines={2} className="px-1 text-center">{f.name}</T></> : <Image source={{ uri: f.uri }} style={{ width: 96, height: 120 }} />}
              <Pressable accessibilityRole="button" accessibilityLabel={t(`Remove photo ${i + 1}`, `फोटो ${i + 1} हटाएं`)} hitSlop={8} onPress={() => onChange(files.filter((_, k) => k !== i))} className="absolute right-1 top-1 h-8 w-8 items-center justify-center rounded-full bg-ink"><X size={16} color="#fff" /></Pressable>
            </View>
          ))}
        </View>
      ) : null}
      {left > 0 ? (
        <View className="gap-2">
          {Platform.OS !== 'web' ? <Button v="soft" icon={Camera} label={t('Take a photo', 'फोटो खींचें')} onPress={camera} /> : null}
          <Button v={Platform.OS === 'web' ? 'soft' : 'line'} icon={ImageIcon} label={t('Choose a photo', 'फोटो चुनें')} onPress={gallery} />
          {pdf ? <Button v="line" icon={FileText} label={t('Choose a PDF', 'PDF चुनें')} onPress={doc} /> : null}
        </View>
      ) : null}
    </View>
  );
}

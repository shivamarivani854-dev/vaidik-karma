import QR from 'qrcode/lib/core/qrcode';
import { useMemo } from 'react';
import Svg, { Path, Rect } from 'react-native-svg';
import { colors } from '@/theme/tokens';

export function QrCode({ value, size = 220, label }: { value: string; size?: number; label: string }) {
  const { d, n } = useMemo(() => {
    const m = QR.create(value, { errorCorrectionLevel: 'M' }).modules;
    let path = '';
    for (let y = 0; y < m.size; y++) for (let x = 0; x < m.size; x++) if (m.data[y * m.size + x]) path += `M${x} ${y}h1v1h-1z`;
    return { d: path, n: m.size };
  }, [value]);
  return <Svg width={size} height={size} viewBox={`-2 -2 ${n + 4} ${n + 4}`} accessibilityLabel={label}><Rect x={-2} y={-2} width={n + 4} height={n + 4} fill="#fff" /><Path d={d} fill={colors.ink.DEFAULT} /></Svg>;
}

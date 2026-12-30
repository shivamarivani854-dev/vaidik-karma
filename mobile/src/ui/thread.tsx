import { useState } from 'react';
import { View } from 'react-native';
import Svg, { Circle, Path, Rect } from 'react-native-svg';
import { colors } from '@/theme/tokens';

/** The kalawa: the red and yellow thread tied at every puja. It marks the edge of a header and the progress of an order. */
export function Thread({ vertical, faded, size = 6 }: { vertical?: boolean; faded?: boolean; size?: number }) {
  const [len, setLen] = useState(0);
  let twist = '';
  for (let x = -size; x < len; x += size * 2) twist += `M${x} ${size}L${x + size} 0H${x + size * 1.7}L${x + size * 0.7} ${size}Z`;
  const box = vertical ? { width: size, height: len } : { width: len, height: size };
  return (
    <View
      style={vertical ? { width: size, flex: 1 } : { height: size, alignSelf: 'stretch' }}
      onLayout={(e) => setLen(Math.ceil(vertical ? e.nativeEvent.layout.height : e.nativeEvent.layout.width))}
      pointerEvents="none">
      {len > 0 && (
        <Svg {...box} viewBox={vertical ? `0 0 ${size} ${len}` : `0 0 ${len} ${size}`}>
          {faded ? (
            <Rect x={vertical ? size / 2 - 1 : 0} y={vertical ? 0 : size / 2 - 1} width={vertical ? 2 : len} height={vertical ? len : 2} fill={colors.line} />
          ) : (
            <>
              <Rect width={box.width} height={box.height} fill={colors.kumkum.DEFAULT} />
              <Path d={twist} fill={colors.haldi.DEFAULT} transform={vertical ? `translate(${size} 0) rotate(90)` : undefined} />
            </>
          )}
        </Svg>
      )}
    </View>
  );
}

export function Knot({ on, size = 18 }: { on: boolean; size?: number }) {
  return (
    <Svg width={size} height={size} viewBox="0 0 18 18">
      <Circle cx={9} cy={9} r={8} fill={on ? colors.kumkum.DEFAULT : colors.paper} stroke={on ? colors.kumkum.DEFAULT : colors.line} strokeWidth={2} />
      {on && <Path d="M3.5 11L11 3.5h3L4.5 13zM7.5 15L15 7.5V10.500L10.500 15z" fill={colors.haldi.DEFAULT} />}
    </Svg>
  );
}

import Constants from 'expo-constants';
import { Platform } from 'react-native';
import { useSession } from './session';

const host = Constants.expoConfig?.hostUri?.split(':')[0];
/** In development the backend is on the same computer as Expo. In a release build set EXPO_PUBLIC_API_URL. */
export const API = (process.env.EXPO_PUBLIC_API_URL ?? `http://${Platform.OS === 'web' ? 'localhost' : (host ?? 'localhost')}:8000`).replace(/\/$/, '') + '/api/v1';
export const VERSION = Constants.expoConfig?.version ?? '0.1.0';

export class ApiError extends Error {
  constructor(public code: string, message: string, public status: number, public data: Record<string, unknown> = {}) {
    super(message);
  }
}

type Options = { method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'; body?: unknown; form?: FormData; key?: string };

export async function api<T = unknown>(path: string, { method = 'GET', body, form, key }: Options = {}): Promise<T> {
  const { token, lang, mode, deviceId } = useSession.getState();
  let res: Response;
  try {
    res = await fetch(API + path, {
      method,
      headers: {
        Accept: 'application/json', 'Accept-Language': lang, 'X-App-Version': VERSION, 'X-Platform': Platform.OS, 'X-Device-Id': deviceId, 'X-App-Mode': mode,
        ...(token ? { Authorization: `Bearer ${token}` } : {}), ...(key ? { 'Idempotency-Key': key } : {}), ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      },
      body: form ?? (body !== undefined ? JSON.stringify(body) : undefined),
    });
  } catch {
    throw new ApiError('OFFLINE', lang === 'hi' ? 'इंटरनेट नहीं मिल रहा। जाँचकर फिर कोशिश करें।' : 'No internet connection. Check it and try again.', 0);
  }
  const data = await res.json().catch(() => ({}));
  if (res.ok) return data as T;
  if (res.status === 401 && token) await useSession.getState().signOut();
  const first = data.errors && (Object.values(data.errors)[0] as string[])[0];
  throw new ApiError(data.code ?? `HTTP_${res.status}`, first ?? data.title ?? (lang === 'hi' ? 'कुछ गड़बड़ हुई। फिर कोशिश करें।' : 'Something went wrong. Try again.'), res.status, data);
}

export type Picked = { uri: string; name: string; type: string };

export async function toForm(fields: Record<string, string | undefined | null>, files: Record<string, Picked[]>): Promise<FormData> {
  const f = new FormData();
  Object.entries(fields).forEach(([k, v]) => v && f.append(k, v));
  for (const [k, list] of Object.entries(files)) {
    for (const p of list) {
      if (Platform.OS === 'web') f.append(k, await (await fetch(p.uri)).blob(), p.name);
      else f.append(k, p as unknown as Blob);
    }
  }
  return f;
}

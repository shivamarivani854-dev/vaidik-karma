import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import { create } from 'zustand';
import { createJSONStorage, persist } from 'zustand/middleware';
import type { User } from './types';

export type Mode = 'customer' | 'pandit';
/** Something a guest tried to do. It runs as soon as they log in. */
export type Pending = { path: string; method: 'POST' | 'PUT'; body: unknown; then: string };

type Session = {
  ready: boolean; token: string | null; user: User | null; lang: 'hi' | 'en'; mode: Mode; welcomed: boolean; deviceId: string; pending: Pending | null; recent: string[]; server: string | null;
  set: (s: Partial<Session>) => void;
  signIn: (token: string, user: User) => Promise<void>;
  signOut: () => Promise<void>;
};

const KEY = 'vk_token';
const web = Platform.OS === 'web';
// Phones keep the token in the system keychain, not in ordinary app storage.
const saveToken = async (t: string | null) => {
  if (web) return t ? localStorage.setItem(KEY, t) : localStorage.removeItem(KEY);
  return t ? SecureStore.setItemAsync(KEY, t) : SecureStore.deleteItemAsync(KEY);
};
const readToken = async () => (web ? localStorage.getItem(KEY) : SecureStore.getItemAsync(KEY));

export const uuid = () =>
  'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    return (c === 'x' ? r : (r & 3) | 8).toString(16);
  });

export const useSession = create<Session>()(
  persist(
    (set) => ({
      ready: false, token: null, user: null, lang: 'hi', mode: 'customer', welcomed: false, deviceId: uuid(), pending: null, recent: [], server: null,
      set: (s) => set(s),
      signIn: async (token, user) => {
        await saveToken(token);
        set({ token, user });
      },
      signOut: async () => {
        await saveToken(null);
        set({ token: null, user: null, mode: 'customer', pending: null });
      },
    }),
    {
      name: 'vk_session',
      storage: createJSONStorage(() => AsyncStorage),
      partialize: ({ user, lang, mode, welcomed, deviceId, recent, server }) => ({ user, lang, mode, welcomed, deviceId, recent, server }),
      onRehydrateStorage: () => () => {
        readToken()
          .catch(() => null)
          .then((token) => useSession.setState(token ? { token, ready: true } : { token: null, user: null, mode: 'customer', ready: true }));
      },
    },
  ),
);

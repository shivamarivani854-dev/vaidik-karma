import { useInfiniteQuery, useQuery, useQueryClient } from '@tanstack/react-query';
import { useCallback, useState } from 'react';
import { create } from 'zustand';
import { api, ApiError } from './api';
import { useSession } from './session';
import type { Cart, Config } from './types';

/** Text in the chosen language. `t` takes English and Hindi side by side, so neither can be forgotten. */
export function useT() {
  const lang = useSession((s) => s.lang);
  const t = useCallback((en: string, hi: string) => (lang === 'hi' ? hi : en), [lang]);
  /** Picks name_en or name_hi (or any other pair) from a backend object. */
  const n = useCallback((o: object | null | undefined, key = 'name'): string => ((o as Record<string, string> | null)?.[`${key}_${lang}`] ?? ''), [lang]);
  return { t, n, lang };
}

export function useGet<T>(path: string | null, opts: { every?: number; priv?: boolean; stale?: number } = {}) {
  const mode = useSession((s) => s.mode);
  const token = useSession((s) => s.token);
  return useQuery<T, ApiError>({
    queryKey: [path, mode, !!token],
    queryFn: () => api<T>(path!),
    enabled: !!path && (!opts.priv || !!token),
    refetchInterval: opts.every,
    staleTime: opts.stale ?? 5_000,
    retry: (n, e) => e.status === 0 ? n < 2 : e.status >= 500 && n < 1,
  });
}

export const useConfig = () => useGet<Config>('/config', { stale: 300_000 }).data;
export const useCart = () => useGet<Cart>('/cart', { priv: true });

export function useSetCart() {
  const qc = useQueryClient();
  const mode = useSession((s) => s.mode);
  return (c: Cart) => qc.setQueryData(['/cart', mode, true], c);
}

type ToastState = { msg: string | null; bad: boolean; show: (msg: string, bad?: boolean) => void };
let timer: ReturnType<typeof setTimeout>;
export const useToast = create<ToastState>((set) => ({
  msg: null, bad: false,
  show: (msg, bad = false) => {
    clearTimeout(timer);
    set({ msg, bad });
    timer = setTimeout(() => set({ msg: null }), 3500);
  },
}));

/** Runs a request, blocks double taps, and shows the reason if it fails. */
export function useRun() {
  const [busy, setBusy] = useState(false);
  const show = useToast((s) => s.show);
  const run = useCallback(async <T,>(work: () => Promise<T>, onError?: (e: ApiError) => boolean | void): Promise<T | undefined> => {
    setBusy(true);
    try {
      return await work();
    } catch (e) {
      const err = e as ApiError;
      if (!(onError && err instanceof ApiError && onError(err))) show(err.message, true);
      return undefined;
    } finally {
      setBusy(false);
    }
  }, [show]);
  return { busy, run };
}

const PLACES: Record<string, string> = { Home: 'घर', Temple: 'मंदिर', Hall: 'हॉल', Work: 'दफ़्तर' };
export const usePlace = () => {
  const { t } = useT();
  return (label: string) => t(label, PLACES[label] ?? label);
};

/** A long list, loaded a page at a time. Every item can be reached with "Show more". */
export function usePages<T>(path: string | null, opts: { priv?: boolean } = {}) {
  const mode = useSession((s) => s.mode);
  const token = useSession((s) => s.token);
  const q = useInfiniteQuery<{ items: T[]; next_cursor: string | null }, ApiError>({
    queryKey: [path, 'pages', mode, !!token],
    queryFn: ({ pageParam }) => api(`${path}${path!.includes('?') ? '&' : '?'}${pageParam ? `cursor=${encodeURIComponent(pageParam as string)}` : ''}`),
    initialPageParam: null, getNextPageParam: (p) => p.next_cursor ?? undefined, enabled: !!path && (!opts.priv || !!token), staleTime: 5_000,
  });
  return { ...q, data: q.data?.pages.flatMap((p) => p.items) };
}

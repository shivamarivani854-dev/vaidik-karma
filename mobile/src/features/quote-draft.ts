import { create } from 'zustand';

/** Quantities a customer changed on a quote, carried from the quote page to checkout. */
export const useQuoteDraft = create<{ id: string | null; items: { id: number; qty: number }[]; set: (id: string, items: { id: number; qty: number }[]) => void }>((set) => ({ id: null, items: [], set: (id, items) => set({ id, items }) }));

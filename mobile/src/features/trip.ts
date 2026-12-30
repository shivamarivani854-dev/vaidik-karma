import { create } from 'zustand';

type Trip = { timed: boolean | null; pujaDay: string | null; pujaTime: string | null; slotDay: string | null; slotId: number | null; pay: 'online' | 'cod'; points: boolean };
const blank: Trip = { timed: null, pujaDay: null, pujaTime: null, slotDay: null, slotId: null, pay: 'online', points: false };

/** What was chosen at checkout. Kept while the person goes back to the cart or adds an address, and cleared once they order. */
export const useTrip = create<Trip & { put: (t: Partial<Trip>) => void; clear: () => void }>((set) => ({ ...blank, put: (t) => set(t), clear: () => set(blank) }));

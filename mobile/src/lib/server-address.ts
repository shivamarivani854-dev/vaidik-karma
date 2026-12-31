/** Accepts 192.168.1.5, 192.168.1.5:8000 or a full address, and returns the full one. */
export function serverAddress(text: string): string | null {
  const m = text.trim().replace(/\/+$/, '').match(/^(https?:\/\/)?([a-z0-9.-]+)(?::(\d{2,5}))?$/i);
  if (!m || !m[2].includes('.')) return null;
  return `${m[1] ?? 'http://'}${m[2]}${m[3] ? `:${m[3]}` : m[1]?.startsWith('https') ? '' : ':8000'}`;
}

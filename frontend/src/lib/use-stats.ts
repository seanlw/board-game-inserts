import { useEffect, useState } from 'react';
import { apiGet } from '@/lib/api';
import type { Stats } from '@/lib/types';

export function useStats(): Stats | null {
  const [stats, setStats] = useState<Stats | null>(null);

  useEffect(() => {
    const controller = new AbortController();
    apiGet<Stats>('/api/stats', controller.signal).then(setStats).catch(() => {});
    return () => controller.abort();
  }, []);

  return stats;
}

import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';
import type { Game } from '@/lib/types';

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs));
}

const gameCoverColors = ['bg-teal', 'bg-violet', 'bg-pink', 'bg-coral', 'bg-primary', 'bg-violet-ink', 'bg-teal-ink'];

/** Placeholder cover tint for games without art; keyed on the BGG id so it is stable everywhere. */
export function getGameCoverClass(bggId: number): string {
  return gameCoverColors[Math.abs(bggId) % gameCoverColors.length];
}

/** Up to two initials from a game title, e.g. "Brass: Birmingham" -> "BB". */
export function getGameInitials(title: string): string {
  return title
    .split(/[\s:]+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0])
    .join('')
    .toUpperCase();
}

export function getBggGameUrl(bggId: number, isExpansion = false): string {
  return `https://boardgamegeek.com/${isExpansion ? 'boardgameexpansion' : 'boardgame'}/${bggId}`;
}

export function getBggUserUrl(username: string): string {
  return `https://boardgamegeek.com/user/${encodeURIComponent(username)}`;
}

/** A title's sort key: leading "The", "A" or "An" moves out of the way, e.g. "The Crew" sorts under C. */
export function titleSortKey(title: string): string {
  return title.trim().replace(/^(the|an?)\s+(?=\S)/i, '');
}

export function compareTitles(a: string, b: string): number {
  return titleSortKey(a).localeCompare(titleSortKey(b)) || a.localeCompare(b);
}

export function formatPlayers(game: Pick<Game, 'minPlayers' | 'maxPlayers'>): string | null {
  const { minPlayers: min, maxPlayers: max } = game;
  if (!min && !max) return null;
  if (!max || min === max) return `${min ?? max} ${(min ?? max) === 1 ? 'player' : 'players'}`;
  if (!min) return `Up to ${max} players`;
  return `${min}–${max} players`;
}

export function formatPlayTime(minutes: number | null): string | null {
  if (!minutes) return null;
  if (minutes < 120) return `${minutes} min`;
  const hours = minutes / 60;
  if (hours >= 10) return `${Math.round(hours)} hr`;
  return `${Number.isInteger(hours) ? hours : hours.toFixed(1)} hr`;
}

export function formatNumber(n: number): string {
  return new Intl.NumberFormat('en-US').format(n);
}

export function plural(n: number, one: string, many = `${one}s`): string {
  return `${formatNumber(n)} ${n === 1 ? one : many}`;
}

export function formatDateShort(date: string): string {
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(date));
}

/** "just now", "5 minutes ago", "3 days ago". */
export function timeAgo(date: string): string {
  const seconds = Math.round((new Date(date).getTime() - Date.now()) / 1000);
  if (Math.abs(seconds) < 45) return 'just now';

  const units: Array<[Intl.RelativeTimeFormatUnit, number]> = [
    ['year', 31_536_000],
    ['month', 2_592_000],
    ['week', 604_800],
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
  ];
  const rtf = new Intl.RelativeTimeFormat('en-US', { numeric: 'auto' });
  for (const [unit, size] of units) {
    if (Math.abs(seconds) >= size) return rtf.format(Math.round(seconds / size), unit);
  }
  return rtf.format(Math.round(seconds / 60), 'minute');
}

/** A short, readable version of a URL for when a link has no label: host + first path bit. */
export function shortUrl(url: string): string {
  try {
    const u = new URL(url);
    const path = decodeURIComponent(u.pathname).replace(/\/$/, '');
    const shown = path.length > 32 ? `${path.slice(0, 31)}…` : path;
    return u.hostname.replace(/^www\./, '') + shown;
  } catch {
    return url;
  }
}

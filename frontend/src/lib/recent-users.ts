const KEY = 'boardgame-inserts-recent-users';
const MAX = 5;

export function getRecentUsers(): string[] {
  try {
    const value = JSON.parse(localStorage.getItem(KEY) ?? '[]');
    return Array.isArray(value) ? value.filter((v) => typeof v === 'string').slice(0, MAX) : [];
  } catch {
    return [];
  }
}

export function addRecentUser(username: string): void {
  const list = getRecentUsers().filter((u) => u.toLowerCase() !== username.toLowerCase());
  localStorage.setItem(KEY, JSON.stringify([username, ...list].slice(0, MAX)));
}

export function removeRecentUser(username: string): void {
  localStorage.setItem(KEY, JSON.stringify(getRecentUsers().filter((u) => u !== username)));
}

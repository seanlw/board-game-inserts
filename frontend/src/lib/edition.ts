import type { Game, GameVersion } from '@/lib/types';

/**
 * The game as the user owns it: with an edition set on BGG, that edition's title,
 * year and box art replace the game's latest ones.
 */
export function withEdition<T extends Game>(game: T, version: GameVersion | null | undefined): T {
  if (!version) return game;
  return {
    ...game,
    name: version.title ?? game.name,
    yearPublished: version.year ?? game.yearPublished,
    imageUrl: version.imageUrl ?? version.thumbnailUrl ?? game.imageUrl,
    thumbnailUrl: version.thumbnailUrl ?? version.imageUrl ?? game.thumbnailUrl,
  };
}

/** "English edition · Fantasy Flight Games". */
export function editionLabel(version: GameVersion): string {
  return [version.name, version.publisher].filter(Boolean).join(' · ');
}

/** BGG stores box sizes in inches: "11.7 × 8.7 × 2.6 in (29.8 × 22.2 × 6.5 cm)". */
export function formatBox(box: NonNullable<GameVersion['box']>): string {
  const sides = [box.length, box.width, box.depth];
  const inches = sides.map((s) => s.toFixed(1)).join(' × ');
  const cm = sides.map((s) => (s * 2.54).toFixed(1)).join(' × ');
  return `${inches} in (${cm} cm)`;
}

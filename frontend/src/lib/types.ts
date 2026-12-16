export type SourceKey =
  | 'thingiverse'
  | 'printables'
  | 'makerworld'
  | 'cults3d'
  | 'myminifactory'
  | 'thangs'
  | 'bgg'
  | 'tinkercad'
  | 'youmagine'
  | 'cgtrader'
  | 'shapeways'
  | 'github'
  | 'youtube'
  | 'other';

export interface Game {
  bggId: number;
  name: string;
  type: 'boardgame' | 'boardgameexpansion';
  isExpansion: boolean;
  yearPublished: number | null;
  imageUrl: string | null;
  thumbnailUrl: string | null;
  minPlayers: number | null;
  maxPlayers: number | null;
  playingTime: number | null;
  weight: number | null;
  rating: number | null;
  rank: number | null;
  baseGameIds: number[];
}

/** The edition (BGG "version") set on the user's copy. */
export interface GameVersion {
  id: number;
  /** The game's name as BGG shows it for this edition. */
  title: string | null;
  /** The edition itself, e.g. "English edition". */
  name: string | null;
  year: number | null;
  publisher: string | null;
  language: string | null;
  imageUrl: string | null;
  thumbnailUrl: string | null;
  /** Box size in inches. */
  box: { width: number; length: number; depth: number } | null;
}

export interface CollectionStatus {
  own: boolean;
  prevOwned: boolean;
  wishlist: boolean;
  wantToPlay: boolean;
  wantToBuy: boolean;
  preordered: boolean;
  forTrade: boolean;
  userRating: number | null;
  numPlays: number;
  /** When the BGG collection entry was last modified (BGG reports no added date). */
  modifiedAt: string | null;
  /** The edition the user owns, when one is set on BGG. */
  version: GameVersion | null;
}

export interface CollectionGame extends Game {
  collection: CollectionStatus;
  entryCount: number;
  linkCount: number;
  sources: SourceKey[];
  baseGamesWithInserts: Array<{ bggId: number; name: string; entryCount: number }>;
}

export interface CatalogGame extends Game {
  entryCount: number;
  linkCount: number;
  sources: SourceKey[];
  latestAt: string | null;
}

export interface CatalogPage {
  games: CatalogGame[];
  page: number;
  lastPage: number;
  total: number;
}

export interface UserStatus {
  username: string;
  status: 'queued' | 'syncing' | 'ready' | 'failed';
  error: string | null;
  syncedAt: string | null;
  syncRequestedAt: string | null;
  gameCount: number;
  gamesWithInserts: number;
  detailsPending: number;
}

export interface InsertLink {
  id: number;
  url: string;
  source: SourceKey;
  label: string | null;
  fromComment: boolean;
  commentUsername: string | null;
}

export interface Entry {
  id: number;
  bggId: number;
  title: string;
  designer: string | null;
  excerpt: string | null;
  username: string;
  imageUrls: string[];
  thumbs: number;
  commentCount: number;
  postedAt: string | null;
  editedAt: string | null;
  geeklistUrl: string;
  links: InsertLink[];
}

export interface GameDetail {
  game: Game;
  entries: Entry[];
  baseGames: Array<{ game: Game; entries: Entry[] }>;
  expansions: Array<Game & { entryCount: number }>;
}

export interface Stats {
  games: number;
  entries: number;
  links: number;
  sources: Array<{ source: SourceKey; count: number }>;
  geeklist: { id: number; url: string; status: string; syncedAt: string | null };
}

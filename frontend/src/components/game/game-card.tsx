import { Link, useLocation } from 'react-router-dom';
import { Clock, Puzzle, Users } from 'lucide-react';
import type { Game, SourceKey } from '@/lib/types';
import { GameCover } from '@/components/game/game-cover';
import { InsertCountBadge } from '@/components/game/insert-count-badge';
import { SourceBadges } from '@/components/game/source-badge';
import { cn, formatPlayTime, formatPlayers } from '@/lib/utils';

export interface GameCardProps {
  game: Game;
  entryCount: number;
  sources: SourceKey[];
  /** Small status tag such as "Wishlist", shown on the cover. */
  tag?: string | null;
  /** E.g. "Base game has 4 designs" for an expansion without its own. */
  note?: string | null;
  /** Small muted line such as "Modified 3 days ago". */
  footnote?: string | null;
  /** The owned edition, e.g. "English edition · Fantasy Flight Games". */
  edition?: string | null;
  /** Extra router state for the game page, such as the owned edition. */
  linkState?: Record<string, unknown>;
  layout?: 'grid' | 'list';
}

export function GameCard({ game, entryCount, sources, tag, note, footnote, edition, linkState, layout = 'grid' }: GameCardProps) {
  const location = useLocation();
  const players = formatPlayers(game);
  const time = formatPlayTime(game.playingTime);
  const to = `/games/${game.bggId}`;
  const state = { ...linkState, from: location.pathname + location.search };
  const muted = entryCount === 0 && !note;

  if (layout === 'list') {
    return (
      <Link
        to={to}
        state={state}
        className="group flex items-center gap-4 rounded-xl bg-card p-3 shadow-card transition-shadow hover:shadow-card-hover"
      >
        <GameCover bggId={game.bggId} name={game.name} src={game.thumbnailUrl} className="h-16 w-16 shrink-0 rounded-lg" initialsClassName="text-lg" />
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2">
            <h3 className={cn('truncate text-[15px] font-extrabold leading-tight group-hover:text-primary-ink', muted && 'text-muted-foreground')}>
              {game.name}
            </h3>
            {game.isExpansion && <Puzzle className="h-3.5 w-3.5 shrink-0 text-violet-ink" aria-label="Expansion" />}
          </div>
          <p className="mt-0.5 truncate text-[12.5px] text-muted-foreground">
            {[game.yearPublished, players, time].filter(Boolean).join(' · ')}
            {edition && <span> · {edition}</span>}
            {note && <span className="text-violet-ink"> · {note}</span>}
            {footnote && <span> · {footnote}</span>}
          </p>
          <div className="mt-1.5 hidden sm:block">
            <SourceBadges sources={sources} max={4} />
          </div>
        </div>
        <div className="flex shrink-0 flex-col items-end gap-1.5">
          <InsertCountBadge count={entryCount} />
          {tag && <span className="text-[11px] font-bold text-muted-foreground">{tag}</span>}
        </div>
      </Link>
    );
  }

  return (
    <Link
      to={to}
      state={state}
      className="group flex flex-col overflow-hidden rounded-xl bg-card shadow-card transition-all hover:-translate-y-0.5 hover:shadow-card-hover"
    >
      <div className="relative">
        <GameCover
          bggId={game.bggId}
          name={game.name}
          src={game.thumbnailUrl ?? game.imageUrl}
          className={cn('h-40 transition-opacity', muted && 'opacity-60 group-hover:opacity-100')}
        />
        <InsertCountBadge count={entryCount} className="absolute left-2 top-2" />
        {tag && (
          <span className="absolute right-2 top-2 rounded-full bg-card/90 px-2 py-0.5 text-[11px] font-bold backdrop-blur">{tag}</span>
        )}
      </div>

      <div className="flex flex-1 flex-col gap-1.5 p-3">
        <div className="flex items-start gap-1.5">
          <h3 className="line-clamp-2 text-[14.5px] font-extrabold leading-tight group-hover:text-primary-ink">{game.name}</h3>
          {game.isExpansion && <Puzzle className="mt-0.5 h-3.5 w-3.5 shrink-0 text-violet-ink" aria-label="Expansion" />}
        </div>
        {edition && (
          <p className="truncate text-[12px] font-semibold text-muted-foreground" title={edition}>
            {[game.yearPublished, edition].filter(Boolean).join(' · ')}
          </p>
        )}
        {(players || time) && (
          <p className="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[12.5px] text-muted-foreground">
            {players && (
              <span className="inline-flex items-center gap-1">
                <Users className="h-3.5 w-3.5" /> {players}
              </span>
            )}
            {time && (
              <span className="inline-flex items-center gap-1">
                <Clock className="h-3.5 w-3.5" /> {time}
              </span>
            )}
          </p>
        )}
        {note && <p className="text-[12px] font-bold text-violet-ink">{note}</p>}
        {footnote && <p className="text-[12px] font-semibold text-muted-foreground">{footnote}</p>}
        <div className="mt-auto pt-1.5">
          <SourceBadges sources={sources} />
        </div>
      </div>
    </Link>
  );
}

export function GameCardSkeleton({ layout = 'grid' }: { layout?: 'grid' | 'list' }) {
  if (layout === 'list') {
    return <div className="h-[88px] animate-pulse rounded-xl bg-card shadow-card" />;
  }
  return (
    <div className="overflow-hidden rounded-xl bg-card shadow-card">
      <div className="h-40 animate-pulse bg-muted" />
      <div className="space-y-2 p-3">
        <div className="h-4 w-3/4 animate-pulse rounded bg-muted" />
        <div className="h-3 w-1/2 animate-pulse rounded bg-muted" />
      </div>
    </div>
  );
}

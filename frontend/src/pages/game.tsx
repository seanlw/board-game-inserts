import { useEffect, useMemo, useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import { ArrowLeft, Clock, ExternalLink, Gauge, Package, Plus, Puzzle, Star, Trophy, Users } from 'lucide-react';
import { ApiError, apiGet } from '@/lib/api';
import type { Entry, GameDetail, GameVersion, SourceKey } from '@/lib/types';
import { editionLabel, formatBox, withEdition } from '@/lib/edition';
import { sourceLabel } from '@/lib/sources';
import { cn, formatPlayTime, formatPlayers, getBggGameUrl, plural } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { ChipGroup } from '@/components/ui/chip-group';
import { GameCover } from '@/components/game/game-cover';
import { EntryCard } from '@/components/game/entry-card';

const GEEKLIST_URL = 'https://boardgamegeek.com/geeklist/186909/3d-prints-for-board-games';

function Fact({ icon: Icon, label, value }: { icon: typeof Users; label: string; value: string }) {
  return (
    <div className="flex items-center gap-2.5 rounded-lg bg-muted/60 px-3 py-2">
      <Icon className="h-4 w-4 shrink-0 text-muted-foreground" />
      <div className="leading-tight">
        <p className="text-[11px] font-bold uppercase tracking-wider text-muted-foreground">{label}</p>
        <p className="text-[14px] font-extrabold">{value}</p>
      </div>
    </div>
  );
}

function EntryGrid({ entries, source, fallbackImage }: { entries: Entry[]; source: SourceKey | 'all'; fallbackImage: string | null }) {
  const shown = source === 'all' ? entries : entries.filter((e) => e.links.some((l) => l.source === source));
  return (
    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      {shown.map((entry) => (
        <EntryCard key={entry.id} entry={entry} fallbackImage={fallbackImage} />
      ))}
    </div>
  );
}

export function GamePage() {
  const { bggId } = useParams();
  const location = useLocation();
  // Opened from a shelf, the state carries the edition the user owns.
  const { from, version } = (location.state as { from?: string; version?: GameVersion } | null) ?? {};
  const [data, setData] = useState<GameDetail | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [source, setSource] = useState<SourceKey | 'all'>('all');

  useEffect(() => {
    const controller = new AbortController();
    apiGet<GameDetail>(`/api/games/${bggId}`, controller.signal)
      .then(setData)
      .catch((e) => {
        if (!controller.signal.aborted) setError(e instanceof ApiError ? e.message : 'Could not load this game.');
      });
    return () => controller.abort();
  }, [bggId]);

  const sourceOptions = useMemo(() => {
    if (!data) return [];
    const counts = new Map<SourceKey, number>();
    for (const entry of data.entries) {
      for (const s of new Set(entry.links.map((l) => l.source))) counts.set(s, (counts.get(s) ?? 0) + 1);
    }
    return [
      { id: 'all' as const, label: 'All', count: data.entries.length },
      ...[...counts.entries()].sort((a, b) => b[1] - a[1]).map(([id, count]) => ({ id, label: sourceLabel(id), count })),
    ];
  }, [data]);

  const backLink = (
    <Link to={from ?? '/browse'} className="inline-flex items-center gap-1.5 text-sm font-bold text-muted-foreground hover:text-foreground">
      <ArrowLeft className="h-4 w-4" />
      {from?.startsWith('/u/') ? 'Back to shelf' : 'Back to browse'}
    </Link>
  );

  if (error) {
    return (
      <div className="mx-auto max-w-6xl">
        {backLink}
        <div className="mx-auto mt-16 max-w-md text-center">
          <h1 className="text-xl font-extrabold">Game not found</h1>
          <p className="mt-2 text-sm text-muted-foreground">{error}</p>
        </div>
      </div>
    );
  }

  if (!data) {
    return (
      <div className="mx-auto max-w-6xl">
        {backLink}
        <div className="mt-4 h-56 animate-pulse rounded-2xl bg-card shadow-card" />
        <div className="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {[0, 1, 2].map((i) => (
            <div key={i} className="h-96 animate-pulse rounded-xl bg-card shadow-card" />
          ))}
        </div>
      </div>
    );
  }

  const { entries, baseGames, expansions } = data;
  const game = withEdition(data.game, version);
  const facts = [
    { icon: Users, label: 'Players', value: formatPlayers(game) },
    { icon: Clock, label: 'Play time', value: formatPlayTime(game.playingTime) },
    { icon: Gauge, label: 'Weight', value: game.weight ? `${game.weight.toFixed(2)} / 5` : null },
    { icon: Star, label: 'Rating', value: game.rating ? game.rating.toFixed(1) : null },
    { icon: Trophy, label: 'BGG rank', value: game.rank ? `#${game.rank}` : null },
  ].filter((f): f is { icon: typeof Users; label: string; value: string } => f.value !== null);

  return (
    <div className="mx-auto max-w-6xl">
      {backLink}

      {/* Hero */}
      <section className="mt-4 flex flex-col gap-6 rounded-2xl bg-card p-5 shadow-card md:flex-row md:p-6">
        <GameCover
          bggId={game.bggId}
          name={game.name}
          src={game.imageUrl ?? game.thumbnailUrl}
          className="h-56 w-full shrink-0 rounded-xl md:h-52 md:w-52"
          initialsClassName="text-5xl"
        />
        <div className="flex min-w-0 flex-1 flex-col">
          <div className="flex flex-wrap items-center gap-2">
            {game.isExpansion && (
              <span className="inline-flex items-center gap-1 rounded-full bg-violet-soft px-2.5 py-0.5 text-xs font-extrabold text-violet-ink">
                <Puzzle className="h-3.5 w-3.5" /> Expansion
              </span>
            )}
            <span
              className={cn(
                'rounded-full px-2.5 py-0.5 text-xs font-extrabold',
                entries.length > 0 ? 'bg-success-soft text-success-ink' : 'bg-secondary text-muted-foreground',
              )}
            >
              {entries.length > 0 ? plural(entries.length, 'insert design') : 'No inserts yet'}
            </span>
          </div>
          <h1 className="mt-2 text-[28px] font-extrabold leading-tight tracking-tight md:text-4xl">
            {game.name}
            {game.yearPublished && <span className="ml-2 font-semibold text-muted-foreground">({game.yearPublished})</span>}
          </h1>
          {version && (
            <p className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
              <span className="inline-flex items-center gap-1.5 font-bold text-foreground">
                <Package className="h-4 w-4 text-primary-ink" /> Your edition
              </span>
              <a
                href={`https://boardgamegeek.com/boardgameversion/${version.id}`}
                target="_blank"
                rel="noopener noreferrer"
                className="font-semibold hover:text-primary-ink hover:underline"
              >
                {[editionLabel(version), version.language].filter(Boolean).join(' · ')}
              </a>
              {version.box && <span>· Box {formatBox(version.box)}</span>}
            </p>
          )}
          {facts.length > 0 && (
            <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
              {facts.map((f) => (
                <Fact key={f.label} {...f} />
              ))}
            </div>
          )}
          <div className="mt-auto flex flex-wrap gap-2 pt-5">
            <Button asChild variant="outline" size="sm">
              <a href={getBggGameUrl(game.bggId, game.isExpansion)} target="_blank" rel="noopener noreferrer">
                View on BoardGameGeek <ExternalLink />
              </a>
            </Button>
            <Button asChild variant="ghost" size="sm">
              <a href={GEEKLIST_URL} target="_blank" rel="noopener noreferrer">
                <Plus /> Add a design to the GeekList
              </a>
            </Button>
          </div>
        </div>
      </section>

      {/* Entries */}
      {entries.length > 0 ? (
        <section aria-labelledby="designs-title" className="mt-8">
          <div className="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <h2 id="designs-title" className="text-xl font-extrabold tracking-tight">
              Insert designs
            </h2>
            {sourceOptions.length > 2 && <ChipGroup label="Filter by site" value={source} onChange={setSource} options={sourceOptions} />}
          </div>
          <EntryGrid entries={entries} source={source} fallbackImage={game.thumbnailUrl ?? game.imageUrl} />
        </section>
      ) : (
        <section className="mx-auto mt-10 max-w-md text-center">
          <h2 className="text-lg font-extrabold">No inserts for this game yet</h2>
          <p className="mt-1 text-sm text-muted-foreground">
            {baseGames.length > 0
              ? 'But the base game has some below. Base game inserts often have room for expansions.'
              : 'Know of a design? Add it to the GeekList and it will show up here after the next daily sync.'}
          </p>
        </section>
      )}

      {/* Base game inserts, for expansions */}
      {baseGames.map(({ game: base, entries: baseEntries }) => (
        <section key={base.bggId} aria-label={`Inserts for ${base.name}`} className="mt-12">
          <div className="mb-4 flex flex-wrap items-baseline justify-between gap-2">
            <h2 className="text-xl font-extrabold tracking-tight">
              Inserts for the base game,{' '}
              <Link to={`/games/${base.bggId}`} state={{ from }} className="text-primary-ink hover:underline">
                {base.name}
              </Link>
            </h2>
            <span className="text-sm font-semibold text-muted-foreground">{plural(baseEntries.length, 'design')}</span>
          </div>
          <EntryGrid entries={baseEntries} source="all" fallbackImage={base.thumbnailUrl ?? base.imageUrl} />
        </section>
      ))}

      {/* Expansions with their own inserts */}
      {expansions.length > 0 && (
        <section aria-labelledby="expansions-title" className="mt-12">
          <h2 id="expansions-title" className="mb-4 text-xl font-extrabold tracking-tight">
            Expansions with inserts
          </h2>
          <div className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
            {expansions.map((exp) => (
              <Link
                key={exp.bggId}
                to={`/games/${exp.bggId}`}
                state={{ from }}
                className="group flex items-center gap-3 rounded-xl bg-card p-3 shadow-card transition-shadow hover:shadow-card-hover"
              >
                <GameCover bggId={exp.bggId} name={exp.name} src={exp.thumbnailUrl} className="h-14 w-14 shrink-0 rounded-lg" initialsClassName="text-base" />
                <div className="min-w-0">
                  <p className="truncate text-[14px] font-extrabold group-hover:text-primary-ink">{exp.name}</p>
                  <p className="text-[12.5px] font-semibold text-success-ink">{plural(exp.entryCount, 'design')}</p>
                </div>
              </Link>
            ))}
          </div>
        </section>
      )}
    </div>
  );
}

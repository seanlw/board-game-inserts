import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import { AlertTriangle, ExternalLink, LayoutGrid, List, Loader2, RefreshCw, Search, SearchX } from 'lucide-react';
import { ApiError, apiGet, apiPost } from '@/lib/api';
import type { CollectionGame, UserStatus } from '@/lib/types';
import { addRecentUser } from '@/lib/recent-users';
import { cn, compareTitles, formatNumber, getBggUserUrl, plural, timeAgo } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ChipGroup } from '@/components/ui/chip-group';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { GameCard, GameCardSkeleton } from '@/components/game/game-card';
import { SyncProgress } from '@/components/sync-progress';

type Show = 'inserts' | 'all' | 'none';
type StatusFilter = 'owned' | 'wishlist' | 'prevowned' | 'wanttoplay' | 'all';
type Sort = 'name' | 'added' | 'inserts' | 'rank' | 'rating' | 'myrating' | 'plays';
type View = 'grid' | 'list';

const statusOptions: Array<{ id: StatusFilter; label: string }> = [
  { id: 'owned', label: 'Owned' },
  { id: 'wishlist', label: 'Wishlist' },
  { id: 'prevowned', label: 'Previously owned' },
  { id: 'wanttoplay', label: 'Want to play' },
  { id: 'all', label: 'Everything' },
];

const sortOptions: Array<{ id: Sort; label: string }> = [
  { id: 'name', label: 'Title (A–Z)' },
  { id: 'added', label: 'Recently added' },
  { id: 'inserts', label: 'Most designs' },
  { id: 'rank', label: 'BGG rank' },
  { id: 'rating', label: 'BGG rating' },
  { id: 'myrating', label: 'My rating' },
  { id: 'plays', label: 'Most played' },
];

const playerOptions = ['any', '1', '2', '3', '4', '5', '6'] as const;

function matchesStatus(game: CollectionGame, filter: StatusFilter): boolean {
  const c = game.collection;
  switch (filter) {
    case 'owned':
      return c.own;
    case 'wishlist':
      return c.wishlist || c.wantToBuy || c.preordered;
    case 'prevowned':
      return c.prevOwned;
    case 'wanttoplay':
      return c.wantToPlay;
    default:
      return true;
  }
}

function fitsPlayers(game: CollectionGame, players: string): boolean {
  if (players === 'any') return true;
  const n = Number(players);
  const min = game.minPlayers ?? game.maxPlayers;
  const max = game.maxPlayers ?? game.minPlayers;
  if (min == null || max == null) return false;
  return n === 6 ? max >= 6 : min <= n && max >= n;
}

function statusTag(game: CollectionGame): string | null {
  const c = game.collection;
  if (c.own) return null;
  if (c.preordered) return 'Preordered';
  if (c.wishlist || c.wantToBuy) return 'Wishlist';
  if (c.prevOwned) return 'Prev. owned';
  if (c.wantToPlay) return 'Want to play';
  if (c.forTrade) return 'For trade';
  return null;
}

function sortGames(games: CollectionGame[], sort: Sort): CollectionGame[] {
  const byName = (a: CollectionGame, b: CollectionGame) => compareTitles(a.name, b.name);
  const desc = (pick: (g: CollectionGame) => number | null) => (a: CollectionGame, b: CollectionGame) =>
    (pick(b) ?? -1) - (pick(a) ?? -1) || byName(a, b);

  const sorted = [...games];
  switch (sort) {
    case 'added':
      // ISO timestamps sort as text; games without one go last.
      return sorted.sort(
        (a, b) => (b.collection.addedAt ?? '').localeCompare(a.collection.addedAt ?? '') || byName(a, b),
      );
    case 'inserts':
      return sorted.sort(desc((g) => g.entryCount));
    case 'rank':
      return sorted.sort((a, b) => (a.rank ?? Infinity) - (b.rank ?? Infinity) || byName(a, b));
    case 'rating':
      return sorted.sort(desc((g) => g.rating));
    case 'myrating':
      return sorted.sort(desc((g) => g.collection.userRating));
    case 'plays':
      return sorted.sort(desc((g) => g.collection.numPlays));
    default:
      return sorted.sort(byName);
  }
}

function StatTile({ label, value, children }: { label: string; value: string; children?: ReactNode }) {
  return (
    <div className="rounded-xl bg-card p-4 shadow-card">
      <p className="text-[12px] font-bold uppercase tracking-wider text-muted-foreground">{label}</p>
      <p className="mt-1 text-2xl font-extrabold tracking-tight tabular-nums">{value}</p>
      {children}
    </div>
  );
}

export function CollectionPage() {
  const { username = '' } = useParams();
  const [searchParams, setSearchParams] = useSearchParams();
  const [status, setStatus] = useState<UserStatus | null>(null);
  const [games, setGames] = useState<CollectionGame[] | null>(null);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);
  const pollRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const q = searchParams.get('q') ?? '';
  const show = (searchParams.get('show') as Show) || 'inserts';
  const statusFilter = (searchParams.get('status') as StatusFilter) || 'owned';
  const players = searchParams.get('players') || 'any';
  const sort = (searchParams.get('sort') as Sort) || 'name';
  const view = (searchParams.get('view') as View) || 'grid';

  const setParam = useCallback(
    (key: string, value: string, fallback: string) => {
      setSearchParams(
        (prev) => {
          const next = new URLSearchParams(prev);
          if (value === fallback || value === '') next.delete(key);
          else next.set(key, value);
          return next;
        },
        { replace: true },
      );
    },
    [setSearchParams],
  );

  // Status: looked up on load (which starts a sync when needed), then polled while BGG works.
  const loadStatus = useCallback(
    () =>
      apiGet<UserStatus>(`/api/users/${encodeURIComponent(username)}`).then(
        (next) => {
          setStatus(next);
          setLoadError(null);
          if (next.status !== 'failed' || next.syncedAt) addRecentUser(next.username);
        },
        (e) => setLoadError(e instanceof ApiError ? e.message : 'Something went wrong.'),
      ),
    [username],
  );

  useEffect(() => {
    loadStatus();
  }, [loadStatus]);

  const busy = status?.status === 'queued' || status?.status === 'syncing';
  const detailsPending = status?.detailsPending ?? 0;

  useEffect(() => {
    if (!status || (!busy && detailsPending === 0)) return;
    pollRef.current = setTimeout(loadStatus, busy ? 2500 : 6000);
    return () => {
      if (pollRef.current) clearTimeout(pollRef.current);
    };
  }, [status, busy, detailsPending, loadStatus]);

  // Games: fetched once there's a synced collection, and again when a sync or the
  // background game-details fetch moves on.
  const gamesKey = status?.syncedAt ? `${status.syncedAt}|${detailsPending}` : null;
  useEffect(() => {
    if (!gamesKey) return;
    const controller = new AbortController();
    apiGet<{ games: CollectionGame[] }>(`/api/users/${encodeURIComponent(username)}/games`, controller.signal)
      .then((data) => setGames(data.games))
      .catch((e) => {
        if (!controller.signal.aborted) setLoadError(e instanceof ApiError ? e.message : 'Could not load games.');
      });
    return () => controller.abort();
  }, [gamesKey, username]);

  async function refresh() {
    setRefreshing(true);
    try {
      setStatus(await apiPost<UserStatus>(`/api/users/${encodeURIComponent(username)}/sync`));
    } catch (e) {
      setLoadError(e instanceof ApiError ? e.message : 'Could not refresh.');
    } finally {
      setRefreshing(false);
    }
  }

  const inStatus = useMemo(() => (games ?? []).filter((g) => matchesStatus(g, statusFilter)), [games, statusFilter]);

  const statusCounts = useMemo(() => {
    const counts = {} as Record<StatusFilter, number>;
    for (const option of statusOptions) counts[option.id] = (games ?? []).filter((g) => matchesStatus(g, option.id)).length;
    return counts;
  }, [games]);

  const results = useMemo(() => {
    const needle = q.trim().toLowerCase();
    const filtered = inStatus.filter(
      (g) =>
        (show === 'all' || (show === 'inserts' ? g.entryCount > 0 : g.entryCount === 0)) &&
        fitsPlayers(g, players) &&
        (!needle || g.name.toLowerCase().includes(needle)),
    );
    return sortGames(filtered, sort);
  }, [inStatus, show, players, q, sort]);

  const withInserts = inStatus.filter((g) => g.entryCount > 0);
  const designCount = withInserts.reduce((sum, g) => sum + g.entryCount, 0);
  const siteCount = new Set(withInserts.flatMap((g) => g.sources)).size;
  const coverage = inStatus.length ? Math.round((withInserts.length / inStatus.length) * 100) : 0;
  const displayName = status?.username ?? username;

  // --- First load / first sync / hard failure ---
  if (loadError && !status) {
    return <ErrorState title="Couldn't load this shelf" message={loadError} onRetry={loadStatus} />;
  }
  if (!status) {
    return <PageSkeleton />;
  }
  if (!status.syncedAt) {
    if (status.status === 'failed') {
      return (
        <ErrorState
          title={`We couldn't load ${displayName}'s collection`}
          message={status.error ?? 'BoardGameGeek returned an error.'}
          hint="Check the spelling of the username, and that the collection isn't set to private on BoardGameGeek."
          onRetry={refresh}
          retrying={refreshing}
        />
      );
    }
    return <SyncProgress username={displayName} />;
  }

  return (
    <div className="mx-auto max-w-6xl">
      {/* Header */}
      <header className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div className="flex items-center gap-3">
          <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-violet text-xl font-extrabold uppercase text-white">
            {displayName.slice(0, 1)}
          </span>
          <div className="min-w-0">
            <h1 className="truncate text-2xl font-extrabold tracking-tight lg:text-[28px]">{displayName}'s shelf</h1>
            <p className="flex flex-wrap items-center gap-x-2 text-[13px] font-semibold text-muted-foreground">
              <span>{plural(status.gameCount, 'game')}</span>
              <span aria-hidden="true">·</span>
              <span>{busy ? 'Refreshing from BGG…' : `Synced ${timeAgo(status.syncedAt)}`}</span>
              <span aria-hidden="true">·</span>
              <a href={getBggUserUrl(displayName)} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 hover:text-foreground">
                BGG profile <ExternalLink className="h-3 w-3" />
              </a>
            </p>
          </div>
        </div>
        <Button variant="outline" onClick={refresh} disabled={busy || refreshing} className="h-11 self-start lg:self-auto">
          <RefreshCw className={cn((busy || refreshing) && 'animate-spin')} />
          {busy ? 'Refreshing…' : 'Refresh from BGG'}
        </Button>
      </header>

      {status.status === 'failed' && status.error && (
        <div className="mt-4 flex items-start gap-3 rounded-xl bg-warning-soft p-4 text-sm text-warning-ink">
          <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
          <p>
            <span className="font-extrabold">The last refresh didn't work.</span> {status.error} Showing the collection from {timeAgo(status.syncedAt)}.
          </p>
        </div>
      )}

      {/* Summary */}
      <section aria-label="Summary" className="mt-6 grid gap-3 sm:grid-cols-3">
        <StatTile label="Games with inserts" value={games ? `${withInserts.length} of ${inStatus.length}` : '…'}>
          <div className="mt-2.5 h-2 overflow-hidden rounded-full bg-muted">
            <div className="h-full rounded-full bg-success transition-all" style={{ width: `${coverage}%` }} />
          </div>
        </StatTile>
        <StatTile label="Designs to print" value={games ? formatNumber(designCount) : '…'} />
        <StatTile label="From" value={games ? plural(siteCount, 'site') : '…'} />
      </section>

      {detailsPending > 0 && (
        <p className="mt-3 flex items-center gap-2 text-[13px] font-semibold text-muted-foreground" role="status">
          <Loader2 className="h-3.5 w-3.5 animate-spin" />
          Fetching player counts and rankings for {plural(detailsPending, 'game')} from BGG…
        </p>
      )}

      {/* Filters: stick under the top bar */}
      <div className="sticky top-16 z-20 -mx-4 mt-6 space-y-3 bg-background/95 px-4 pb-3 pt-2 backdrop-blur-md lg:-mx-8 lg:px-8">
        <div className="flex gap-2">
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-muted-foreground" />
            <Input
              type="search"
              aria-label="Search games"
              placeholder="Search games"
              value={q}
              onChange={(e) => setParam('q', e.target.value, '')}
              className="pl-11"
            />
          </div>
          <div className="hidden rounded-md border bg-card p-1 sm:flex" role="radiogroup" aria-label="Layout">
            {(['grid', 'list'] as const).map((v) => {
              const Icon = v === 'grid' ? LayoutGrid : List;
              return (
                <button
                  key={v}
                  type="button"
                  role="radio"
                  aria-checked={view === v}
                  aria-label={v === 'grid' ? 'Grid' : 'List'}
                  onClick={() => setParam('view', v, 'grid')}
                  className={cn(
                    'flex w-10 items-center justify-center rounded-[6px] transition-colors',
                    view === v ? 'bg-primary-soft text-primary-ink' : 'text-muted-foreground hover:text-foreground',
                  )}
                >
                  <Icon className="h-[18px] w-[18px]" />
                </button>
              );
            })}
          </div>
        </div>

        <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
          <ChipGroup<Show>
            label="Inserts"
            value={show}
            onChange={(v) => setParam('show', v, 'inserts')}
            options={[
              { id: 'inserts', label: 'With inserts', count: withInserts.length },
              { id: 'all', label: 'All games', count: inStatus.length },
              { id: 'none', label: 'No inserts yet', count: inStatus.length - withInserts.length },
            ]}
          />
          <div className="grid grid-cols-3 gap-2 lg:flex">
            <Select value={statusFilter} onValueChange={(v) => setParam('status', v, 'owned')}>
              <SelectTrigger aria-label="Collection status" className="h-10 lg:w-[170px]">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {statusOptions.map((o) => (
                  <SelectItem key={o.id} value={o.id}>
                    {o.label} ({statusCounts[o.id] ?? 0})
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            <Select value={players} onValueChange={(v) => setParam('players', v, 'any')}>
              <SelectTrigger aria-label="Player count" className="h-10 lg:w-[140px]">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {playerOptions.map((p) => (
                  <SelectItem key={p} value={p}>
                    {p === 'any' ? 'Any players' : p === '6' ? '6+ players' : `${p} ${p === '1' ? 'player' : 'players'}`}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            <Select value={sort} onValueChange={(v) => setParam('sort', v, 'name')}>
              <SelectTrigger aria-label="Sort by" className="h-10 lg:w-[170px]">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {sortOptions.map((o) => (
                  <SelectItem key={o.id} value={o.id}>
                    {o.label}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
        </div>
      </div>

      {/* Results */}
      {!games ? (
        <div className="mt-2 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
          {Array.from({ length: 8 }, (_, i) => (
            <GameCardSkeleton key={i} />
          ))}
        </div>
      ) : results.length === 0 ? (
        <EmptyResults
          filtered={q !== '' || players !== 'any'}
          show={show}
          statusEmpty={inStatus.length === 0}
          onClear={() => setSearchParams({}, { replace: true })}
        />
      ) : (
        <>
          <p className="mb-3 mt-1 text-[13px] font-semibold text-muted-foreground">
            {plural(results.length, 'game')}
            {sort === 'added' && (
              <span className="font-medium"> · by when each game was added or last changed in your BGG collection</span>
            )}
          </p>
          <div className={cn(view === 'grid' ? 'grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4' : 'flex flex-col gap-2.5')}>
            {results.map((game) => {
              const base = game.entryCount === 0 ? game.baseGamesWithInserts[0] : undefined;
              return (
                <GameCard
                  key={game.bggId}
                  game={game}
                  entryCount={game.entryCount}
                  sources={game.sources}
                  layout={view}
                  tag={statusFilter === 'owned' ? null : statusTag(game)}
                  note={base ? `Base game has ${plural(base.entryCount, 'design')}` : null}
                  footnote={sort === 'added' && game.collection.addedAt ? `Added ${timeAgo(game.collection.addedAt)}` : null}
                />
              );
            })}
          </div>
        </>
      )}
    </div>
  );
}

function EmptyResults({ filtered, show, statusEmpty, onClear }: { filtered: boolean; show: Show; statusEmpty: boolean; onClear: () => void }) {
  let title = 'No games match';
  let body = 'Try a different search or clear the filters.';
  if (statusEmpty) {
    title = 'Nothing here';
    body = 'No games in your collection have this status on BoardGameGeek.';
  } else if (!filtered && show === 'inserts') {
    title = 'No inserts for these games yet';
    body = 'None of these games are on the GeekList. Browse the catalog for ideas, or add a design you know of to the GeekList.';
  } else if (!filtered && show === 'none') {
    title = 'Every game is covered';
    body = 'All of these games have at least one insert design. Nice shelf.';
  }

  return (
    <div className="mx-auto mt-10 flex max-w-sm flex-col items-center text-center">
      <span className="flex h-14 w-14 items-center justify-center rounded-xl bg-muted text-muted-foreground">
        <SearchX className="h-7 w-7" />
      </span>
      <h2 className="mt-4 text-lg font-extrabold">{title}</h2>
      <p className="mt-1 text-sm text-muted-foreground">{body}</p>
      <div className="mt-5 flex gap-2">
        {filtered && (
          <Button variant="outline" onClick={onClear}>
            Clear filters
          </Button>
        )}
        <Button asChild variant="soft">
          <Link to="/browse">Browse all inserts</Link>
        </Button>
      </div>
    </div>
  );
}

function ErrorState({
  title,
  message,
  hint,
  onRetry,
  retrying,
}: {
  title: string;
  message: string;
  hint?: string;
  onRetry: () => void;
  retrying?: boolean;
}) {
  return (
    <div className="mx-auto mt-10 flex max-w-md flex-col items-center text-center">
      <span className="flex h-14 w-14 items-center justify-center rounded-xl bg-destructive/10 text-destructive">
        <AlertTriangle className="h-7 w-7" />
      </span>
      <h1 className="mt-4 text-xl font-extrabold">{title}</h1>
      <p className="mt-2 text-sm text-muted-foreground">{message}</p>
      {hint && <p className="mt-2 text-sm text-muted-foreground">{hint}</p>}
      <div className="mt-6 flex gap-2">
        <Button onClick={onRetry} disabled={retrying}>
          <RefreshCw className={cn(retrying && 'animate-spin')} />
          Try again
        </Button>
        <Button asChild variant="outline">
          <Link to="/">Use another username</Link>
        </Button>
      </div>
    </div>
  );
}

function PageSkeleton() {
  return (
    <div className="mx-auto max-w-6xl">
      <div className="flex items-center gap-3">
        <div className="h-12 w-12 animate-pulse rounded-lg bg-muted" />
        <div className="space-y-2">
          <div className="h-6 w-48 animate-pulse rounded bg-muted" />
          <div className="h-4 w-32 animate-pulse rounded bg-muted" />
        </div>
      </div>
      <div className="mt-6 grid gap-3 sm:grid-cols-3">
        {[0, 1, 2].map((i) => (
          <div key={i} className="h-[92px] animate-pulse rounded-xl bg-card shadow-card" />
        ))}
      </div>
      <div className="mt-8 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
        {Array.from({ length: 8 }, (_, i) => (
          <GameCardSkeleton key={i} />
        ))}
      </div>
    </div>
  );
}

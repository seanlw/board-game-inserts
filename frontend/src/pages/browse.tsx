import { useCallback, useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Compass, Loader2, Search, SearchX } from 'lucide-react';
import { ApiError, apiGet } from '@/lib/api';
import type { CatalogGame, CatalogPage, SourceKey } from '@/lib/types';
import { FILTER_SOURCES, sourceLabel } from '@/lib/sources';
import { useStats } from '@/lib/use-stats';
import { formatNumber, plural, timeAgo } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ChipGroup } from '@/components/ui/chip-group';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { GameCard, GameCardSkeleton } from '@/components/game/game-card';

type Sort = 'popular' | 'recent' | 'name' | 'rank';
type TypeFilter = 'all' | 'boardgame' | 'boardgameexpansion';

const sortOptions: Array<{ id: Sort; label: string }> = [
  { id: 'popular', label: 'Most thumbed' },
  { id: 'recent', label: 'Recently added' },
  { id: 'rank', label: 'BGG rank' },
  { id: 'name', label: 'Name' },
];

interface Query {
  q: string;
  source: SourceKey | 'all';
  sort: Sort;
  type: TypeFilter;
}

function catalogUrl(query: Query, pageNumber: number): string {
  const params = new URLSearchParams({ sort: query.sort, page: String(pageNumber) });
  if (query.q) params.set('q', query.q);
  if (query.source !== 'all') params.set('source', query.source);
  if (query.type !== 'all') params.set('type', query.type);
  return `/api/catalog?${params}`;
}

interface Results extends CatalogPage {
  /** The query these results belong to; anything else on screen is stale. */
  key: string;
}

export function BrowsePage() {
  const stats = useStats();
  const [searchParams, setSearchParams] = useSearchParams();
  const q = searchParams.get('q') ?? '';
  const source = (searchParams.get('source') as SourceKey | null) ?? 'all';
  const sort = (searchParams.get('sort') as Sort) || 'popular';
  const type = (searchParams.get('type') as TypeFilter) || 'all';

  const query: Query = { q, source, sort, type };
  const queryKey = JSON.stringify(query);

  const [search, setSearch] = useState(q);
  const [results, setResults] = useState<Results | null>(null);
  const [loadingMore, setLoadingMore] = useState(false);
  const [error, setError] = useState<{ key: string; message: string } | null>(null);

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

  // Debounce typing into the URL (and so into the request).
  useEffect(() => {
    const timer = setTimeout(() => {
      if (search.trim() !== q) setParam('q', search.trim(), '');
    }, 300);
    return () => clearTimeout(timer);
  }, [search, q, setParam]);

  useEffect(() => {
    const controller = new AbortController();
    const current: Query = JSON.parse(queryKey);
    apiGet<CatalogPage>(catalogUrl(current, 1), controller.signal)
      .then((data) => setResults({ ...data, key: queryKey }))
      .catch((e) => {
        if (!controller.signal.aborted) {
          setError({ key: queryKey, message: e instanceof ApiError ? e.message : 'Could not load the catalog.' });
        }
      });
    return () => controller.abort();
  }, [queryKey]);

  const current = results?.key === queryKey ? results : null;
  const games: CatalogGame[] | null = current?.games ?? null;
  const errorMessage = error?.key === queryKey ? error.message : null;

  async function loadMore() {
    if (!current) return;
    setLoadingMore(true);
    try {
      const data = await apiGet<CatalogPage>(catalogUrl(query, current.page + 1));
      setResults((prev) => (prev && prev.key === queryKey ? { ...data, key: queryKey, games: [...prev.games, ...data.games] } : prev));
    } catch (e) {
      setError({ key: queryKey, message: e instanceof ApiError ? e.message : 'Could not load more games.' });
    } finally {
      setLoadingMore(false);
    }
  }

  const sourceOptions = [
    { id: 'all' as const, label: 'All sites' },
    ...FILTER_SOURCES.map((id) => ({ id, label: sourceLabel(id) })),
  ];

  return (
    <div className="mx-auto max-w-6xl">
      <header className="flex items-center gap-3">
        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-teal text-white">
          <Compass className="h-6 w-6" />
        </span>
        <div>
          <h1 className="text-2xl font-extrabold tracking-tight lg:text-[28px]">Browse all inserts</h1>
          <p className="text-[13px] font-semibold text-muted-foreground">
            {stats
              ? `${formatNumber(stats.entries)} designs for ${formatNumber(stats.games)} games${stats.geeklist.syncedAt ? ` · updated ${timeAgo(stats.geeklist.syncedAt)}` : ''}`
              : 'Loading catalog…'}
          </p>
        </div>
      </header>

      <div className="sticky top-16 z-20 -mx-4 mt-6 space-y-3 bg-background/95 px-4 pb-3 pt-2 backdrop-blur-md lg:-mx-8 lg:px-8">
        <div className="flex flex-col gap-2 sm:flex-row">
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-muted-foreground" />
            <Input
              type="search"
              aria-label="Search games"
              placeholder="Search for a game"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="pl-11"
            />
          </div>
          <div className="grid grid-cols-2 gap-2 sm:flex">
            <Select value={type} onValueChange={(v) => setParam('type', v, 'all')}>
              <SelectTrigger aria-label="Game type" className="sm:w-[160px]">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">All types</SelectItem>
                <SelectItem value="boardgame">Base games</SelectItem>
                <SelectItem value="boardgameexpansion">Expansions</SelectItem>
              </SelectContent>
            </Select>
            <Select value={sort} onValueChange={(v) => setParam('sort', v, 'popular')}>
              <SelectTrigger aria-label="Sort by" className="sm:w-[160px]">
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
        <ChipGroup<SourceKey | 'all'> label="Site" value={source} onChange={(v) => setParam('source', v, 'all')} options={sourceOptions} />
      </div>

      {errorMessage && <p className="mt-4 text-sm font-semibold text-destructive">{errorMessage}</p>}

      {!games ? (
        !errorMessage && (
          <div className="mt-2 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
            {Array.from({ length: 12 }, (_, i) => (
              <GameCardSkeleton key={i} />
            ))}
          </div>
        )
      ) : games.length === 0 ? (
        <div className="mx-auto mt-10 flex max-w-sm flex-col items-center text-center">
          <span className="flex h-14 w-14 items-center justify-center rounded-xl bg-muted text-muted-foreground">
            <SearchX className="h-7 w-7" />
          </span>
          <h2 className="mt-4 text-lg font-extrabold">No games found</h2>
          <p className="mt-1 text-sm text-muted-foreground">
            {stats && stats.entries === 0
              ? 'The catalog is still being imported from BoardGameGeek. Check back in a few minutes.'
              : 'Try another name, or a different site.'}
          </p>
        </div>
      ) : (
        <>
          <p className="mb-3 mt-1 text-[13px] font-semibold text-muted-foreground">{plural(current?.total ?? 0, 'game')}</p>
          <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
            {games.map((game) => (
              <GameCard key={game.bggId} game={game} entryCount={game.entryCount} sources={game.sources} />
            ))}
          </div>
          {current && current.page < current.lastPage && (
            <div className="mt-8 flex justify-center">
              <Button variant="outline" onClick={loadMore} disabled={loadingMore} className="min-w-[180px]">
                {loadingMore && <Loader2 className="animate-spin" />}
                Show more games
              </Button>
            </div>
          )}
        </>
      )}
    </div>
  );
}

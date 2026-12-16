import { useState } from 'react';
import { Link } from 'react-router-dom';
import type { LucideIcon } from 'lucide-react';
import { ArrowRight, Compass, Layers, Library, Printer, Search, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Logo } from '@/components/ui/logo';
import { UsernameForm } from '@/components/username-form';
import { SourceBadge } from '@/components/game/source-badge';
import { getRecentUsers, removeRecentUser } from '@/lib/recent-users';
import { SOURCES } from '@/lib/sources';
import { useStats } from '@/lib/use-stats';
import { cn, formatNumber } from '@/lib/utils';

interface Step {
  icon: LucideIcon;
  title: string;
  body: string;
  tileClassName: string;
}

const steps: Step[] = [
  {
    icon: Library,
    title: 'Bring your collection',
    body: 'Enter your BoardGameGeek username. Your owned games, wishlist and the rest come straight from BGG.',
    tileClassName: 'bg-primary',
  },
  {
    icon: Search,
    title: 'Match against the GeekList',
    body: 'Every game is checked against the community "3D Prints for Board Games" GeekList, thousands of entries strong.',
    tileClassName: 'bg-teal',
  },
  {
    icon: Printer,
    title: 'Pick a design and print',
    body: 'See every insert, organizer and upgrade for each game, with links to Thingiverse, Printables, MakerWorld and more.',
    tileClassName: 'bg-violet',
  },
];

/** Decorative product preview: a game card with its insert designs, like the real ones. */
function ShelfPreview() {
  const rows: Array<{ name: string; count: number; color: string; sources: Array<keyof typeof SOURCES> }> = [
    { name: 'Wingspan', count: 12, color: 'bg-teal', sources: ['thingiverse', 'printables'] },
    { name: 'Brass: Birmingham', count: 7, color: 'bg-coral', sources: ['makerworld', 'thingiverse'] },
    { name: 'Root', count: 9, color: 'bg-violet', sources: ['printables', 'cults3d'] },
  ];

  return (
    <div aria-hidden="true" className="mx-auto w-full max-w-sm px-6 sm:px-0">
      <div className="relative">
        <div className="absolute -left-5 -top-5 h-24 w-24 rotate-[-12deg] rounded-[26px] bg-violet/90" />
        <div className="absolute -bottom-5 -right-4 h-20 w-20 rotate-[14deg] rounded-[22px] bg-coral/90" />
        <div className="relative overflow-hidden rounded-2xl bg-primary p-5 text-left text-primary-foreground shadow-primary-lg">
          <span className="absolute -right-8 -top-9 h-32 w-32 rotate-[18deg] rounded-[30px] bg-white/[0.12]" />
          <span className="inline-flex rounded-full bg-black/15 px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wider">
            Your shelf · 38 of 52 covered
          </span>
          <div className="relative mt-4 flex flex-col gap-2.5">
            {rows.map((row) => (
              <div key={row.name} className="flex items-center gap-3 rounded-xl bg-white/95 p-2.5 text-foreground dark:bg-card">
                <span className={cn('flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-sm font-extrabold text-white', row.color)}>
                  {row.name
                    .split(/[\s:]+/)
                    .slice(0, 2)
                    .map((w) => w[0])
                    .join('')}
                </span>
                <div className="min-w-0 flex-1">
                  <p className="truncate text-[14px] font-extrabold">{row.name}</p>
                  <div className="mt-1 flex gap-1">
                    {row.sources.map((s) => (
                      <SourceBadge key={s} source={s} />
                    ))}
                  </div>
                </div>
                <span className="inline-flex items-center gap-1 rounded-full bg-success px-2 py-1 text-[11px] font-extrabold text-white">
                  <Layers className="h-3 w-3" /> {row.count}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}

function RecentUsers() {
  const [users, setUsers] = useState(getRecentUsers);
  if (users.length === 0) return null;

  return (
    <div className="mt-4 flex flex-wrap items-center justify-center gap-2 lg:justify-start">
      <span className="text-[13px] font-semibold text-muted-foreground">Recent:</span>
      {users.map((user) => (
        <span key={user} className="inline-flex items-center rounded-full border bg-card text-[13px] font-bold">
          <Link to={`/u/${encodeURIComponent(user)}`} className="py-1 pl-3 pr-1.5 hover:text-primary-ink">
            {user}
          </Link>
          <button
            type="button"
            onClick={() => {
              removeRecentUser(user);
              setUsers(getRecentUsers());
            }}
            className="mr-1 rounded-full p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
            aria-label={`Forget ${user}`}
          >
            <X className="h-3 w-3" />
          </button>
        </span>
      ))}
    </div>
  );
}

export function HomePage() {
  const stats = useStats();
  const statItems = [
    { label: 'Games with inserts', value: stats?.games },
    { label: 'Insert designs', value: stats?.entries },
    { label: 'Download links', value: stats?.links },
  ];

  return (
    <div className="mx-auto max-w-6xl overflow-x-clip">
      {/* Hero */}
      <section className="grid items-center gap-12 py-8 md:py-14 lg:grid-cols-[1.1fr_1fr] lg:gap-16">
        <div className="text-center lg:text-left">
          <span className="inline-flex items-center gap-2 rounded-full bg-primary-soft px-3 py-1.5 text-xs font-extrabold uppercase tracking-wider text-primary-ink">
            <Logo className="h-4 w-4" />
            Board Game Inserts
          </span>
          <h1 className="mt-5 text-[40px] font-extrabold leading-[1.05] tracking-tight md:text-6xl">
            Every game on your shelf, <span className="text-primary">organized.</span>
          </h1>
          <p className="mx-auto mt-5 max-w-xl text-lg text-muted-foreground lg:mx-0">
            See which of your BoardGameGeek games have 3D-printable inserts and organizers, and where to download them.
          </p>
          <UsernameForm size="lg" className="mx-auto mt-8 max-w-xl lg:mx-0" />
          <RecentUsers />
        </div>
        <ShelfPreview />
      </section>

      {/* Numbers */}
      <section aria-label="Catalog size" className="grid grid-cols-3 gap-3 md:gap-4">
        {statItems.map((item) => (
          <div key={item.label} className="rounded-xl bg-card p-4 text-center shadow-card md:p-6">
            <p className="text-2xl font-extrabold tracking-tight tabular-nums md:text-4xl">
              {item.value === undefined ? <span className="inline-block h-8 w-16 animate-pulse rounded bg-muted align-middle md:h-10 md:w-24" /> : formatNumber(item.value)}
            </p>
            <p className="mt-1 text-[12px] font-bold text-muted-foreground md:text-sm">{item.label}</p>
          </div>
        ))}
      </section>

      {/* How it works */}
      <section aria-labelledby="how-title" className="py-10 md:py-14">
        <h2 id="how-title" className="text-center text-[28px] font-extrabold tracking-tight md:text-4xl">
          How it works
        </h2>
        <div className="mt-8 grid gap-4 md:grid-cols-3">
          {steps.map(({ icon: Icon, title, body, tileClassName }, i) => (
            <div key={title} className="rounded-xl bg-card p-5 shadow-card">
              <div className="flex items-center justify-between">
                <span className={cn('flex h-11 w-11 items-center justify-center rounded-lg text-white', tileClassName)}>
                  <Icon className="h-[22px] w-[22px]" />
                </span>
                <span className="text-3xl font-extrabold text-muted/80 dark:text-muted">{i + 1}</span>
              </div>
              <h3 className="mt-4 text-[17px] font-extrabold">{title}</h3>
              <p className="mt-1.5 text-sm leading-relaxed text-muted-foreground">{body}</p>
            </div>
          ))}
        </div>
      </section>

      {/* Sources */}
      {stats && stats.sources.length > 0 && (
        <section aria-labelledby="sources-title" className="pb-10 text-center">
          <h2 id="sources-title" className="text-sm font-extrabold uppercase tracking-wider text-muted-foreground">
            Designs from
          </h2>
          <div className="mt-4 flex flex-wrap justify-center gap-2">
            {stats.sources
              .filter((s) => s.source !== 'other')
              .slice(0, 9)
              .map((s) => (
                <Link
                  key={s.source}
                  to={`/browse?source=${s.source}`}
                  className={cn('inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-[13px] font-extrabold transition-opacity hover:opacity-80', SOURCES[s.source].badgeClass)}
                >
                  {SOURCES[s.source].label}
                  <span className="tabular-nums opacity-70">{formatNumber(s.count)}</span>
                </Link>
              ))}
          </div>
        </section>
      )}

      {/* Closing call to action */}
      <section className="relative my-8 overflow-hidden rounded-2xl bg-primary px-6 py-12 text-center text-primary-foreground md:py-16">
        <span aria-hidden="true" className="absolute -left-10 -top-12 h-40 w-40 rotate-[18deg] rounded-[38px] bg-white/10" />
        <span aria-hidden="true" className="absolute -bottom-14 -right-8 h-44 w-44 -rotate-[12deg] rounded-[40px] bg-white/10" />
        <h2 className="relative text-[26px] font-extrabold tracking-tight md:text-4xl">Just looking around?</h2>
        <p className="relative mx-auto mt-3 max-w-md text-[15px] font-medium">
          Browse the whole catalog of insert designs, no username needed.
        </p>
        <Button asChild size="lg" variant="secondary" className="relative mt-6 h-[52px] bg-white px-7 text-base font-extrabold text-primary-ink hover:bg-white/90">
          <Link to="/browse">
            <Compass className="!size-5" />
            Browse all inserts
            <ArrowRight className="!size-5" />
          </Link>
        </Button>
      </section>
    </div>
  );
}

import { NavLink, useLocation } from 'react-router-dom';
import { Compass, Library } from 'lucide-react';
import { ThemeToggle } from '@/components/theme-toggle';
import { Brand } from '@/components/layout/brand';
import { getRecentUsers } from '@/lib/recent-users';
import { cn } from '@/lib/utils';

function navClass({ isActive }: { isActive: boolean }) {
  return cn(
    'inline-flex h-10 items-center gap-2 rounded-lg px-3 text-sm font-bold transition-colors',
    isActive ? 'bg-primary-soft text-primary-ink' : 'text-muted-foreground hover:bg-muted hover:text-foreground',
  );
}

export function Navbar() {
  // Re-read on navigation so "My shelf" appears as soon as a username has been looked up.
  useLocation();
  const lastUser = getRecentUsers()[0];

  return (
    <header className="sticky top-0 z-30 border-b bg-background/90 backdrop-blur-md">
      <div className="container mx-auto flex h-16 items-center justify-between gap-3 px-4">
        <Brand />

        <nav aria-label="Main" className="flex items-center gap-1">
          {lastUser && (
            <NavLink to={`/u/${encodeURIComponent(lastUser)}`} className={navClass} title={`${lastUser}'s shelf`}>
              <Library className="h-[18px] w-[18px]" />
              <span className="hidden sm:inline">My shelf</span>
            </NavLink>
          )}
          <NavLink to="/browse" className={navClass} title="Browse all inserts">
            <Compass className="h-[18px] w-[18px]" />
            <span className="hidden sm:inline">Browse</span>
          </NavLink>
          <ThemeToggle />
        </nav>
      </div>
    </header>
  );
}

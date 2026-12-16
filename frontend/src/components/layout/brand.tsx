import { Link } from 'react-router-dom';
import { Logo } from '@/components/ui/logo';
import { cn } from '@/lib/utils';

/** App mark (logo tile + wordmark), styled like the Board Game Events brand. */
export function Brand({ className }: { className?: string }) {
  return (
    <Link to="/" className={cn('flex items-center gap-2.5 rounded-md', className)}>
      <span className="flex h-9 w-9 items-center justify-center rounded-[11px] bg-primary text-primary-foreground">
        <Logo className="h-5 w-5" />
      </span>
      <span className="text-[17px] font-extrabold tracking-tight">Board Game Inserts</span>
    </Link>
  );
}

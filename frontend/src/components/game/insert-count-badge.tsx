import { Layers } from 'lucide-react';
import { cn } from '@/lib/utils';

/** "7 designs" on a card cover, or a quiet "No inserts yet". */
export function InsertCountBadge({ count, className }: { count: number; className?: string }) {
  if (count === 0) {
    return (
      <span className={cn('inline-flex items-center rounded-full bg-card/90 px-2.5 py-1 text-[11px] font-bold text-muted-foreground backdrop-blur', className)}>
        No inserts yet
      </span>
    );
  }

  return (
    <span
      className={cn(
        'inline-flex items-center gap-1 rounded-full bg-success px-2.5 py-1 text-[11px] font-extrabold text-success-foreground shadow-sm',
        className,
      )}
    >
      <Layers className="h-3.5 w-3.5" />
      {count} {count === 1 ? 'design' : 'designs'}
    </span>
  );
}

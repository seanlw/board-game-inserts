import type { SourceKey } from '@/lib/types';
import { SOURCES, sourceLabel } from '@/lib/sources';
import { cn } from '@/lib/utils';

export function SourceBadge({ source, className }: { source: SourceKey; className?: string }) {
  return (
    <span
      className={cn(
        'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-extrabold',
        SOURCES[source]?.badgeClass ?? SOURCES.other.badgeClass,
        className,
      )}
    >
      {sourceLabel(source)}
    </span>
  );
}

/** Up to `max` source badges, then "+N". */
export function SourceBadges({ sources, max = 3 }: { sources: SourceKey[]; max?: number }) {
  if (sources.length === 0) return null;
  const shown = sources.slice(0, max);
  const rest = sources.length - shown.length;

  return (
    <div className="flex flex-wrap gap-1">
      {shown.map((source) => (
        <SourceBadge key={source} source={source} />
      ))}
      {rest > 0 && (
        <span className="inline-flex items-center rounded-full bg-secondary px-2 py-0.5 text-[11px] font-extrabold text-muted-foreground">
          +{rest}
        </span>
      )}
    </div>
  );
}

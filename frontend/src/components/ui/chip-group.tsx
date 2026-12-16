import { cn } from '@/lib/utils';

interface ChipGroupProps<T extends string> {
  label: string;
  value: T;
  options: Array<{ id: T; label: string; count?: number }>;
  onChange: (value: T) => void;
  className?: string;
}

/** A row of pill toggles where exactly one is on: a compact segmented control. */
export function ChipGroup<T extends string>({ label, value, options, onChange, className }: ChipGroupProps<T>) {
  return (
    <div role="radiogroup" aria-label={label} className={cn('flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none]', className)}>
      {options.map((option) => {
        const active = option.id === value;
        return (
          <button
            key={option.id}
            type="button"
            role="radio"
            aria-checked={active}
            onClick={() => onChange(option.id)}
            className={cn(
              'inline-flex h-9 shrink-0 items-center gap-1.5 rounded-full border px-3.5 text-[13px] font-bold transition-colors',
              active
                ? 'border-primary bg-primary text-primary-foreground shadow-primary'
                : 'border-border bg-card text-muted-foreground hover:bg-muted hover:text-foreground',
            )}
          >
            {option.label}
            {option.count !== undefined && (
              <span
                className={cn(
                  'rounded-full px-1.5 text-[11px] font-extrabold tabular-nums',
                  active ? 'bg-white/20' : 'bg-muted text-muted-foreground',
                )}
              >
                {option.count}
              </span>
            )}
          </button>
        );
      })}
    </div>
  );
}

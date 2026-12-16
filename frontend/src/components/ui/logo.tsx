import { cn } from '@/lib/utils';

/** A box insert seen from above: one big well and two small ones. */
export function Logo({ className }: { className?: string }) {
  return (
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" className={cn('h-6 w-6', className)} fill="currentColor" aria-hidden="true">
      <path
        fillRule="evenodd"
        d="M20 3H4a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h16a3 3 0 0 0 3-3V6a3 3 0 0 0-3-3Zm1 15a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1Z"
      />
      <rect x="10" y="4" width="2" height="16" />
      <rect x="11" y="11" width="11" height="2" />
      <circle cx="6" cy="12" r="1.75" />
    </svg>
  );
}

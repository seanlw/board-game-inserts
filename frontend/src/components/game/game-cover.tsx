import { useState } from 'react';
import { cn, getGameCoverClass, getGameInitials } from '@/lib/utils';

interface GameCoverProps {
  bggId: number;
  name: string;
  src: string | null;
  className?: string;
  /** Text size of the initials shown when there's no art. */
  initialsClassName?: string;
}

/** Box art on a muted backdrop, or coloured initials when there is none (or it fails to load). */
export function GameCover({ bggId, name, src, className, initialsClassName = 'text-3xl' }: GameCoverProps) {
  const [failed, setFailed] = useState(false);

  return (
    <div className={cn('flex items-center justify-center overflow-hidden bg-muted', className)}>
      {src && !failed ? (
        <img
          src={src}
          alt=""
          loading="lazy"
          onError={() => setFailed(true)}
          className="h-full w-full object-contain"
        />
      ) : (
        <span
          className={cn(
            'flex h-full w-full items-center justify-center font-extrabold tracking-tight text-white',
            getGameCoverClass(bggId),
            initialsClassName,
          )}
        >
          {getGameInitials(name)}
        </span>
      )}
    </div>
  );
}

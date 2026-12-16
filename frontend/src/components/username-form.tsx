import { useState, type FormEvent } from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowRight, AtSign } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

interface UsernameFormProps {
  size?: 'default' | 'lg';
  className?: string;
  autoFocus?: boolean;
}

/** BGG username field that opens that user's shelf. */
export function UsernameForm({ size = 'default', className, autoFocus }: UsernameFormProps) {
  const navigate = useNavigate();
  const [username, setUsername] = useState('');
  const [error, setError] = useState<string | null>(null);

  function submit(e: FormEvent) {
    e.preventDefault();
    const value = username.trim();
    if (!value) {
      setError('Enter your BoardGameGeek username.');
      return;
    }
    if (!/^[\p{L}\p{N}_ .-]{1,64}$/u.test(value)) {
      setError('BoardGameGeek usernames only use letters, numbers, spaces, dots, dashes and underscores.');
      return;
    }
    navigate(`/u/${encodeURIComponent(value)}`);
  }

  const lg = size === 'lg';

  return (
    <form onSubmit={submit} className={cn('w-full', className)} noValidate>
      <div className={cn('flex gap-2 rounded-xl bg-card p-1.5 shadow-card', lg && 'p-2')}>
        <div className="relative flex-1">
          <AtSign className="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-muted-foreground" />
          <Input
            aria-label="BoardGameGeek username"
            placeholder="Your BoardGameGeek username"
            value={username}
            autoFocus={autoFocus}
            autoCapitalize="none"
            autoCorrect="off"
            spellCheck={false}
            onChange={(e) => {
              setUsername(e.target.value);
              setError(null);
            }}
            className={cn('border-transparent bg-transparent pl-11 shadow-none focus-visible:border-transparent focus-visible:ring-0', lg && 'h-[52px] text-base md:text-base')}
          />
        </div>
        <Button type="submit" className={cn('shadow-primary', lg ? 'h-[52px] px-6 text-base font-extrabold' : 'h-12')}>
          <span className="hidden sm:inline">Find inserts</span>
          <span className="sm:hidden">Go</span>
          <ArrowRight className="!size-5" />
        </Button>
      </div>
      {error && <p className="mt-2 text-sm font-semibold text-destructive">{error}</p>}
    </form>
  );
}

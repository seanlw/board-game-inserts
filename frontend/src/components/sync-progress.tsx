import { useEffect, useState } from 'react';
import { Loader2 } from 'lucide-react';
import { Logo } from '@/components/ui/logo';

const messages = [
  'Asking BoardGameGeek for your collection…',
  'BGG builds collections on request. This usually takes 10 to 60 seconds…',
  'Still waiting on BoardGameGeek. Big collections take a little longer…',
  'Almost there. Matching your games with the GeekList…',
];

/** Shown the first time a username is looked up, while BGG prepares the collection. */
export function SyncProgress({ username }: { username: string }) {
  const [step, setStep] = useState(0);

  useEffect(() => {
    const timer = setInterval(() => setStep((s) => Math.min(s + 1, messages.length - 1)), 12_000);
    return () => clearInterval(timer);
  }, []);

  return (
    <div className="mx-auto mt-10 flex max-w-md flex-col items-center text-center" role="status" aria-live="polite">
      <div aria-hidden="true" className="relative mb-6 h-24 w-32">
        <span className="absolute left-2 top-6 h-[70px] w-14 -rotate-[10deg] animate-pulse rounded-lg bg-teal" />
        <span className="absolute left-9 top-2 flex h-[76px] w-14 rotate-[2deg] items-center justify-center rounded-lg bg-primary text-white">
          <Logo className="h-7 w-7" />
        </span>
        <span className="absolute left-[68px] top-5 h-[68px] w-[52px] rotate-[12deg] animate-pulse rounded-lg bg-coral [animation-delay:400ms]" />
      </div>
      <h2 className="text-xl font-extrabold">Loading {username}'s shelf</h2>
      <p className="mt-2 flex items-center gap-2 text-sm text-muted-foreground">
        <Loader2 className="h-4 w-4 shrink-0 animate-spin" />
        {messages[step]}
      </p>
    </div>
  );
}

import { ExternalLink } from 'lucide-react';

const GEEKLIST_URL = 'https://boardgamegeek.com/geeklist/186909/3d-prints-for-board-games';

export function Footer() {
  return (
    <footer className="border-t">
      <div className="container mx-auto flex flex-col gap-3 px-4 py-8 text-sm text-muted-foreground md:flex-row md:items-center md:justify-between">
        <p>
          Insert links come from the{' '}
          <a href={GEEKLIST_URL} target="_blank" rel="noopener noreferrer" className="font-bold text-primary-ink hover:underline">
            3D Prints for Board Games
          </a>{' '}
          GeekList and its contributors. Designs belong to their creators.
        </p>
        <a
          href="https://boardgamegeek.com"
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex shrink-0 items-center gap-1.5 font-bold hover:text-foreground"
        >
          Powered by BoardGameGeek
          <ExternalLink className="h-3.5 w-3.5" />
        </a>
      </div>
    </footer>
  );
}

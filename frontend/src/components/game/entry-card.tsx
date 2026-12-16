import { useState } from 'react';
import { ChevronDown, ExternalLink, MessageSquare, ThumbsUp } from 'lucide-react';
import type { Entry, InsertLink } from '@/lib/types';
import { SourceBadge } from '@/components/game/source-badge';
import { Logo } from '@/components/ui/logo';
import { cn, formatDateShort, getGameCoverClass, shortUrl } from '@/lib/utils';

/** Only ever link to web pages, whatever the data says. */
function isWebUrl(url: string): boolean {
  return /^https?:\/\//i.test(url);
}

function LinkRow({ link }: { link: InsertLink }) {
  if (!isWebUrl(link.url)) return null;

  return (
    <a
      href={link.url}
      target="_blank"
      rel="noopener noreferrer"
      className="group flex items-center gap-2.5 rounded-lg border bg-background/50 px-3 py-2.5 transition-colors hover:border-primary/40 hover:bg-primary-soft/60"
    >
      <SourceBadge source={link.source} className="shrink-0" />
      <span className="min-w-0 flex-1 truncate text-[13px] font-semibold group-hover:text-primary-ink">
        {link.label ?? shortUrl(link.url)}
      </span>
      <ExternalLink className="h-3.5 w-3.5 shrink-0 text-muted-foreground group-hover:text-primary-ink" />
    </a>
  );
}

/**
 * Preview image from the post. Without one (or when they fail to load) it falls back to
 * the game's box art, then to a tinted tile.
 */
function Preview({ entry, fallbackSrc }: { entry: Entry; fallbackSrc: string | null }) {
  const [index, setIndex] = useState(0);
  const images = fallbackSrc ? [...entry.imageUrls, fallbackSrc] : entry.imageUrls;
  const src = images[index];
  const isFallback = src !== undefined && index >= entry.imageUrls.length;

  if (!src) {
    return (
      <div className={cn('flex h-44 items-center justify-center text-white/90', getGameCoverClass(entry.id))}>
        <Logo className="h-12 w-12 opacity-80" />
      </div>
    );
  }

  return (
    <div className="flex h-44 items-center justify-center overflow-hidden bg-muted">
      <img
        src={src}
        alt=""
        loading="lazy"
        referrerPolicy="no-referrer"
        onError={() => setIndex((i) => i + 1)}
        className={cn('h-full w-full', isFallback ? 'object-contain p-3 opacity-80' : 'object-cover')}
      />
    </div>
  );
}

export function EntryCard({ entry, fallbackImage = null }: { entry: Entry; fallbackImage?: string | null }) {
  const [expanded, setExpanded] = useState(false);
  const [showComments, setShowComments] = useState(false);
  const mainLinks = entry.links.filter((l) => !l.fromComment);
  const commentLinks = entry.links.filter((l) => l.fromComment);
  const longText = (entry.excerpt?.length ?? 0) > 180;

  return (
    <article className="flex flex-col overflow-hidden rounded-xl bg-card shadow-card">
      <Preview entry={entry} fallbackSrc={fallbackImage} />

      <div className="flex flex-1 flex-col p-4">
        <h3 className="text-[15.5px] font-extrabold leading-snug">{entry.title}</h3>
        <p className="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[12.5px] font-semibold text-muted-foreground">
          {entry.designer && entry.designer.toLowerCase() !== entry.username.toLowerCase() ? (
            <span>
              by {entry.designer} <span className="font-medium">· shared by {entry.username}</span>
            </span>
          ) : (
            <span>by {entry.designer ?? entry.username}</span>
          )}
          {entry.postedAt && <span>{formatDateShort(entry.postedAt)}</span>}
          {entry.thumbs > 0 && (
            <span className="inline-flex items-center gap-1" title="GeekList thumbs">
              <ThumbsUp className="h-3.5 w-3.5" /> {entry.thumbs}
            </span>
          )}
          {entry.commentCount > 0 && (
            <span className="inline-flex items-center gap-1" title="Comments on the GeekList">
              <MessageSquare className="h-3.5 w-3.5" /> {entry.commentCount}
            </span>
          )}
        </p>

        {entry.excerpt && (
          <div className="mt-2.5">
            <p className={cn('whitespace-pre-line text-[13.5px] leading-relaxed text-muted-foreground', !expanded && 'line-clamp-3')}>
              {entry.excerpt}
            </p>
            {longText && (
              <button
                type="button"
                onClick={() => setExpanded((v) => !v)}
                className="mt-1 text-[12.5px] font-bold text-primary-ink hover:underline"
              >
                {expanded ? 'Show less' : 'Show more'}
              </button>
            )}
          </div>
        )}

        <div className="mt-4 flex flex-col gap-2">
          {mainLinks.map((link) => (
            <LinkRow key={link.id} link={link} />
          ))}
        </div>

        {commentLinks.length > 0 && (
          <div className="mt-2">
            <button
              type="button"
              onClick={() => setShowComments((v) => !v)}
              aria-expanded={showComments}
              className="flex items-center gap-1 text-[12.5px] font-bold text-muted-foreground hover:text-foreground"
            >
              <ChevronDown className={cn('h-4 w-4 transition-transform', showComments && 'rotate-180')} />
              {commentLinks.length} more {commentLinks.length === 1 ? 'link' : 'links'} from comments
            </button>
            {showComments && (
              <div className="mt-2 flex flex-col gap-2">
                {commentLinks.map((link) => (
                  <div key={link.id}>
                    <LinkRow link={link} />
                    {link.commentUsername && <p className="mt-0.5 pl-1 text-[11.5px] text-muted-foreground">shared by {link.commentUsername}</p>}
                  </div>
                ))}
              </div>
            )}
          </div>
        )}

        <a
          href={entry.geeklistUrl}
          target="_blank"
          rel="noopener noreferrer"
          className="mt-auto inline-flex items-center gap-1.5 self-start pt-4 text-[12.5px] font-bold text-muted-foreground hover:text-primary-ink"
        >
          View on the GeekList <ExternalLink className="h-3 w-3" />
        </a>
      </div>
    </article>
  );
}

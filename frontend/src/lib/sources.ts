import type { SourceKey } from '@/lib/types';

interface SourceInfo {
  label: string;
  /** Badge colours: soft background + readable ink, from the shared palette. */
  badgeClass: string;
  /** Solid dot / tile colour. */
  dotClass: string;
}

export const SOURCES: Record<SourceKey, SourceInfo> = {
  thingiverse: { label: 'Thingiverse', badgeClass: 'bg-primary-soft text-primary-ink', dotClass: 'bg-primary' },
  printables: { label: 'Printables', badgeClass: 'bg-coral-soft text-coral-ink', dotClass: 'bg-coral' },
  makerworld: { label: 'MakerWorld', badgeClass: 'bg-success-soft text-success-ink', dotClass: 'bg-success' },
  cults3d: { label: 'Cults3D', badgeClass: 'bg-pink-soft text-pink-ink', dotClass: 'bg-pink' },
  myminifactory: { label: 'MyMiniFactory', badgeClass: 'bg-violet-soft text-violet-ink', dotClass: 'bg-violet' },
  thangs: { label: 'Thangs', badgeClass: 'bg-teal-soft text-teal-ink', dotClass: 'bg-teal' },
  bgg: { label: 'BGG files', badgeClass: 'bg-warning-soft text-warning-ink', dotClass: 'bg-warning' },
  tinkercad: { label: 'Tinkercad', badgeClass: 'bg-teal-soft text-teal-ink', dotClass: 'bg-teal' },
  youmagine: { label: 'YouMagine', badgeClass: 'bg-violet-soft text-violet-ink', dotClass: 'bg-violet' },
  cgtrader: { label: 'CGTrader', badgeClass: 'bg-secondary text-muted-foreground', dotClass: 'bg-muted-foreground' },
  shapeways: { label: 'Shapeways', badgeClass: 'bg-secondary text-muted-foreground', dotClass: 'bg-muted-foreground' },
  github: { label: 'GitHub', badgeClass: 'bg-secondary text-muted-foreground', dotClass: 'bg-muted-foreground' },
  youtube: { label: 'YouTube', badgeClass: 'bg-destructive/10 text-destructive', dotClass: 'bg-destructive' },
  other: { label: 'Other', badgeClass: 'bg-secondary text-muted-foreground', dotClass: 'bg-muted-foreground' },
};

/** The sites worth offering as filters; the long tail is grouped under "Other". */
export const FILTER_SOURCES: SourceKey[] = ['thingiverse', 'printables', 'makerworld', 'cults3d', 'thangs', 'myminifactory', 'bgg'];

export function sourceLabel(source: SourceKey): string {
  return SOURCES[source]?.label ?? 'Other';
}

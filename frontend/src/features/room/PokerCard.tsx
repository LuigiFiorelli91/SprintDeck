import type { DeckType } from '../../types/api';

interface PokerCardProps {
  value: string | null;
  deckType: DeckType;
  faceDown?: boolean;
  selected?: boolean;
  disabled?: boolean;
  size?: 'sm' | 'md';
  onClick?: () => void;
}

function getCardBackground(value: string | null, deckType: DeckType, faceDown: boolean): string {
  const base = import.meta.env.BASE_URL.replace(/\/+$/, '');
  if (faceDown) {
    return `${base}/assets/cards/card-back.webp`;
  }
  if (value === '?' || value === 'coffee') {
    return `${base}/assets/cards/card-face-special.webp`;
  }
  if (deckType === 'tshirt') {
    return `${base}/assets/cards/card-face-tshirt.webp`;
  }
  return `${base}/assets/cards/card-face-numeric.webp`;
}

function formatCardLabel(value: string | null): string {
  if (value === 'coffee') return '☕';
  return value ?? '';
}

export function PokerCard({
  value,
  deckType,
  faceDown = false,
  selected = false,
  disabled = false,
  size = 'md',
  onClick,
}: PokerCardProps) {
  const bg = getCardBackground(value, deckType, faceDown);
  const label = formatCardLabel(value);
  const dims = size === 'sm' ? 'w-14 h-20 text-lg' : 'w-[72px] h-[106px] text-2xl';
  const interactive = typeof onClick === 'function';

  const content = (
    <span
      className={`relative inline-flex items-center justify-center ${dims} rounded-[10px] overflow-hidden select-none transition-transform duration-150 border-2 shadow-sm ${
        selected
          ? 'border-[var(--color-brand-primary)] -translate-y-2 ring-2 ring-[var(--color-brand-primary)]/40 shadow-md'
          : 'border-[var(--color-border-strong)]'
      } ${disabled ? 'opacity-50' : ''}`}
    >
      <img
        src={bg}
        alt=""
        aria-hidden="true"
        width={72}
        height={106}
        className="absolute inset-0 w-full h-full object-cover pointer-events-none"
      />
      {!faceDown && (
        <>
          <span
            aria-hidden="true"
            className="absolute top-1 left-1.5 font-mono text-[10px] font-bold text-slate-800"
          >
            {label}
          </span>
          <span className="relative z-10 font-mono font-extrabold text-slate-900 drop-shadow-[0_1px_1px_rgba(255,255,255,0.9)]">
            {label}
          </span>
          <span
            aria-hidden="true"
            className="absolute bottom-1 right-1.5 font-mono text-[10px] font-bold text-slate-800"
          >
            {label}
          </span>
        </>
      )}
    </span>
  );

  if (!interactive) {
    return content;
  }

  return (
    <button
      type="button"
      onClick={onClick}
      disabled={disabled}
      aria-pressed={selected}
      aria-label={`Card ${label}`}
      className="inline-flex p-0 bg-transparent border-0 cursor-pointer disabled:cursor-not-allowed focus-visible:rounded-[12px]"
    >
      {content}
    </button>
  );
}

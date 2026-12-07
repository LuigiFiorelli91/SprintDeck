import type { DeckType } from '../../types/api';

interface PokerCardProps {
  value: string | null;
  deckType: DeckType;
  faceDown?: boolean;
  flippable?: boolean;
  flipDelayMs?: number;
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
  flippable = false,
  flipDelayMs = 0,
  selected = false,
  disabled = false,
  size = 'md',
  onClick,
}: PokerCardProps) {
  const frontBg = getCardBackground(value, deckType, false);
  const backBg = getCardBackground(null, deckType, true);
  const label = formatCardLabel(value);
  const dims = size === 'sm' ? 'w-14 h-20 text-lg' : 'w-[72px] h-[106px] text-2xl';
  const interactive = typeof onClick === 'function';

  const cardSurfaceClass = `relative inline-flex items-center justify-center w-full h-full rounded-[10px] overflow-hidden select-none border-2 shadow-sm ${
    selected
      ? 'border-[var(--color-brand-primary)] ring-2 ring-[var(--color-brand-primary)]/40 shadow-md'
      : 'border-[var(--color-border-strong)]'
  }`;

  const renderFrontFace = () => (
    <span className={cardSurfaceClass}>
      <img
        src={frontBg}
        alt=""
        aria-hidden="true"
        width={72}
        height={106}
        className="absolute inset-0 w-full h-full object-cover pointer-events-none"
      />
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
    </span>
  );

  const renderBackFace = () => (
    <span className={cardSurfaceClass}>
      <img
        src={backBg}
        alt=""
        aria-hidden="true"
        width={72}
        height={106}
        className="absolute inset-0 w-full h-full object-cover pointer-events-none"
      />
    </span>
  );

  const content = flippable ? (
    <span className={`poker-card-scene inline-block ${dims} ${disabled ? 'opacity-50' : ''}`}>
      <span
        className={`poker-card-inner block ${faceDown ? 'is-facedown' : ''}`}
        style={flipDelayMs > 0 && !faceDown ? { transitionDelay: `${flipDelayMs}ms` } : undefined}
      >
        <span className="poker-card-face">
          {!faceDown || value !== null ? renderFrontFace() : <span className={cardSurfaceClass} />}
        </span>
        <span className="poker-card-face poker-card-face-back">{renderBackFace()}</span>
      </span>
    </span>
  ) : (
    <span
      className={`inline-block ${dims} transition-transform duration-150 ease-out ${
        selected
          ? '-translate-y-2 anim-card-select-pop'
          : interactive && !disabled
            ? 'hover:-translate-y-1.5 active:scale-95'
            : ''
      } ${disabled ? 'opacity-50' : ''}`}
    >
      {faceDown ? renderBackFace() : renderFrontFace()}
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

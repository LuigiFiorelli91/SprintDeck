import { useMutation } from '@tanstack/react-query';
import { Plus, RotateCcw, Trash2 } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { useAppContext } from '../../app/AppContext';
import { ApiError, apiMutate } from '../../lib/apiClient';
import {
  loadSavedDisplayName,
  loadSessionPrefs,
  resetSessionPrefs,
  saveDisplayName,
  saveSessionPrefs,
  saveUserToken,
} from '../../lib/storage';
import type { CreateSessionResponse, DeckType, SessionMode } from '../../types/api';

const DECK_SCALES: Record<DeckType, string[]> = {
  modified_fibonacci: ['0', '0.5', '1', '2', '3', '5', '8', '13', '20', '40', '100'],
  fibonacci: ['0', '1', '2', '3', '5', '8', '13', '21', '34', '55', '89'],
  powers_of_two: ['0', '1', '2', '4', '8', '16', '32', '64'],
  sequential: ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'],
  tshirt: ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
};

export function CreateSessionPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { notify } = useAppContext();

  const initialPrefs = useMemo(() => loadSessionPrefs(), []);

  const [mode, setMode] = useState<SessionMode>(initialPrefs.mode);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [moderatorName, setModeratorName] = useState(() => loadSavedDisplayName());
  const [deckType, setDeckType] = useState<DeckType>(initialPrefs.deckType);
  const [allowZero, setAllowZero] = useState(initialPrefs.allowZero);
  const [maxValue, setMaxValue] = useState(initialPrefs.maxValue);
  const [allowQuestion, setAllowQuestion] = useState(initialPrefs.allowQuestion);
  const [allowCoffee, setAllowCoffee] = useState(initialPrefs.allowCoffee);
  const [initialRounds, setInitialRounds] = useState<Array<{ title: string; description: string }>>(
    [],
  );
  const [formError, setFormError] = useState('');

  const scaleOptions = DECK_SCALES[deckType];
  const validMaxOptions = scaleOptions.slice(allowZero || deckType === 'tshirt' ? 1 : 2);

  const previewCards = useMemo(() => {
    const idx = scaleOptions.indexOf(maxValue);
    const effectiveIdx = idx >= 0 ? idx : scaleOptions.length - 1;
    const base = scaleOptions
      .slice(0, effectiveIdx + 1)
      .filter((c) => deckType === 'tshirt' || allowZero || c !== '0');
    if (allowQuestion) base.push('?');
    if (allowCoffee) base.push('☕');
    return base;
  }, [scaleOptions, maxValue, deckType, allowZero, allowQuestion, allowCoffee]);

  const handleDeckChange = (next: DeckType) => {
    setDeckType(next);
    const nextScale = DECK_SCALES[next];
    setMaxValue(next === 'fibonacci' ? '21' : (nextScale[nextScale.length - 1] ?? ''));
  };

  const handleResetDefault = () => {
    const def = resetSessionPrefs();
    setMode(def.mode);
    setDeckType(def.deckType);
    setAllowZero(def.allowZero);
    setMaxValue(def.maxValue);
    setAllowQuestion(def.allowQuestion);
    setAllowCoffee(def.allowCoffee);
  };

  const createMutation = useMutation({
    mutationFn: () =>
      apiMutate<CreateSessionResponse>(
        '/sessions',
        'POST',
        {
          mode,
          title: title.trim(),
          description: description.trim(),
          moderatorName: moderatorName.trim(),
          deck: {
            type: deckType,
            allowZero: deckType === 'tshirt' ? false : allowZero,
            maxValue,
            allowQuestion,
            allowCoffee,
          },
          initialRounds:
            mode === 'complete'
              ? initialRounds
                  .filter((r) => r.title.trim() !== '')
                  .map((r) => ({ title: r.title.trim(), description: r.description.trim() }))
              : undefined,
        },
        { includeRoomToken: true },
      ),
    onSuccess: (res) => {
      saveUserToken(res.userToken);
      if (moderatorName.trim()) {
        saveDisplayName(moderatorName.trim());
      }
      saveSessionPrefs({
        mode,
        deckType,
        allowZero,
        maxValue,
        allowQuestion,
        allowCoffee,
      });
      navigate(`/room/${res.sessionToken}`);
    },
    onError: (err) => {
      if (err instanceof ApiError) {
        setFormError(err.details[0]?.reason ?? err.message);
      } else {
        setFormError(t('common.errorGeneric'));
      }
      notify(t('common.errorGeneric'), 'error');
    },
  });

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault();
    setFormError('');
    if (!title.trim()) {
      setFormError('Title is required.');
      return;
    }
    createMutation.mutate();
  };

  return (
    <div className="max-w-2xl mx-auto px-4 sm:px-6 py-10 anim-page-enter">
      <div className="flex items-start justify-between gap-4 mb-6">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">{t('create.title')}</h1>
          <p className="text-sm text-[var(--color-text-secondary)] mt-1">{t('create.subtitle')}</p>
        </div>
        <button
          type="button"
          onClick={handleResetDefault}
          className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] cursor-pointer shrink-0"
        >
          <RotateCcw className="w-3.5 h-3.5" aria-hidden="true" />
          {t('create.resetDefault')}
        </button>
      </div>

      <form
        onSubmit={handleSubmit}
        className="p-6 rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-6"
      >
        {formError && (
          <div className="p-3 rounded-[var(--radius-md)] bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)] text-sm">
            {formError}
          </div>
        )}

        <div>
          <span className="block text-sm font-medium mb-2">{t('create.modeLabel')}</span>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            {(
              [
                {
                  val: 'simplified' as const,
                  label: t('create.modeSimplified'),
                  desc: t('create.modeSimplifiedDesc'),
                },
                {
                  val: 'complete' as const,
                  label: t('create.modeComplete'),
                  desc: t('create.modeCompleteDesc'),
                },
              ] as const
            ).map((opt) => (
              <button
                key={opt.val}
                type="button"
                onClick={() => setMode(opt.val)}
                aria-pressed={mode === opt.val}
                className={`text-left p-4 rounded-[var(--radius-lg)] border transition-colors cursor-pointer ${
                  mode === opt.val
                    ? 'border-[var(--color-brand-primary)] bg-[var(--color-brand-subtle)]'
                    : 'border-[var(--color-border-default)] hover:bg-[var(--color-bg-subtle)]'
                }`}
              >
                <div className="font-semibold text-sm">{opt.label}</div>
                <div className="text-xs text-[var(--color-text-secondary)] mt-1">{opt.desc}</div>
              </button>
            ))}
          </div>
        </div>

        <div className="space-y-4">
          <div>
            <label htmlFor="session-title" className="block text-sm font-medium mb-1">
              {t('create.sessionTitle')} *
            </label>
            <input
              id="session-title"
              type="text"
              required
              maxLength={120}
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              placeholder={t('create.sessionTitlePlaceholder')}
              className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
            />
          </div>

          <div>
            <label htmlFor="session-desc" className="block text-sm font-medium mb-1">
              {t('create.sessionDesc')}
            </label>
            <textarea
              id="session-desc"
              rows={2}
              maxLength={1000}
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder={t('create.sessionDescPlaceholder')}
              className="w-full p-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
            />
          </div>

          <div>
            <label htmlFor="mod-name" className="block text-sm font-medium mb-1">
              {t('create.moderatorName')}
            </label>
            <input
              id="mod-name"
              type="text"
              maxLength={40}
              value={moderatorName}
              onChange={(e) => setModeratorName(e.target.value)}
              placeholder={t('create.moderatorNamePlaceholder')}
              className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
            />
          </div>
        </div>

        <div className="space-y-4 pt-2 border-t border-[var(--color-border-default)]">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label htmlFor="deck-type" className="block text-sm font-medium mb-1">
                {t('create.deckType')}
              </label>
              <select
                id="deck-type"
                value={deckType}
                onChange={(e) => handleDeckChange(e.target.value as DeckType)}
                className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
              >
                {(Object.keys(DECK_SCALES) as DeckType[]).map((dt) => (
                  <option key={dt} value={dt}>
                    {t(`create.decks.${dt}`)}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label htmlFor="max-value" className="block text-sm font-medium mb-1">
                {t('create.maxValue')}
              </label>
              <select
                id="max-value"
                value={maxValue}
                onChange={(e) => setMaxValue(e.target.value)}
                className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
              >
                {validMaxOptions.map((val) => (
                  <option key={val} value={val}>
                    {val}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className="flex flex-wrap gap-5 text-sm">
            {deckType !== 'tshirt' && (
              <label className="inline-flex items-center gap-2 cursor-pointer">
                <input
                  type="checkbox"
                  checked={allowZero}
                  onChange={(e) => setAllowZero(e.target.checked)}
                />
                {t('create.allowZero')}
              </label>
            )}
            <label className="inline-flex items-center gap-2 cursor-pointer">
              <input
                type="checkbox"
                checked={allowQuestion}
                onChange={(e) => setAllowQuestion(e.target.checked)}
              />
              {t('create.allowQuestion')}
            </label>
            <label className="inline-flex items-center gap-2 cursor-pointer">
              <input
                type="checkbox"
                checked={allowCoffee}
                onChange={(e) => setAllowCoffee(e.target.checked)}
              />
              {t('create.allowCoffee')}
            </label>
          </div>

          <div>
            <div className="text-xs font-medium text-[var(--color-text-secondary)] mb-2">
              {t('create.deckPreview')}
            </div>
            <div className="flex flex-wrap gap-1.5">
              {previewCards.map((c, idx) => (
                <span
                  key={`${deckType}-${c}`}
                  style={{ animationDelay: `${Math.min(idx * 18, 120)}ms` }}
                  className="px-2.5 py-1 rounded-[var(--radius-sm)] text-xs font-mono font-bold bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)] anim-pop-in"
                >
                  {c}
                </span>
              ))}
            </div>
          </div>
        </div>

        {mode === 'complete' && (
          <div className="space-y-3 pt-2 border-t border-[var(--color-border-default)] anim-fade-slide-up">
            <div className="flex items-center justify-between">
              <span className="text-sm font-medium">{t('create.initialRounds')}</span>
              <button
                type="button"
                onClick={() =>
                  setInitialRounds((prev) => [...prev, { title: '', description: '' }])
                }
                className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium rounded-[var(--radius-md)] border border-[var(--color-border-default)] hover:bg-[var(--color-bg-subtle)] cursor-pointer"
              >
                <Plus className="w-3.5 h-3.5" aria-hidden="true" />
                {t('create.addInitialRound')}
              </button>
            </div>
            {initialRounds.map((round, idx) => (
              <div
                key={idx}
                className="p-3 rounded-[var(--radius-md)] bg-[var(--color-bg-subtle)] space-y-2 anim-fade-slide-up"
              >
                <div className="flex items-center gap-2">
                  <span className="text-xs font-mono text-[var(--color-text-secondary)]">
                    #{idx + 1}
                  </span>
                  <input
                    type="text"
                    maxLength={160}
                    value={round.title}
                    onChange={(e) =>
                      setInitialRounds((prev) =>
                        prev.map((item, i) =>
                          i === idx ? { ...item, title: e.target.value } : item,
                        ),
                      )
                    }
                    placeholder={t('create.roundTitlePlaceholder')}
                    className="flex-1 h-9 px-2.5 rounded-[var(--radius-sm)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] text-sm"
                  />
                  <button
                    type="button"
                    aria-label={t('common.delete')}
                    onClick={() => setInitialRounds((prev) => prev.filter((_, i) => i !== idx))}
                    className="p-1.5 text-[var(--color-status-danger)] hover:bg-[var(--color-status-danger-bg)] rounded cursor-pointer"
                  >
                    <Trash2 className="w-4 h-4" aria-hidden="true" />
                  </button>
                </div>
                <input
                  type="text"
                  maxLength={2000}
                  value={round.description}
                  onChange={(e) =>
                    setInitialRounds((prev) =>
                      prev.map((item, i) =>
                        i === idx ? { ...item, description: e.target.value } : item,
                      ),
                    )
                  }
                  placeholder={t('create.roundDescPlaceholder')}
                  className="w-full h-9 px-2.5 rounded-[var(--radius-sm)] border border-[var(--color-border-default)] bg-[var(--color-bg-surface)] text-xs"
                />
              </div>
            ))}
          </div>
        )}

        <div className="flex justify-end pt-2">
          <button
            type="submit"
            disabled={createMutation.isPending}
            className="px-6 py-2.5 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] hover:bg-[var(--color-brand-primary-hover)] text-white font-semibold text-sm disabled:opacity-50 cursor-pointer transition-all duration-150 active:scale-[0.98]"
          >
            {createMutation.isPending ? t('common.loading') : t('create.startSession')}
          </button>
        </div>
      </form>
    </div>
  );
}

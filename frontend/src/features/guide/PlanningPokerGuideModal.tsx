import { AlertTriangle, BookOpen } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useAppContext } from '../../app/AppContext';
import { Modal } from '../../components/Modal';

export function PlanningPokerGuideModal() {
  const { t } = useTranslation();
  const { guideOpen, setGuideOpen } = useAppContext();

  const steps = t('guide.steps', { returnObjects: true }) as string[];
  const cards = t('guide.cards', { returnObjects: true }) as string[];

  return (
    <Modal open={guideOpen} onClose={() => setGuideOpen(false)} title={t('guide.title')} size="lg">
      <div className="space-y-6 text-sm leading-relaxed text-[var(--color-text-primary)]">
        <p className="text-base text-[var(--color-text-secondary)]">{t('guide.intro')}</p>

        <section>
          <h3 className="font-semibold text-base mb-2 flex items-center gap-2">
            <BookOpen className="w-4 h-4 text-[var(--color-brand-primary)]" aria-hidden="true" />
            {t('guide.stepsTitle')}
          </h3>
          <ul className="space-y-2 list-none pl-0">
            {Array.isArray(steps) &&
              steps.map((step, i) => (
                <li
                  key={i}
                  className="p-3 rounded-[var(--radius-md)] bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)]"
                >
                  {step}
                </li>
              ))}
          </ul>
        </section>

        <section className="p-4 rounded-[var(--radius-lg)] bg-[var(--color-status-warning-bg)] border border-[var(--color-status-warning)]">
          <h3 className="font-bold text-base mb-1.5 flex items-center gap-2 text-[var(--color-status-warning)]">
            <AlertTriangle className="w-4 h-4 shrink-0" aria-hidden="true" />
            {t('guide.warningTitle')}
          </h3>
          <p className="text-[var(--color-text-primary)]">{t('guide.warningBody')}</p>
        </section>

        <section>
          <h3 className="font-semibold text-base mb-2">{t('guide.cardsTitle')}</h3>
          <ul className="space-y-1.5 list-disc pl-5 text-[var(--color-text-secondary)]">
            {Array.isArray(cards) && cards.map((card, i) => <li key={i}>{card}</li>)}
          </ul>
        </section>
      </div>
    </Modal>
  );
}

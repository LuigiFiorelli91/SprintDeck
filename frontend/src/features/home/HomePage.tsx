import { ArrowRight, BookOpen } from 'lucide-react';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { useAppContext } from '../../app/AppContext';
import { PokerCard } from '../room/PokerCard';

export function HomePage() {
  const { t } = useTranslation();
  const { setGuideOpen } = useAppContext();

  useEffect(() => {
    document.title = `${t('brand.name')} — ${t('brand.subtitle')}`;
  }, [t]);

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-8 py-12 space-y-16 anim-page-enter">
      <section className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div className="lg:col-span-7 space-y-5">
          <span className="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)]">
            {t('home.badge')}
          </span>
          <h1 className="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">
            {t('home.heroTitle')}
          </h1>
          <p className="text-base sm:text-lg text-[var(--color-text-secondary)] leading-relaxed">
            {t('home.heroLead')}
          </p>
          <div className="flex flex-wrap gap-3 pt-2">
            <Link
              to="/create"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] hover:bg-[var(--color-brand-primary-hover)] text-white font-semibold no-underline transition-all duration-150 active:scale-[0.98]"
            >
              {t('home.createCta')}
              <ArrowRight className="w-4 h-4" aria-hidden="true" />
            </Link>
            <button
              type="button"
              onClick={() => setGuideOpen(true)}
              className="inline-flex items-center gap-2 px-5 py-3 rounded-[var(--radius-md)] border border-[var(--color-border-strong)] bg-[var(--color-bg-surface)] hover:bg-[var(--color-bg-subtle)] font-medium cursor-pointer transition-all duration-150 active:scale-[0.98]"
            >
              <BookOpen className="w-4 h-4" aria-hidden="true" />
              {t('home.guideCta')}
            </button>
          </div>
        </div>

        <div className="lg:col-span-5">
          <div className="p-6 rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] shadow-md">
            <div className="flex justify-center gap-3 py-4">
              <div className="-rotate-3 transition-transform duration-200 hover:rotate-0 hover:-translate-y-1.5 anim-card-deal-in">
                <PokerCard value="3" deckType="modified_fibonacci" size="md" />
              </div>
              <div
                style={{ animationDelay: '45ms' }}
                className="transition-transform duration-200 hover:-translate-y-1 anim-card-deal-in"
              >
                <PokerCard value="5" deckType="modified_fibonacci" selected size="md" />
              </div>
              <div
                style={{ animationDelay: '90ms' }}
                className="rotate-2 transition-transform duration-200 hover:rotate-0 hover:-translate-y-1.5 anim-card-deal-in"
              >
                <PokerCard value="8" deckType="modified_fibonacci" size="md" />
              </div>
              <div
                style={{ animationDelay: '135ms' }}
                className="rotate-6 transition-transform duration-200 hover:rotate-0 hover:-translate-y-1.5 anim-card-deal-in"
              >
                <PokerCard value="?" deckType="modified_fibonacci" size="md" />
              </div>
            </div>
            <p className="text-xs text-center text-[var(--color-text-secondary)] mt-3">
              {t('home.previewCaption')}
            </p>
          </div>
        </div>
      </section>

      <section className="space-y-6">
        <h2 className="text-2xl font-bold tracking-tight">{t('home.howTitle')}</h2>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
          {[
            { title: t('home.step1Title'), desc: t('home.step1Desc') },
            { title: t('home.step2Title'), desc: t('home.step2Desc') },
            { title: t('home.step3Title'), desc: t('home.step3Desc') },
          ].map((step) => (
            <div
              key={step.title}
              className="p-6 rounded-[var(--radius-lg)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] transition-transform duration-150 hover:-translate-y-0.5 hover:shadow-sm"
            >
              <h3 className="font-semibold text-base mb-2">{step.title}</h3>
              <p className="text-sm text-[var(--color-text-secondary)] leading-relaxed">
                {step.desc}
              </p>
            </div>
          ))}
        </div>
      </section>
    </div>
  );
}

import { useMutation } from '@tanstack/react-query';
import { CheckCircle2, Send } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { ApiError, apiMutate } from '../../lib/apiClient';

export function ContactPage() {
  const { t } = useTranslation();
  const [senderName, setSenderName] = useState('');
  const [senderEmail, setSenderEmail] = useState('');
  const [subject, setSubject] = useState('');
  const [message, setMessage] = useState('');
  const [privacyAccepted, setPrivacyAccepted] = useState(false);
  const [website, setWebsite] = useState('');
  const [errorMsg, setErrorMsg] = useState('');
  const [submitted, setSubmitted] = useState(false);

  const mutation = useMutation({
    mutationFn: () =>
      apiMutate('/contact', 'POST', {
        senderName: senderName.trim(),
        senderEmail: senderEmail.trim(),
        subject: subject.trim(),
        message: message.trim(),
        privacyAccepted,
        website,
      }),
    onSuccess: () => {
      setSubmitted(true);
      setErrorMsg('');
    },
    onError: (err) => {
      if (err instanceof ApiError) {
        setErrorMsg(err.details[0]?.reason ?? err.message);
      } else {
        setErrorMsg(t('common.errorGeneric'));
      }
    },
  });

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault();
    setErrorMsg('');
    mutation.mutate();
  };

  if (submitted) {
    return (
      <div className="max-w-lg mx-auto my-14 p-8 text-center rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-status-success)] space-y-3">
        <CheckCircle2
          className="w-10 h-10 mx-auto text-[var(--color-status-success)]"
          aria-hidden="true"
        />
        <h1 className="text-xl font-bold">{t('contact.successTitle')}</h1>
        <p className="text-sm text-[var(--color-text-secondary)]">{t('contact.successDesc')}</p>
      </div>
    );
  }

  return (
    <div className="max-w-xl mx-auto px-4 sm:px-6 py-10">
      <h1 className="text-2xl font-bold tracking-tight">{t('contact.title')}</h1>
      <p className="text-sm text-[var(--color-text-secondary)] mt-1 mb-4">
        {t('contact.subtitle')}
      </p>
      <p className="text-xs text-[var(--color-text-secondary)] mb-6 px-3.5 py-2.5 rounded-[var(--radius-md)] bg-[var(--color-bg-subtle)] border border-[var(--color-border-default)]">
        {t('contact.authorNote')}{' '}
        <strong className="text-[var(--color-text-primary)]">Luigi Fiorelli</strong> —{' '}
        <a
          href="https://luigifiorelli.it"
          target="_blank"
          rel="noopener noreferrer"
          className="font-medium text-[var(--color-brand-primary)] hover:underline"
        >
          luigifiorelli.it
        </a>
      </p>

      <form
        onSubmit={handleSubmit}
        className="p-6 rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] space-y-4"
      >
        {errorMsg && (
          <div className="p-3 rounded-[var(--radius-md)] bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)] text-sm">
            {errorMsg}
          </div>
        )}

        {/* Hidden honeypot field */}
        <div className="hidden" aria-hidden="true">
          <label htmlFor="contact-website">Website</label>
          <input
            id="contact-website"
            tabIndex={-1}
            autoComplete="off"
            value={website}
            onChange={(e) => setWebsite(e.target.value)}
          />
        </div>

        <div>
          <label htmlFor="contact-name" className="block text-sm font-medium mb-1">
            {t('contact.name')} *
          </label>
          <input
            id="contact-name"
            type="text"
            required
            minLength={2}
            maxLength={100}
            value={senderName}
            onChange={(e) => setSenderName(e.target.value)}
            className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
          />
        </div>

        <div>
          <label htmlFor="contact-email" className="block text-sm font-medium mb-1">
            {t('contact.email')} *
          </label>
          <input
            id="contact-email"
            type="email"
            required
            maxLength={190}
            value={senderEmail}
            onChange={(e) => setSenderEmail(e.target.value)}
            className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
          />
        </div>

        <div>
          <label htmlFor="contact-subject" className="block text-sm font-medium mb-1">
            {t('contact.subject')} *
          </label>
          <input
            id="contact-subject"
            type="text"
            required
            minLength={3}
            maxLength={150}
            value={subject}
            onChange={(e) => setSubject(e.target.value)}
            className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
          />
        </div>

        <div>
          <label htmlFor="contact-message" className="block text-sm font-medium mb-1">
            {t('contact.message')} *
          </label>
          <textarea
            id="contact-message"
            required
            minLength={10}
            maxLength={4000}
            rows={5}
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            className="w-full p-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
          />
        </div>

        <label className="flex items-start gap-2.5 text-xs text-[var(--color-text-secondary)] cursor-pointer">
          <input
            type="checkbox"
            required
            checked={privacyAccepted}
            onChange={(e) => setPrivacyAccepted(e.target.checked)}
            className="mt-0.5"
          />
          <span>{t('contact.privacy')}</span>
        </label>

        <div className="flex justify-end pt-2">
          <button
            type="submit"
            disabled={mutation.isPending}
            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] hover:bg-[var(--color-brand-primary-hover)] text-white text-sm font-semibold disabled:opacity-50 cursor-pointer"
          >
            <Send className="w-4 h-4" aria-hidden="true" />
            {mutation.isPending ? t('common.loading') : t('contact.submit')}
          </button>
        </div>
      </form>
    </div>
  );
}

import { useMutation } from '@tanstack/react-query';
import { Lock } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { ApiError, apiMutate, setAdminCsrfToken } from '../../lib/apiClient';

export function AdminLoginPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const [username, setUsername] = useState('admin');
  const [password, setPassword] = useState('');
  const [errorMsg, setErrorMsg] = useState('');

  const loginMutation = useMutation({
    mutationFn: () =>
      apiMutate<{ username: string; csrfToken: string }>('/admin/login', 'POST', {
        username: username.trim(),
        password,
      }),
    onSuccess: (res) => {
      setAdminCsrfToken(res.csrfToken);
      navigate('/admin', { replace: true });
    },
    onError: (err) => {
      setErrorMsg(err instanceof ApiError ? err.message : t('common.errorGeneric'));
    },
  });

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault();
    setErrorMsg('');
    loginMutation.mutate();
  };

  return (
    <div className="max-w-md mx-auto my-14 px-4">
      <div className="p-6 rounded-[var(--radius-xl)] bg-[var(--color-bg-surface)] border border-[var(--color-border-default)] shadow-sm space-y-5">
        <div className="text-center space-y-1">
          <div className="w-10 h-10 mx-auto rounded-full bg-[var(--color-brand-subtle)] text-[var(--color-brand-primary)] grid place-items-center">
            <Lock className="w-5 h-5" aria-hidden="true" />
          </div>
          <h1 className="text-xl font-bold">{t('admin.loginTitle')}</h1>
          <p className="text-xs text-[var(--color-text-secondary)]">{t('admin.loginDesc')}</p>
        </div>

        {errorMsg && (
          <div className="p-3 rounded-[var(--radius-md)] bg-[var(--color-status-danger-bg)] text-[var(--color-status-danger)] text-sm">
            {errorMsg}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label htmlFor="admin-user" className="block text-sm font-medium mb-1">
              {t('admin.username')}
            </label>
            <input
              id="admin-user"
              type="text"
              required
              value={username}
              onChange={(e) => setUsername(e.target.value)}
              className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
            />
          </div>
          <div>
            <label htmlFor="admin-pass" className="block text-sm font-medium mb-1">
              {t('admin.password')}
            </label>
            <input
              id="admin-pass"
              type="password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="w-full h-10 px-3 rounded-[var(--radius-md)] border border-[var(--color-border-default)] bg-[var(--color-bg-canvas)] text-sm"
            />
          </div>
          <button
            type="submit"
            disabled={loginMutation.isPending}
            className="w-full py-2.5 rounded-[var(--radius-md)] bg-[var(--color-brand-primary)] hover:bg-[var(--color-brand-primary-hover)] text-white font-semibold text-sm disabled:opacity-50 cursor-pointer"
          >
            {loginMutation.isPending ? t('common.loading') : t('admin.loginCta')}
          </button>
        </form>
      </div>
    </div>
  );
}

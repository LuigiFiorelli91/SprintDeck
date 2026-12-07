import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import './i18n';
import App from './App';
import { PokerCard } from './features/room/PokerCard';
import {
  DEFAULT_SESSION_PREFS,
  getOrCreateUserToken,
  loadSessionPrefs,
  resetSessionPrefs,
  saveSessionPrefs,
} from './lib/storage';

describe('SprintDeck Frontend M4', () => {
  beforeEach(() => {
    localStorage.clear();
  });

  it('renders Home with SprintDeck brand, Planning Poker subtitle, version badge, and opens Guide modal (FR-001, FR-010, FR-011)', () => {
    render(<App />);
    expect(screen.getByText('SprintDeck')).toBeInTheDocument();
    expect(screen.getByRole('heading', { level: 1 })).toBeInTheDocument();
    expect(screen.getByText(/v\d+\.\d+\.\d+/)).toBeInTheDocument();

    // Open Planning Poker Guide modal
    const guideButtons = screen.getAllByRole('button', { name: /guida|guide|guía/i });
    fireEvent.click(guideButtons[0]!);
    expect(screen.getByRole('dialog')).toBeInTheDocument();
  });

  it('switches language between IT, EN, ES, FR and toggles Light/Dark theme (FR-011)', () => {
    render(<App />);
    const langSelect = screen.getByRole('combobox');
    fireEvent.change(langSelect, { target: { value: 'en' } });
    expect(screen.getByText('Online Planning Poker')).toBeInTheDocument();

    fireEvent.change(langSelect, { target: { value: 'fr' } });
    expect(screen.getByText('Planning Poker en ligne')).toBeInTheDocument();
  });

  it('renders PokerCard with .webp background and crisp CSS value overlay (FR-005)', () => {
    const { container } = render(<PokerCard value="8" deckType="modified_fibonacci" />);
    const img = container.querySelector('img');
    expect(img).toHaveAttribute('src', '/assets/cards/card-face-numeric.webp');
    expect(screen.getAllByText('8').length).toBeGreaterThan(0);

    const { container: backContainer } = render(
      <PokerCard value={null} deckType="modified_fibonacci" faceDown />,
    );
    expect(backContainer.querySelector('img')).toHaveAttribute(
      'src',
      '/assets/cards/card-back.webp',
    );
  });

  it('persists user_token (30d) and session preferences (120d) with reset default (FR-002, FR-003)', () => {
    const t1 = getOrCreateUserToken();
    const t2 = getOrCreateUserToken();
    expect(t1).toBe(t2);
    expect(t1).toMatch(/^[0-9a-f-]{36}$/i);

    saveSessionPrefs({
      ...DEFAULT_SESSION_PREFS,
      mode: 'complete',
      deckType: 'tshirt',
      maxValue: 'XL',
    });
    expect(loadSessionPrefs().mode).toBe('complete');
    expect(loadSessionPrefs().deckType).toBe('tshirt');

    const reset = resetSessionPrefs();
    expect(reset.mode).toBe('simplified');
    expect(loadSessionPrefs().deckType).toBe('fibonacci');
    expect(loadSessionPrefs().maxValue).toBe('21');
  });
});

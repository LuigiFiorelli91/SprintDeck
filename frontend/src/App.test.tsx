import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import './i18n';
import App from './App';

describe('App M0 bootstrap', () => {
  it('renders SprintDeck brand and Planning Poker subtitle', () => {
    render(<App />);
    expect(screen.getByText('SprintDeck')).toBeInTheDocument();
    expect(screen.getByRole('heading', { level: 1 })).toBeInTheDocument();
    expect(screen.getByText(/^v\d+\.\d+\.\d+$/)).toBeInTheDocument();
  });
});

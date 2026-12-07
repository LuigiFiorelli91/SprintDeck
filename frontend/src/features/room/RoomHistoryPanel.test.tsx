import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import '../../i18n';
import type { RoundSummary } from '../../types/api';
import { RoomHistoryPanel } from './RoomHistoryPanel';

const SAMPLE_HISTORY: RoundSummary[] = [
  {
    id: 2,
    position: 2,
    title: 'Round 2',
    description: null,
    status: 'revealed',
    acceptedVote: null,
    votesCount: 2,
    completedAt: '2026-12-07T15:30:00Z',
    statistics: {
      totalVotes: 2,
      numericVotesCount: 2,
      average: 6.5,
      nearestDeckValue: '8',
      mode: ['5', '8'],
      distribution: { '5': 1, '8': 1 },
      spreadSteps: 1,
      adviceCode: 'CLOSE_CONSENSUS',
    },
    votes: [
      { participantId: 1, displayName: 'Luigi', cardValue: '5' },
      { participantId: 2, displayName: 'Alice', cardValue: '8' },
    ],
  },
];

describe('RoomHistoryPanel (CR-005 / FR-016)', () => {
  it('renders nothing when there are no archived rounds', () => {
    const { container } = render(
      <RoomHistoryPanel
        rounds={[]}
        mode="simplified"
        modalOpen={false}
        onOpenModal={vi.fn()}
        onCloseModal={vi.fn()}
      />,
    );
    expect(container.firstChild).toBeNull();
  });

  it('starts collapsed by default, expands compact list and inline votes on click', () => {
    const onOpenModal = vi.fn();
    render(
      <RoomHistoryPanel
        rounds={SAMPLE_HISTORY}
        mode="simplified"
        modalOpen={false}
        onOpenModal={onOpenModal}
        onCloseModal={vi.fn()}
      />,
    );

    const toggle = screen.getByRole('button', { expanded: false });
    expect(toggle).toBeInTheDocument();
    expect(screen.queryByText('Luigi')).not.toBeInTheDocument();

    // Expand compact sidebar list
    fireEvent.click(toggle);
    expect(screen.getByText('#2')).toBeInTheDocument();

    // Expand round row to inspect individual participant votes
    fireEvent.click(screen.getByText('#2'));
    expect(screen.getByText('Luigi')).toBeInTheDocument();
    expect(screen.getByText('Alice')).toBeInTheDocument();

    // Click "open full history"
    const openFullBtn = screen.getByRole('button', {
      name: /apri storico completo|open full history|ver historial|ouvrir/i,
    });
    fireEvent.click(openFullBtn);
    expect(onOpenModal).toHaveBeenCalledTimes(1);
  });

  it('renders full history modal when modalOpen is true', () => {
    render(
      <RoomHistoryPanel
        rounds={SAMPLE_HISTORY}
        mode="simplified"
        modalOpen
        onOpenModal={vi.fn()}
        onCloseModal={vi.fn()}
      />,
    );
    expect(screen.getByRole('dialog')).toBeInTheDocument();
    expect(screen.getByText('Round 2')).toBeInTheDocument();
    expect(screen.getByText('Luigi')).toBeInTheDocument();
    expect(screen.getByText('Alice')).toBeInTheDocument();
  });
});

import React from 'react';

const stages = ['Booked', 'Received', 'Under Diagnosis', 'Under Repair', 'Ready', 'Delivered'];
// These two statuses share a position with one of the six stages.
const shared = { 'Waiting for Part': 3, Unrepairable: 4 };

const position = (status) => shared[status] ?? stages.indexOf(status);
const tone = (status) => status.toLowerCase().replaceAll(' ', '-');

export function StatusBadge({ status, label }) {
  return <span className={'badge tone-' + tone(status)}>{label(status)}</span>;
}

// A thin bar for order rows. The badge beside it already says the status in words.
export function ProgressBar({ status }) {
  const at = position(status);
  return (
    <div className={'progress tone-' + tone(status)} aria-hidden="true">
      {stages.map((stage, i) => (
        <i key={stage} className={i <= at ? 'done' : ''} style={{ '--i': i }} />
      ))}
    </div>
  );
}

// The stages one order goes through. A walk-in order starts at Received, and a laptop
// that cannot be repaired goes from Unrepairable straight to Delivered.
function stepsFor(status, source, unrepairable) {
  return [
    ...(source === 'walk_in' ? [] : ['Booked']),
    'Received',
    'Under Diagnosis',
    ...(unrepairable || status === 'Unrepairable'
      ? ['Unrepairable']
      : [status === 'Waiting for Part' ? status : 'Under Repair', 'Ready']),
    'Delivered',
  ];
}

// The labelled version for the order page.
export function RepairSteps({ status, source, unrepairable, label }) {
  const steps = stepsFor(status, source, unrepairable);
  const at = steps.indexOf(status);
  if (at < 0) return null;
  return (
    <ol className="steps">
      {steps.map((stage, i) => (
        <li
          key={stage}
          className={i < at ? 'done' : i === at ? 'done current' : ''}
          aria-current={i === at ? 'step' : undefined}
          style={{ '--i': i }}
        >
          {label(stage)}
        </li>
      ))}
    </ol>
  );
}

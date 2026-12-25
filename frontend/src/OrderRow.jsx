import React from 'react';
import { Icon } from './icons';
import { ProgressBar, StatusBadge } from './OrderStatus';

export function OrderRow({ order, index, open, tr, label, showTechnician, manage }) {
  const { device } = order;
  return (
    <article className={'order-row' + (open ? ' open' : '')} style={{ '--i': index }}>
      <span className="device-icon">
        <Icon name="laptop" />
      </span>
      <div className="order-device">
        <strong>
          <bdi>
            {device?.brand} {device?.model}
          </bdi>
        </strong>
        <p>
          {tr('Serial number', 'الرقم التسلسلي')} · <bdi>{device?.serial_number}</bdi>
        </p>
        <p className="order-number" dir="ltr">
          {order.order_number}
        </p>
      </div>
      <div className="order-fault">
        <p>
          <bdi>{order.fault_description}</bdi>
        </p>
        <small>
          {label(order.source)}
          {showTechnician && (
            <>
              {' · '}
              {order.technician_id
                ? tr('Technician', 'الفنّي') + ' #' + order.technician_id
                : tr('Unassigned', 'غير معيّن')}
            </>
          )}
        </small>
        {order.cancel_reason && <p className="hint">{order.cancel_reason}</p>}
      </div>
      <div className="order-state">
        <StatusBadge status={order.status} label={label} />
        <ProgressBar status={order.status} />
        <small>
          <span>{tr('Last update', 'آخر تحديث')}</span>{' '}
          <time dir="ltr">{order.updated_at || order.created_at || '—'}</time>
        </small>
      </div>
      <button className="quiet" onClick={manage}>
        {tr('Manage', 'إدارة')}
      </button>
    </article>
  );
}

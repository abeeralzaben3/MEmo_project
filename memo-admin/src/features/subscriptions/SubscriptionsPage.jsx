import { useSearchParams } from 'react-router';
import DataTable from '../../components/DataTable.jsx';
import '../accounts/accounts.css';

const columns = [
  {
    key: 'user',
    label: 'Account holder',
    render: (subscription) => subscription.user?.full_name ?? '—',
  },
  { key: 'subscriber_type', label: 'Subscriber type' },
  { key: 'plan_type', label: 'Plan' },
  {
    key: 'amount',
    label: 'Amount',
    render: ({ amount, currency }) =>
      amount == null ? '—' : [amount, currency].filter(Boolean).join(' '),
  },
  { key: 'start_date', label: 'Start date' },
  { key: 'end_date', label: 'End date' },
  { key: 'subscription_status', label: 'Subscription status' },
  { key: 'payment_status', label: 'Payment status' },
];

export default function SubscriptionsPage() {
  const [filters, setFilters] = useSearchParams();

  function updateFilter(event) {
    const { name, value } = event.target;
    const nextFilters = new URLSearchParams(filters);

    nextFilters.delete('page');

    if (value) {
      nextFilters.set(name, value);
    } else {
      nextFilters.delete(name);
    }

    setFilters(nextFilters);
  }

  return (
    <section className="accounts-page" aria-labelledby="subscriptions-title">
      <h1 id="subscriptions-title">Subscriptions</h1>
      <p>View subscription plans, dates, and payment status.</p>

      <div className="accounts-card">
        <div className="accounts-filters">
          <label>
            Subscriber type
            <select
              name="subscriber_type"
              value={filters.get('subscriber_type') ?? ''}
              onChange={updateFilter}
            >
              <option value="">All types</option>
              <option value="child">Child</option>
              <option value="specialist">Specialist</option>
            </select>
          </label>

          <label>
            Subscription status
            <select
              name="subscription_status"
              value={filters.get('subscription_status') ?? ''}
              onChange={updateFilter}
            >
              <option value="">All statuses</option>
              <option value="pending">Pending</option>
              <option value="active">Active</option>
              <option value="expired">Expired</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </label>
        </div>

        <DataTable
          caption="Subscriptions"
          columns={columns}
          rows={[]}
          emptyMessage="Subscription data will appear once Memo is connected."
        />
      </div>
    </section>
  );
}
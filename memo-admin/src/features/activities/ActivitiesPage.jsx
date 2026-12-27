import DataTable from '../../components/DataTable.jsx';
import '../accounts/accounts.css';

const columns = [
  { key: 'code', label: 'Code' },
  { key: 'title', label: 'English title' },
  {
    key: 'title_ar',
    label: 'Arabic title',
    render: (activity) => (
      <span lang="ar" dir="rtl">{activity.title_ar ?? '—'}</span>
    ),
  },
  {
    key: 'learning_objective',
    label: 'Learning objective',
    render: (activity) => activity.learning_objective?.code ?? '—',
  },
  { key: 'template_key', label: 'Template' },
  {
    key: 'is_active',
    label: 'Status',
    render: (activity) => (activity.is_active ? 'Active' : 'Inactive'),
  },
];

export default function ActivitiesPage() {
  return (
    <section className="accounts-page" aria-labelledby="activities-title">
      <h1 id="activities-title">Activities</h1>
      <p>View Memo’s learning activities and their linked objectives.</p>

      <div className="accounts-card">
        <DataTable
          caption="Activity library"
          columns={columns}
          rows={[]}
          emptyMessage="Activities will appear once Memo is connected."
        />
      </div>
    </section>
  );
}
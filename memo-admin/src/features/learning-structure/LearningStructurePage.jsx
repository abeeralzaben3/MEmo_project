import { Link, useSearchParams } from 'react-router';
import DataTable from '../../components/DataTable.jsx';
import '../accounts/accounts.css';

const nameColumns = [
  { key: 'code', label: 'Code' },
  { key: 'name', label: 'English name' },
  {
    key: 'name_ar',
    label: 'Arabic name',
    render: (row) => <span lang="ar" dir="rtl">{row.name_ar ?? '—'}</span>,
  },
];

const sections = [
  {
    value: 'domains',
    title: 'Learning Domains',
    columns: [
      ...nameColumns,
      { key: 'skill_type', label: 'Skill type' },
    ],
  },
  {
    value: 'categories',
    title: 'Skill Categories',
    columns: [
      ...nameColumns,
      { key: 'learning_domain_id', label: 'Domain ID' },
    ],
  },
  {
    value: 'sub-skills',
    title: 'Sub-skills',
    columns: [
      ...nameColumns,
      { key: 'skill_category_id', label: 'Category ID' },
    ],
  },
  {
    value: 'objectives',
    title: 'Learning Objectives',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'description', label: 'English description' },
      {
        key: 'description_ar',
        label: 'Arabic description',
        render: (row) => (
          <span lang="ar" dir="rtl">{row.description_ar ?? '—'}</span>
        ),
      },
      { key: 'sub_skill_id', label: 'Sub-skill ID' },
    ],
  },
];

export default function LearningStructurePage() {
  const [params] = useSearchParams();
  const currentSection =
    sections.find(({ value }) => value === params.get('section')) ?? sections[0];

  return (
    <section className="accounts-page" aria-labelledby="learning-structure-title">
      <h1 id="learning-structure-title">Learning Structure</h1>
      <p>View Memo’s learning domains, skills, and objectives.</p>

      <div className="accounts-card">
        <nav className="accounts-statuses" aria-label="Learning structure sections">
          {sections.map(({ value, title }) => (
            <Link
              key={value}
              to={
                value === 'domains'
                  ? '/admin/learning-structure'
                  : `/admin/learning-structure?section=${value}`
              }
              aria-current={currentSection.value === value ? 'page' : undefined}
            >
              {title}
            </Link>
          ))}
        </nav>

        <DataTable
          caption={currentSection.title}
          columns={currentSection.columns}
          rows={[]}
          emptyMessage="Records will appear once Memo is connected."
        />
      </div>
    </section>
  );
}
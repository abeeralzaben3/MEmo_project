import { useEffect, useState } from 'react';
import api from '../../services/api.js';
import DataTable from '../../components/DataTable.jsx';
import '../accounts/accounts.css';
import './assignments.css';

const columns = [
  {
    key: 'activity',
    label: 'Activity',
    render: (assignment) => assignment.external_activity?.title ?? assignment.activity?.title ?? '—',
  },
  {
    key: 'level',
    label: 'Difficulty',
    render: (assignment) => assignment.external_activity?.difficulty ?? assignment.level?.difficulty ?? '—',
  },
  {
    key: 'specialist',
    label: 'Specialist',
    render: (assignment) => assignment.specialist?.name ?? '—',
  },
  { key: 'child', label: 'Child', render: row => row.child.name },
  { key: 'due_date', label: 'Due date' },
];

export default function AssignmentsPage() {
  const [queue, setQueue] = useState(null);
  const [page, setPage] = useState(1);
  const [busy, setBusy] = useState(null);
  const [message, setMessage] = useState('');


  useEffect(() => {
    const controller = new AbortController();
    setQueue(null);
    api.get('/api/admin/assignments', { params: { page, include_added: 1 }, signal: controller.signal })
      .then(({ data }) => setQueue(data))
      .catch(() => {
        if (!controller.signal.aborted) setMessage('Could not load requests. Please refresh.');
      });
    return () => controller.abort();
  }, [page]);

  async function changeAssignment(row) {
    const removing = Boolean(row.published_at);
    setBusy(row.id);
    setMessage('');
    try {
      const {data} = await api.post('/api/admin/assignments/' + row.id + (removing ? '/unpublish' : '/publish'));
      if (Boolean(data.published_at) === removing || data.id !== row.id) throw new Error('Publication not confirmed');
      setQueue(current => ({...current, data:current.data.map(item => item.id === row.id ? data : item)}));
      setMessage((row.external_activity?.title ?? row.activity?.title) + (removing ? ' removed from ' : ' added to ') + row.child.name + '’s tasks.');
    } catch (error) {
      setMessage(error.response?.data?.message || 'Could not update the assignment.');
    } finally {
      setBusy(null);
    }
  }

  const review = {
    key: 'review', label: 'Actions',
    render: row => (
      <div className="assignment-action">
        {row.published_at && <span className="assignment-added">✓ Added</span>}
        {(!row.published_at || ['assigned', 'in_progress'].includes(row.status)) && (
          <button className={row.published_at ? 'assignment-add assignment-remove' : 'assignment-add'}
            disabled={busy !== null} onClick={() => changeAssignment(row)}
            aria-label={(row.published_at ? 'Remove ' : 'Add ') + (row.external_activity?.title ?? row.activity?.title)
              + (row.published_at ? ' from ' : ' to ') + row.child.name + '’s tasks'}>
            {row.published_at ? (busy === row.id ? 'Removing…' : '× Remove') : (busy === row.id ? 'Adding…' : '✓ Add')}
          </button>
        )}
      </div>
    ),
  };

  return (
    <section className="accounts-page" aria-labelledby="assignments-title">
      <h1 id="assignments-title">Assignments</h1>
      <p>Approve a specialist’s request to add the activity to the child’s tasks.</p>

      <div className="accounts-card">
        <DataTable
          caption="Specialist requests · Pending first"
          columns={[...columns, review]}
          rows={queue?.data ?? []}
          emptyMessage={queue ? 'No assignment requests.' : message || 'Loading…'}
        />
        {message && <p role="status" className="assignment-message">{message}</p>}
        {queue?.last_page > 1 && <>
          <button disabled={busy || page === 1} onClick={() => setPage(page - 1)}>Previous</button>
          <span> {page} / {queue.last_page} </span>
          <button disabled={busy || page >= queue.last_page} onClick={() => setPage(page + 1)}>Next</button>
        </>}
      </div>
    </section>
  );
}
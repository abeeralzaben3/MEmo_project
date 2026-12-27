import { useState, useEffect } from 'react';
import { Icon } from '../../layouts/navigation.jsx';
import { Link } from 'react-router';
import api from '../../services/api';
import './dashboard.css';
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  Legend,
  ResponsiveContainer,
} from 'recharts';



export default function DashboardPage() {
  const [days, setDays] = useState('30');
  const [data, setData] = useState(null);
  const [summary, setSummary] = useState(null);
  const timeline = summary?.charts?.assignments_timeline ?? [];



  const specialistsUrl = '/admin/specialists?status=pending';
  const linksUrl = '/admin/children?status=awaiting_admin';
  const assignmentsUrl = '/admin/assignments';
  const [error,setError] = useState('');
  useEffect(() => {
    const controller = new AbortController();
    const signal = controller.signal;
    setError('');
    Promise.all([
      api.get('/api/admin/dashboard', {signal}),
      api.get('/api/admin/dashboard/summary', {params:{days}, signal}),
    ]).then(([overview,report]) => {
      setData(overview.data);
      setSummary(report.data);
    }).catch(() => {
      if (!signal.aborted) setError('Could not load dashboard data. Refresh to try again.');
    });
    return () => controller.abort();
  }, [days]);

  const queues = [
    { title: 'Specialist verification', count: summary?.counts?.pending_specialists, url: specialistsUrl,
      names: summary?.latest_pending_specialists?.map(item => item.user?.full_name || item.specialization) },
    { title: 'Activity requests', count: summary?.counts?.pending_assignments, url: assignmentsUrl,
      names: summary?.latest_pending_assignments?.map(item => [item.activity_title, item.child_name].filter(Boolean).join(' · ') || 'Assignment #' + item.id) },
  ];
  const subscriptions = summary?.charts?.active_subscriptions;
  const statuses = summary?.charts?.specialist_verification;
  const total = statuses ? statuses.approved + statuses.pending + statuses.rejected : 0;
  const approved = total ? statuses.approved / total * 100 : 0;
  const pending = total ? statuses.pending / total * 100 : 0;
  const metrics = [
    ['Users', data?.users, 'users', 'All registered accounts', '/admin/accounts'],
    ['Approved specialists', statuses?.approved, 'badge', 'Specialists verified by Memo', '/admin/specialists?status=approved'],
    ['Pending assignments', summary?.counts?.pending_assignments, 'check', 'Awaiting approval for a child', assignmentsUrl],
    ['Active subscriptions', subscriptions && subscriptions.child + subscriptions.specialist, 'card',
      subscriptions ? 'Children ' + subscriptions.child + ' · Specialists ' + subscriptions.specialist : 'Children and specialists', '/admin/subscriptions'],
  ];
  const actions = [
    ['Manage users', '/admin/accounts', 'users'],
    ['Specialist verification', specialistsUrl, 'badge', queues[0].count],
    ['Activity requests', assignmentsUrl, 'check', queues[1].count],
    ['Child link requests', linksUrl, 'tree', summary?.counts?.pending_links],
  ];
  return (
    <section className="dashboard memo-overview" aria-labelledby="dashboard-title">
      <header className="overview-heading">
        <div>
          <span>Memo / Administration</span>
          <h1 id="dashboard-title">Platform overview</h1>
          <p>Review requests and track activity across Memo.</p>
        </div>
        <label>Reporting period
          <select value={days} onChange={e => setDays(e.target.value)}>
            <option value="7">Last 7 days</option>
            <option value="30">Last 30 days</option>
          </select>
        </label>
      </header>
      {error && <p role="alert">{error}</p>}
      <nav className="overview-links" aria-label="Quick access">
        {actions.map(([label,url,icon,count]) => <Link key={url} to={url}>
          <Icon name={icon} size={21}/>{label}
          {count != null && <b aria-label={count + ' pending'}>{count}</b>}
        </Link>)}
      </nav>
      <dl className="dashboard-metrics">
        {metrics.map(([label,value,icon,note,url]) => <div key={label}>
          <dt>{label}<Icon name={icon} size={25}/></dt>
          <dd>{value ?? '—'}</dd>
          <dd><Link to={url}>View {label.toLowerCase()} ↗</Link><p>{note}</p></dd>
        </div>)}
      </dl>
      <div className="dashboard-panels">
        <section className="dashboard-panel" aria-labelledby="timeline-title">
          <div className="dashboard-panel-header">
            <div><h2 id="timeline-title">Assignment activity</h2>
              <p>Assignments created and published in the last {days} days</p></div>

          </div>
          {!summary ? <p role="status">{error ? 'Activity unavailable' : 'Loading…'}</p> :
            timeline.some(point => point.created || point.published) ?
            <ResponsiveContainer width="100%" height={280}>
              <BarChart data={timeline} margin={{top:20,right:6,left:0,bottom:0}}>
                <CartesianGrid vertical={false} stroke="#ede7f4" />
                <XAxis dataKey="date" tickFormatter={date => date.slice(5)} minTickGap={18} tickLine={false} axisLine={false}/>
                <YAxis allowDecimals={false} width={32} tickLine={false} axisLine={false}/>
                <Tooltip />
                <Legend />
                <Bar isAnimationActive={false} dataKey="created" name="Created" fill="#65789d" radius={[4,4,0,0]} maxBarSize={28}/>
                <Bar isAnimationActive={false} dataKey="published" name="Published" fill="#0a9e7c" radius={[4,4,0,0]} maxBarSize={28}/>
              </BarChart>
            </ResponsiveContainer> : <p>No assignments created or published in the last {days} days.</p>}
        </section>
        <section className="dashboard-panel">
          <h2>Specialists</h2>
          <p>Verification status across all specialists</p>
          <div className={total ? 'status-ring' : 'status-ring empty'} style={{ '--approved': approved + '%', '--review': (approved + pending) + '%' }}>
            <strong>{statuses ? total : '—'}</strong>Specialists
          </div>
          <dl className="dashboard-breakdown">
            {['Pending','Approved','Rejected'].map(status => (
              <div key={status}><dt>{status}</dt><dd>{summary?.charts?.specialist_verification?.[status.toLowerCase()] ?? '—'}</dd></div>
            ))}
          </dl>
        </section>
      </div>
      <section className="dashboard-panel" aria-label="Pending reviews">
        <h2>Latest requests</h2>
        {queues.map(({title,count,names,url}) => <details key={url}>
          <summary>{title} · {count ?? '—'} pending</summary>
          <ul>{names?.map((name,index) => <li key={index}>{name}</li>)}</ul>
          <Link to={url}>Review {title.toLowerCase()} →</Link>
        </details>)}
      </section>
    </section>
  );
}

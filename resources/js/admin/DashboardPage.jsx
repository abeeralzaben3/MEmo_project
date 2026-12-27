import React, { useState, useEffect } from 'react';
import { createRoot } from 'react-dom/client';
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



async function loadDashboardData(url, loginUrl, signal) {
  const response = await fetch(url, {
    mode: 'same-origin', credentials: 'same-origin', signal,
    headers: { Accept: 'application/json' },
  });
  if (response.status === 401) {
    window.location.replace(loginUrl);
    return null;
  }
  if (!response.ok) throw new Error('Could not load dashboard data. Refresh to try again.');
  return response.json();
}

function DashboardPage({ dashboardUrl, summaryUrl, loginUrl, specialistsUrl, assignmentsUrl }) {
  const [days, setDays] = useState('7');
  const [data, setData] = useState(null);
  const [summary, setSummary] = useState(null);
  const [error, setError] = useState('');
  const timeline = summary?.charts?.assignments_timeline ?? [];

  const metrics = [
    { label:'Users', value:data?.users },
    { label:'Approved specialists', value:summary?.charts?.specialist_verification?.approved },
    { label:'Pending assignments', value:summary?.counts?.pending_assignments },
    { label:'Active subscriptions', value:summary?.charts?.active_subscriptions
      ? summary.charts.active_subscriptions.child + summary.charts.active_subscriptions.specialist : null },
  ];

  useEffect(() => {
    const controller = new AbortController();
    loadDashboardData(dashboardUrl, loginUrl, controller.signal).then(setData).catch((error) => {
      if (error.name !== 'AbortError') setError(error.message);
    });
    return () => controller.abort();
  }, [dashboardUrl, loginUrl]);

  useEffect(() => {
    const controller = new AbortController();
    const url = new URL(summaryUrl, window.location.origin);
    url.searchParams.set('days', days);
    loadDashboardData(url, loginUrl, controller.signal).then(setSummary).catch((error) => {
      if (error.name !== 'AbortError') setError(error.message);
    });
    return () => controller.abort();
  }, [days, summaryUrl, loginUrl]);



  const queues = [
    { title: 'Specialist verification', count: summary?.counts?.pending_specialists, url: specialistsUrl+'?status=pending',
      names: summary?.latest_pending_specialists?.map(item => item.user?.full_name || item.specialization) },
    { title: 'Activity requests', count: summary?.counts?.pending_assignments, url: assignmentsUrl,
      names: summary?.latest_pending_assignments?.map(item => [item.activity_title, item.child_name].filter(Boolean).join(' · ') || 'Assignment #' + item.id) },
  ];
  const subscriptions = summary?.charts?.active_subscriptions;
  return (
    <section className="dashboard memo-overview" aria-labelledby="dashboard-title">
      <h1 id="dashboard-title">Dashboard</h1>
      {error && <p role="alert">{error}</p>}
      <section className="review-queues" aria-label="Pending reviews">
        {queues.map(({title, count, url, names}) => (
          <div className="review-queue" key={title}>
            <a href={url}>
              <strong>{count ?? '—'}</strong>
              <span>{title}<small>{count === 0 ? 'All caught up' : 'Pending review'}</small></span>
              <b>{count ? 'Review' : 'View'}</b>
            </a>
            {names?.length > 0 && <details>
              <summary>Latest requests</summary>
              <ul>{names.map((name,i) => <li key={i}>{name}</li>)}</ul>
            </details>}
          </div>
        ))}
      </section>
      <a className="review-queue" href={specialistsUrl.replace(/specialists$/, 'children')+'?status=awaiting_admin'}>
        Child link requests · {summary?.counts?.pending_links ?? '—'} awaiting admin review →
      </a>
      <dl className="dashboard-metrics">
        {metrics.map(({label,value}) => <div key={label}><dt>{label}</dt><dd>{value ?? '—'}</dd></div>)}
      </dl>
      <div className="dashboard-panels">
        <section className="dashboard-panel" aria-labelledby="timeline-title">
          <div className="dashboard-panel-header">
            <h2 id="timeline-title">Assignment activity</h2>
            <select aria-label="Reporting period" value={days} onChange={e => setDays(e.target.value)}>
              <option value="7">Last 7 days</option>
              <option value="30">Last 30 days</option>
            </select>
          </div>
          {!summary ? <p role="status">{error ? 'Activity unavailable' : 'Loading…'}</p> :
            timeline.some(point => point.created || point.published) ?
            <ResponsiveContainer width="100%" height={230}>
              <BarChart data={timeline} margin={{top:20,right:6,left:0,bottom:0}}>
                <CartesianGrid vertical={false} stroke="#ede7f4" />
                <XAxis dataKey="date" tickFormatter={date => date.slice(5)} minTickGap={18} tickLine={false} axisLine={false}/>
                <YAxis allowDecimals={false} width={32} tickLine={false} axisLine={false}/>
                <Tooltip />
                <Legend />
                <Bar dataKey="created" name="Created" fill="#6815bc" radius={[4,4,0,0]} maxBarSize={28}/>
                <Bar dataKey="published" name="Published" fill="#53b99c" radius={[4,4,0,0]} maxBarSize={28}/>
              </BarChart>
            </ResponsiveContainer> : <p>No assignments created or published in the last {days} days.</p>}
        </section>
        <section className="dashboard-panel">
          <h2>Specialists</h2>
          <dl className="dashboard-breakdown">
            {['Pending','Approved','Rejected'].map(status => (
              <div key={status}><dt>{status}</dt><dd>{summary?.charts?.specialist_verification?.[status.toLowerCase()] ?? '—'}</dd></div>
            ))}
          </dl>
          {subscriptions && <p>Active subscriptions<br/>Children {subscriptions.child} · Specialists {subscriptions.specialist}</p>}
        </section>
      </div>
    </section>
  );
}
const dashboard = document.querySelector('[data-admin-dashboard]');
if (dashboard) createRoot(dashboard).render(<DashboardPage {...dashboard.dataset} />);

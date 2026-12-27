import { useEffect, useRef, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router';
import { Icon, pages } from './navigation.jsx';
import api from '../services/api.js';
import './admin-header.css';

export default function AdminHeader({ name, initial, user, openMenu, compact, setCompact }) {
  const { pathname } = useLocation();
  const navigate = useNavigate();
  const search = useRef(null);
  const header = useRef(null);
  const [term, setTerm] = useState('');
  const [panel, setPanel] = useState('');
  const results = pages.filter(([label]) => label.toLowerCase().includes(term.trim().toLowerCase()));
  const pageName = pages.find(([, url]) => url === pathname.replace(/\/+$/, ''))?.[0];
  const [notifications, setNotifications] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [message, setMessage] = useState('');

  useEffect(() => {
    setPanel('');
    setTerm('');
  }, [pathname]);

  useEffect(() => {
    function key(event) {
      if (document.querySelector('.admin-drawer[open]')) return;
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        setPanel('search');
        search.current.focus();
      } else if (event.key === 'Escape') {
        setPanel('');
        search.current.blur();
      }
    }
    function outside(event) {
      if (!header.current.contains(event.target) || !event.target.closest('.admin-tools')) setPanel('');
    }
    document.addEventListener('keydown', key);
    document.addEventListener('pointerdown', outside);
    return () => {
      document.removeEventListener('keydown', key);
      document.removeEventListener('pointerdown', outside);
    };
  }, []);

  const showNotifications = panel === 'notifications';
  useEffect(() => {
    const controller = new AbortController();
    async function load() {
      try {
        const { data } = await api.get('/api/admin/notifications', { signal: controller.signal });
        setNotifications(data.notifications);
        setUnreadCount(data.unread_count);
        setMessage(data.notifications.length ? '' : 'No notifications yet.');
      } catch {
        if (!controller.signal.aborted) setMessage('Notifications are unavailable. Reopen to retry.');
      }
    }
    load();
    const timer = setInterval(load, 60000);
    return () => { clearInterval(timer); controller.abort(); };
  }, [showNotifications]);

  function toggle(id) {
    setPanel(current => current === id ? '' : id);
  }


  return (
    <header className="admin-header admin-header-content" ref={header}>
      <button className="mobile-menu" aria-label="Open navigation" onClick={() => { setPanel(''); openMenu(); }}><Icon name="menu"/></button>
      <nav className="admin-breadcrumb" aria-label="Breadcrumb">
        <Link to="/admin">Administration</Link>
        {pageName && (
          <>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{pageName}</span>
          </>
        )}
      </nav>

      <div className="admin-tools">
      <form className={panel === 'search' ? 'admin-search searching' : 'admin-search'} role="search" onSubmit={event => {
        event.preventDefault();
        if (results.length) { navigate(results[0][1]); setPanel(''); search.current.blur(); }
      }}>
        <label><Icon name="search"/>
          <input ref={search} aria-label="Search admin pages" placeholder="Search" value={term}
            onFocus={() => setPanel('search')} onClick={() => setPanel('search')}
            onChange={event => { setTerm(event.target.value); setPanel('search'); }}/>
          <kbd>{navigator.platform.includes('Mac') ? '⌘ K' : 'Ctrl K'}</kbd>
        </label>
        {panel === 'search' && <div className="tool-panel">
          {results.map(([label,url,icon]) => <Link key={url} to={url} onClick={() => setPanel('')}><Icon name={icon}/>{label}</Link>)}
          {!results.length && <p>No matching pages</p>}
        </div>}
      </form>
      <div className="admin-notifications">
        <button className="notification-trigger" onClick={() => toggle('notifications')} aria-expanded={showNotifications}
          aria-label={unreadCount ? `Notifications, ${unreadCount} unread` : 'Notifications'}
        >
          <Icon name="bell"/>
          {unreadCount > 0 && (
            <span className="notification-count" aria-hidden="true">
              {unreadCount > 99 ? '99+' : unreadCount}
            </span>
          )}
        </button>

        {showNotifications && <section className="notification-panel" aria-labelledby="notifications-title">
          <h2 id="notifications-title">Notifications</h2>

          {message ? (
            <p role="status">{message}</p>
          ) : (
            <ul>
              {notifications.map((notification) => (
                <li key={notification.id}>
                  <strong>{notification.title}</strong>
                  {!notification.is_read && (
                    <span className="notification-unread">Unread</span>
                  )}
                  <p>{notification.message}</p>
                </li>
              ))}
            </ul>
          )}
        </section>}
      </div>
      <div className="admin-settings">
        <button aria-label="Display settings" aria-expanded={panel === 'settings'} onClick={() => toggle('settings')}><Icon name="settings"/></button>
        {panel === 'settings' && <div className="tool-panel">
          <strong>Display settings</strong>
          <label><input type="checkbox" checked={compact} onChange={event => setCompact(event.target.checked)}/> Compact navigation</label>
        </div>}
      </div>
      <div className="admin-profile">
        <button aria-label="Account menu" aria-expanded={panel === 'profile'} onClick={() => toggle('profile')}>
          <span className="admin-initial">{initial}</span><Icon name="down" size={15}/>
        </button>
        {panel === 'profile' && <div className="tool-panel">
          <strong>{name}</strong><small>{user?.email}</small>
        </div>}
      </div>
      </div>
    </header>
  );
}
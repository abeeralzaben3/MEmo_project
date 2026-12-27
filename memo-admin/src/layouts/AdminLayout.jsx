import { useEffect, useRef, useState } from 'react';
import axios from 'axios';
import { Link, Navigate, NavLink, Outlet, useLocation } from 'react-router';
import AdminHeader from './AdminHeader.jsx';
import { groups, Icon } from './navigation.jsx';
import api from '../services/api.js';

export default function AdminLayout() {
  const [signingOut, setSigningOut] = useState(false);
  const [logoutError, setLogoutError] = useState('');

  async function logout() {
    setSigningOut(true);
    setLogoutError('');
    try {
      await api.post('/logout');
      setSession('signin');
    } catch {
      setLogoutError('Could not sign out. Please try again.');
      setSigningOut(false);
    }
  }

  const [user, setUser] = useState(null);
  const [session, setSession] = useState('checking');
  const [compact, setCompact] = useState(() => localStorage.getItem('memo.admin.compact') === 'true');
  const drawer = useRef(null);
  const location = useLocation();
  useEffect(() => {
    const controller = new AbortController();
    const interceptors = [api, axios].map(client => {
      const id = client.interceptors.response.use(undefined, error => {
        const status = error.response?.status;
        const path = error.config?.url;
        if (!controller.signal.aborted && path?.startsWith('/api/admin/') &&
            (status === 401 || status === 419 || (path === '/api/admin/me' && status === 403))) {
          setSession('signin');
        }
        return Promise.reject(error);
      });
      return () => client.interceptors.response.eject(id);
    });
    api.get('/api/admin/me', { signal: controller.signal })
      .then(({data}) => {
        if (data?.role !== 'admin') return setSession('signin');
        setUser(data);
        setSession('ready');
      })
      .catch(error => {
        if (!controller.signal.aborted && ![401,403,419].includes(error.response?.status)) setSession('error');
      });
    return () => {
      controller.abort();
      interceptors.forEach(remove => remove());
    };
  }, []);
  useEffect(() => { drawer.current?.close(); }, [location]);
  useEffect(() => {
    const wide = matchMedia('(min-width: 861px)');
    const resize = () => { if (wide.matches) drawer.current?.close(); };
    wide.addEventListener('change', resize);
    return () => wide.removeEventListener('change', resize);
  }, []);

  if (session === 'signin') {
    return <Navigate replace to="/admin/login" state={{from: location.pathname + location.search}} />;
  }
  if (session !== 'ready') {
    return <main className="login-page"><section className="login-card" role="status">
      {session === 'error' ? <>Unable to reach Memo. <button onClick={() => window.location.reload()}>Retry</button></> : 'Checking admin access…'}
    </section></main>;
  }

  const name = user?.full_name || 'Administrator';
  const initial = name.trim().charAt(0).toUpperCase();
  const sidebar = <div className="admin-sidebar-body">
    <Link className="admin-brand" to="/admin">
      <span className="memo-mark">m<span>.</span></span> MEMO <small>ADMIN</small>
    </Link>
    <div className="admin-identity">
      <span className="admin-initial">{initial}</span>
      <div><strong>{name}</strong><small>Platform administrator</small></div>
    </div>
    <nav aria-label="Administration">
      {groups.map(([group, links]) => <section key={group}>
        <h2>{group}</h2>
        {links.map(([label, url, icon]) => <NavLink key={url} className="admin-nav-link" to={url} end={url === '/admin'}>
          <Icon name={icon}/>{label}
        </NavLink>)}
      </section>)}
    </nav>
    <div className="admin-sidebar-footer">
      {logoutError && <p role="alert">{logoutError}</p>}
      <button className="admin-nav-link admin-logout" onClick={logout} disabled={signingOut}>
        <Icon name="logout"/>{signingOut ? 'Signing out…' : 'Logout'}
      </button>
    </div>
  </div>;

  return <div className={compact ? 'admin-layout is-compact' : 'admin-layout'}>
    <aside className="admin-sidebar">{sidebar}</aside>
    <dialog className="admin-drawer" aria-label="Administration menu" ref={drawer}>
      <button aria-label="Close navigation" onClick={() => drawer.current.close()}><Icon name="close"/></button>
      {sidebar}
    </dialog>
    <div className="admin-workspace">
      <AdminHeader user={user} initial={initial} name={name} openMenu={() => drawer.current.showModal()}
        compact={compact} setCompact={value => {
          setCompact(value);
          localStorage.setItem('memo.admin.compact', String(value));
        }}/>
      <main className="admin-content"><Outlet /></main>
    </div>
  </div>;
}

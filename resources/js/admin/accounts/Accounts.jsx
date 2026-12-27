import React, { useEffect, useRef, useState } from 'react';
import axios from 'axios';
import './accounts.css';

const roles = ['parent', 'specialist', 'child'];
const statuses = ['active', 'inactive', 'suspended'];
const columns = { full_name:'User', phone:'Phone', role:'Role', status:'Status', created_at:'Joined' };
const title = text => text.charAt(0).toUpperCase() + text.slice(1);
const date = value => value ? new Date(value).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'}) : '—';
const failure = error => error.response?.data?.message || 'Could not reach Memo. Please try again.';
const icons = {
  search:'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6',
  close:'M6 6l12 12M18 6L6 18',
  copy:'M8 8h12v13H8zM4 16V3h12',
};
function Icon({name}) {
  return <svg width="17" height="17" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round"><path d={icons[name]}/></svg>;
}
function Badge({value}) {
  return <span className={'ac-badge ' + value}>{title(value)}</span>;
}
function Person({row}) {
  return <span className="ac-person">
    <i>{row.full_name.trim()[0]?.toUpperCase()}</i>
    <span><b>{row.full_name}</b><small>{row.email || 'Parent-managed profile'}</small></span>
  </span>;
}
function AccountDialog({endpoint,mode,row,close,done}) {
  const dialog = useRef(null);
  const role = row.role;
  const [info,setInfo] = useState(null);
  const [busy,setBusy] = useState(false);
  const [error,setError] = useState('');
  const [copied,setCopied] = useState(false);
  const details = mode === 'details';
  const child = role === 'child';
  const heading = ({details:'User details',active:'Activate account',inactive:'Deactivate account',suspended:'Suspend account'})[mode];
  useEffect(() => {
    const node = dialog.current;
    node.showModal();
    const controller = new AbortController();
    if (details) axios.get(endpoint+'/'+row.id,{signal:controller.signal})
      .then(({data}) => setInfo(data)).catch(e => { if(!controller.signal.aborted) setError(failure(e)); });
    return () => {controller.abort();node.close();};
  },[details,endpoint,row?.id]);

  async function submit(event) {
    event.preventDefault();
    if (busy || !statuses.includes(mode)) return;
    setBusy(true); setError('');
    try {
      const headers = {Accept:'application/json'};
      const token = document.querySelector('meta[name="csrf-token"]')?.content;
      if (token) headers['X-CSRF-TOKEN'] = token;
      await axios.patch(endpoint+'/'+row.id+'/status',{status:mode},{headers});
      done('Account status updated.');
    } catch (e) {
      setError(failure(e));
      setBusy(false);
      dialog.current?.scrollTo(0,0);
    }
  }

  const facts = info && {
    'Phone':info.phone, 'Joined':date(info.created_at),'Last updated':date(info.updated_at),'User ID':'#'+info.id,
    ...(role==='parent' && {'Linked children':info.children?.join(', ') || 'None','Children count':info.children_count}),
    ...(child && {'Date of birth':info.child?.date_of_birth,'Gender':info.child?.gender,'Parents':info.child?.parents.join(', ') || 'None','Linked specialists':info.child?.specialists.join(', ') || 'None'}),
    ...(role==='specialist' && {'Specialization':info.specialist?.specialization,'Verification':info.specialist?.verification_status,'Qualification':info.specialist?.qualification,'Linked children':info.children_count}),
  };
  return <dialog ref={dialog} aria-labelledby="ac-title" onCancel={event => {event.preventDefault();if(!busy)close();}}>
    <div className="ac-line"><h2 id="ac-title">{heading}</h2><button className="ac-icon" disabled={busy} onClick={close} aria-label="Close"><Icon name="close"/></button></div>
    <p>{details ? 'Account information and access' : row.full_name}</p>
    {error && <p role="alert" className="ac-error">{error}</p>}
    {details ? <>
      {!info && !error && <p role="status">Loading details…</p>}
      {info && <>
        <div className="ac-summary"><Person row={info}/><div><Badge value={role}/> <Badge value={info.status}/></div></div>
        <dl className="ac-grid">{Object.entries(facts).map(([label,value]) => <div key={label}><dt>{label}</dt><dd>{value ?? '—'}</dd></div>)}</dl>
        <footer>{info.email && <button onClick={async () => {
          try {await navigator.clipboard.writeText(info.email);setCopied(true);} catch {setError('Copy the email directly from the profile.');}
        }}><Icon name="copy"/>{copied?'Copied':'Copy email'}</button>}
        <button className="ac-primary" onClick={close}>Close</button></footer>
      </>}
    </> : <form onSubmit={submit} autoComplete="off">
      <p>{mode==='active' ? 'Restore account access?' : 'Block access to Memo? Existing records and links will be kept.'}</p>
      <footer>
        <button type="button" disabled={busy} onClick={close}>Cancel</button>
        <button disabled={busy} className={mode==='suspended'?'ac-danger':'ac-primary'}>{busy?'Saving…':heading}</button>
      </footer>
    </form>}
  </dialog>;
}

export default function Accounts({endpoint='/api/admin/accounts',params,navigate}) {
  const [local,setLocal] = useState(() => new URLSearchParams(location.search));
  const filters = params || local;
  const query = filters.toString();
  const [modal,setModal] = useState(null);
  const [result,setResult] = useState(null);
  const [message,setMessage] = useState('');
  const [revision,refresh] = useState(0);
  const [error,setError] = useState('');
  const [menu,setMenu] = useState(null);
  const currentStatus = filters.get('status') || '';
  const sort = filters.get('sort') || 'created_at';
  const direction = filters.get('direction') || 'desc';

  function filter(values) {
    const next = new URLSearchParams(query);
    next.delete('page');
    Object.entries(values).forEach(([key,value]) => value ? next.set(key,value) : next.delete(key));
    if (navigate) navigate(next);
    else {
      window.history.replaceState(null,'',location.pathname+(next.size?'?'+next:''));
      setLocal(next);
    }
  }
  useEffect(() => {
    const controller = new AbortController();
    setResult(null); setError('');
    axios.get(endpoint,{params:new URLSearchParams(query),signal:controller.signal})
      .then(({data}) => {
        if(data.current_page > data.last_page) filter({page:data.last_page});
        else setResult(data);
      }).catch(e => {if(!controller.signal.aborted)setError(failure(e));});
    return () => controller.abort();
  },[endpoint,query,revision]);

  useEffect(() => {
    if (!menu) return;
    function dismiss(event) {
      if (!event.target.closest('.ac-menu,.ac-more')) setMenu(null);
    }
    function escape(event) { if(event.key==='Escape')setMenu(null); }
    document.addEventListener('pointerdown',dismiss);
    document.addEventListener('keydown',escape);
    window.addEventListener('resize',dismissMenu);
    function dismissMenu(){setMenu(null);}
    window.addEventListener('scroll',dismissMenu,true);
    return () => {
      document.removeEventListener('pointerdown',dismiss);
      document.removeEventListener('keydown',escape);
      window.removeEventListener('resize',dismissMenu);
      window.removeEventListener('scroll',dismissMenu,true);
    };
  },[menu]);
  function open(mode,row) {
    setMenu(null);setMessage('');setModal({mode,row});
  }
  function close() {
    setModal(null);
  }
  function more(event,row) {
    const rect = event.currentTarget.getBoundingClientRect();
    setMenu(menu?.row.id===row.id ? null : {row,style:{
      right:Math.max(8,window.innerWidth-rect.right),
      top:Math.max(6,Math.min(rect.bottom+3,window.innerHeight-148)),
    }});
  }
  return <section className="ac-directory" aria-labelledby="accounts-title">
    <div className="ac-line"><div><h1 id="accounts-title">Accounts</h1><p>Manage users and access to Memo.</p></div>
    </div>
    {message && <p role="status" className="ac-success">{message}</p>}
    <div className="ac-card">
      <form key={query} className="ac-filters" onSubmit={event => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        filter({role:form.get('role'), search:form.get('search').trim()});
      }}>
        <select aria-label="Account role" name="role" defaultValue={filters.get('role') || ''}>
          <option value="">All roles</option>
          {roles.map(r => <option key={r} value={r}>{title(r)}</option>)}
        </select>
        <label><Icon name="search"/><input name="search" aria-label="Search accounts" type="search" maxLength="150" defaultValue={filters.get('search')||''} placeholder="Search name, email or phone…"/></label>
        <button className="ac-primary">Search</button>
        <button type="button" onClick={event => {event.currentTarget.form.reset();filter({role:'',search:'',status:'',sort:'',direction:''});}}>Reset</button>
      </form>
      <nav aria-label="Account status">
        {['',...statuses].map(s => <button key={s} aria-pressed={currentStatus===s} onClick={() => filter({status:s})}>
          {s ? title(s) : 'All'} <span>{result ? result.counts[s||'all'] ?? 0 : '…'}</span>
        </button>)}
      </nav>
      <div className="ac-sort" aria-label="Sort accounts"><label>Sort by<select value={sort} onChange={e => filter({sort:e.target.value})}>{Object.entries(columns).map(([key,label]) => <option key={key} value={key}>{label}</option>)}</select></label>
        <button onClick={() => filter({direction:direction==='asc'?'desc':'asc'})}>{direction==='asc'?'Ascending ↑':'Descending ↓'}</button>
      </div>
      <div className="ac-scroll"><table aria-label="Memo accounts">
        <thead><tr>{Object.entries(columns).map(([key,label]) =>
          <th key={key} aria-sort={sort===key ? (direction==='desc'?'descending':'ascending'):'none'}>
            <button onClick={() => filter({sort:key,direction:sort===key && direction==='asc'?'desc':'asc'})}>
              {label} <span aria-hidden="true">{sort===key?(direction==='asc'?'↑':'↓'):'⇅'}</span>
            </button>
          </th>)}<th>Actions</th></tr></thead>
        <tbody>{result?.data.map(row => <tr key={row.id}>
          <td><button className="ac-person-button" onClick={() => open('details',row)}><Person row={row}/></button></td>
          <td>{row.phone || '—'}</td><td><Badge value={row.role}/></td><td><Badge value={row.status}/></td>
          <td>{date(row.created_at)}</td>
          <td>
            <button className="ac-icon ac-more" aria-label={'Actions for '+row.full_name} aria-expanded={menu?.row.id===row.id} onClick={event => more(event,row)}>⋮</button>
          </td>
        </tr>)}</tbody>
      </table></div>
      {error ? <div className="ac-empty" role="alert">{error} <button onClick={() => refresh(revision+1)}>Retry</button></div>
        : !result?.data.length && <div className="ac-empty" role="status">{result?'No matching accounts. Try another search or reset your filters.':'Loading accounts…'}</div>}
      {result?.total > 0 && <footer><span>{result.from}–{result.to} of {result.total} accounts</span>
        <div><button disabled={result.current_page===1} onClick={() => filter({page:result.current_page-1})}>Previous</button>
        <button disabled={result.current_page===result.last_page} onClick={() => filter({page:result.current_page+1})}>Next</button></div>
      </footer>}
    </div>
    {menu && <div className="ac-menu" style={menu.style}>
      <button onClick={() => open('details',menu.row)}>View details</button>
      {menu.row.status==='active' ? <button onClick={() => open('inactive',menu.row)}>Deactivate</button> :
        <button onClick={() => open('active',menu.row)}>Activate</button>}
      {menu.row.status!=='suspended' && <button className="ac-error" onClick={() => open('suspended',menu.row)}>Suspend account</button>}
    </div>}
    {modal && <AccountDialog key={modal.mode} {...modal} endpoint={endpoint} close={close} done={text => {
      close();setMessage(text);refresh(revision+1);
    }}/>}
  </section>;
}

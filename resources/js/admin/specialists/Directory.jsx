import React, { useEffect, useRef, useState } from 'react';
import axios from 'axios';
import '../accounts/accounts.css';
import './directory.css';

const labels = {
  updates: {pending:'Pending review'},
  specialists: {pending:'Pending review',approved:'Approved',rejected:'Rejected'},
  children: {awaiting_admin:'Awaiting admin',linked:'Linked',declined:'Declined by admin'},
};
const dates = value => value ? new Date(value.replace(' ', 'T')).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'}) : '—';
const failure = e => e.response?.data?.message || 'Unable to reach Memo. Please try again.';
const api = '/api/admin/';
function Status({tab,status}) {
  return <span className={'ac-badge '+status}>{labels[tab][status]}</span>;
}

function Review({tab,row,close,saved,initialDecision}) {
  const dialog = useRef(null);
  const child = tab === 'children';
  const [info,setInfo] = useState(child ? row : null);
  const [error,setError] = useState('');
  const [busy,setBusy] = useState(false);
  const [decision,setDecision] = useState(initialDecision);
  const url = api+'specialists/'+row.id;
  const status = child ? row.status : info?.verification_status;
  const actionable = child ? status === 'awaiting_admin' : status === 'pending';
  useEffect(() => {
    const node = dialog.current;
    node.showModal();
    const controller = new AbortController();
    if (!child) axios.get(url,{signal:controller.signal}).then(({data})=>setInfo(data))
      .catch(e=>{if(!controller.signal.aborted)setError(failure(e));});
    return () => { controller.abort(); node.close(); };
  },[child,url]);

  async function save(event) {
    event.preventDefault();
    if (busy || !actionable || !decision) return;
    const form = new FormData(event.currentTarget);
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const config = {headers:{Accept:'application/json',...(token ? {'X-CSRF-TOKEN':token} : {})}};
    setBusy(true);
    setError('');
    try {
      if (child) await axios.post(api+'specialist-link-requests/'+row.id,{decision,rejection_reason:form.get('rejection_reason')},config);
      else await axios.patch(url+'/verification',{verification_status:decision,...Object.fromEntries(form)},config);
      saved((child ? 'Link request' : 'Specialist application')+' '+decision+'.');
    } catch(e) { setError(failure(e));setBusy(false); }
  }

  const facts = !info ? {} : child ? {
    'Child':row.child, 'Parent or guardian':row.parents.join(', '), 'Requested by':row.requested_by,
    'Specialist':row.specialist, 'Specialization':row.specialization,
    [status==='linked'?'Linked on':'Requested on']:dates(row.date),
    'Specialist reviewed':dates(row.specialist_reviewed_at),
    ...(status==='declined' && {'Declined by':row.reviewed_by ? 'Administrator':'Specialist'}),
  } : {
    'Email':info.user.email, 'Specialization':info.specialization, 'Qualification':info.qualification,
    'Experience':info.experience_years+' years', 'Submitted':dates(info.created_at),
    ...(info.bio && {'Bio':info.bio}), ...(info.verified_at && {'Reviewed':dates(info.verified_at)}),
    ...(info.approved_scope && {'Approved scope':info.approved_scope}),
    ...(info.verification_note && {'Review note':info.verification_note}),
  };

  return <dialog ref={dialog} aria-labelledby="review-title" onCancel={e=>{e.preventDefault();if(!busy)close();}}>
    <div className="ac-line">
      <h2 id="review-title">{child ? row.child+' · '+row.specialist : row.specialist}</h2>
      <button className="ac-icon" aria-label="Close" disabled={busy} onClick={close}>×</button>
    </div>
    {!info && !error && <p>Loading details…</p>}
    {info && <>
      <Status tab={tab} status={status}/>
      <dl className="ac-grid">{Object.entries(facts).map(([key,value])=>
        <div key={key}><dt>{key}</dt><dd>{value || '—'}</dd></div>)}</dl>
      {!child && (info.has_credential ? <a className="sd-file" href={url+'/credential'}>Download certificate (PDF) ↓</a> :
        <p>No certificate on file. Approval requires a certificate.</p>)}
      {actionable && (!decision ? <footer>
        <button className="ac-error" onClick={()=>setDecision(child?'declined':'rejected')}>{child?'Decline link':'Reject'}</button>
        <button className="ac-primary" disabled={!child && !info.has_credential} onClick={()=>setDecision('approved')}>{child?'Approve link':'Approve'}</button>
      </footer> : <form onSubmit={save}>
        {child ? <p>{decision==='approved' ? 'Link this child to the specialist? This grants access to their linked profile.' : 'Decline this request without linking the child?'} Both parties will be notified.</p> :
          decision==='approved' ? <label>Approved scope<input name="approved_scope" required maxLength="255" defaultValue={info.specialization}/></label> :
          <label>Reason for rejection<textarea name="verification_note" maxLength="2000" rows="3" required placeholder="This reason will be visible to the applicant."/></label>}
        {child && decision==='declined' && <label>Reason for rejection
          <textarea name="rejection_reason" required maxLength={500} rows={3} placeholder="Visible to the specialist"/>
        </label>}
        <footer><button type="button" disabled={busy} onClick={()=>{setDecision('');setError('');}}>Back</button>
          <button disabled={busy} className={decision==='approved'?'ac-primary':'ac-danger'}>{busy?'Saving…':decision==='approved'?'Confirm approval':child?'Confirm decline':'Confirm rejection'}</button>
        </footer>
      </form>)}
    </>}
    {error && <p role="alert" className="ac-error">{error}</p>}
  </dialog>;
}

export default function Directory({params,navigate,child=false}) {
  const [local,setLocal] = useState(()=>new URLSearchParams(location.search));
  const filters = new URLSearchParams(params || local);
  const updates = !child && filters.get('tab') === 'updates';
  if (child) filters.set('tab','children');
  else if (filters.get('tab')==='children') {
    filters.delete('tab');
    filters.delete('status');
  }
  if (updates) filters.delete('status');
  if (child && !['linked','declined'].includes(filters.get('status'))) {
    filters.set('status','awaiting_admin');
  }
  const query = filters.toString();
  const current = new URLSearchParams(query);
  const tab = child ? 'children' : updates ? 'updates' : 'specialists';
  const [response,setResponse] = useState(null);
  const result = response?.query === query ? response.data : null;
  const [error,setError] = useState('');
  const [notice,setNotice] = useState('');
  const [row,setRow] = useState(null);
  const [initialDecision,setInitialDecision] = useState('');
  function openReview(item,choice='') {
    setInitialDecision(choice);
    setRow(item);
  }
  const [version,reload] = useState(0);
  function go(values) {
    const next = new URLSearchParams();
    for (const [key,value] of Object.entries(values)) if(value)next.set(key,value);
    setNotice('');
    if(navigate) navigate(next);
    else {
      history.replaceState(null,'',location.pathname+'?'+next);
      setLocal(next);
    }
  }
  useEffect(()=>{
    const controller = new AbortController();
    setRow(null);
    setError('');
    setResponse(null);
    axios.get(api+'specialist-directory',{params:new URLSearchParams(query),signal:controller.signal})
      .then(({data})=>{
        if(data.current_page>data.last_page) go({...Object.fromEntries(current),page:data.last_page});
        else setResponse({query,data});
      }).catch(e=>{if(!controller.signal.aborted)setError(failure(e));});
    return ()=>controller.abort();
  },[query,version]);
  const names = child ? ['Child','Parent','Specialist','Requested / linked','Status','Actions'] :
    ['Specialist',updates?'Requested changes':'Specialization','Submitted','Status','Actions'];

  return <section className="ac-directory sd" aria-labelledby="directory-title">
    <span className="sd-kicker">Management / {child?'Child connections':updates?'Profile updates':'Verification'}</span>
    <h1 id="directory-title">{child?'Children':'Specialists'}</h1>
    <p>{child ? 'Review parent requests accepted by the specialist. Only your approval links the child.' : updates ? 'Compare proposed profile changes with the current details before you decide.' : 'Review specialist applications and credentials.'}</p>
    {notice && <p role="status" className="ac-success">{notice}</p>}
    <div className="ac-card">
      {!child && <nav aria-label="Review directory">
        {['specialists','updates'].map(key=><button key={key} aria-pressed={tab===key} onClick={()=>go({tab:key})}>
          {key==='updates'?'Profile updates':'Specialists'}
          <span title="Awaiting your review" aria-label={(result?.pending[key]??0)+' awaiting your review'}>{result?.pending[key]??'…'}</span>
        </button>)}
      </nav>}
      <form className={updates?"ac-filters sd-update-filters":"ac-filters"} key={query} onSubmit={e=>{
        e.preventDefault();
        const fields=Object.fromEntries(new FormData(e.currentTarget));
        go({tab,...fields,search:fields.search.trim()});
      }}>
        <label><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
          <input type="search" maxLength="150" name="search" aria-label="Search" defaultValue={current.get('search')||''} placeholder={child?'Search child, parent or specialist…':'Search specialist or email…'}/>
        </label>
        {!updates && <select aria-label="Status" name="status" defaultValue={current.get('status')||''}>
          {!child && <option value="">All statuses</option>}
          {Object.entries(labels[tab]).map(([key,label])=><option key={key} value={key}>{label}</option>)}
        </select>}
        <select aria-label="Specialization" key={result?'ready':'loading'} name="specialization" defaultValue={current.get('specialization')||''}>
          <option value="">All specializations</option>
          {result?.specializations.map(name=><option key={name}>{name}</option>)}
        </select>
        <button className="ac-primary">Apply</button>
        <button type="reset" onClick={()=>go({tab})}>Reset</button>
      </form>
      <div className="ac-scroll"><table aria-label={child?'Child connections':updates?'Profile updates':'Specialist applications'}>
        <thead><tr>{names.map(name=><th key={name}>{name}</th>)}</tr></thead>
        <tbody>{result?.data.map(item=>{
          const review=item.status===(child?'awaiting_admin':'pending');
          const name=child?item.child:item.specialist;
          return <tr key={item.status+'-'+item.id}>
            <td><button className="ac-person-button" onClick={()=>openReview(item)}>
              <span className="ac-person"><i>{name[0]?.toUpperCase()}</i><span><b>{name}</b><small>{child?'Child #'+item.child_id:item.email}</small></span></span>
            </button></td>
            {child && <td data-name="Parent">{item.requested_by || item.parents.join(', ') || '—'}</td>}
            <td data-name={child?'Specialist':updates?'Changes':'Specialization'}>{child?item.specialist:updates?item.changes.map(c=>c.label).join(', '):item.specialization}</td>
            <td data-name={item.status==='linked'?'Linked':'Requested'}>{dates(item.date)}</td>
            <td data-name="Status"><Status tab={tab} status={item.status}/></td>
            <td>{child && review ? <div className="sd-decisions">
              <button className="ac-primary" onClick={()=>openReview(item,'approved')}>Approve</button>
              <button className="ac-error" onClick={()=>openReview(item,'declined')}>Decline</button>
            </div> : <button className={review?'sd-review':'sd-view'} onClick={()=>openReview(item)}>{updates?'Review changes':review?'Review':'Details'}</button>}</td>
          </tr>;
        })}</tbody>
      </table></div>
      {error ? <div className="ac-empty" role="alert">{error} <button onClick={()=>reload(version+1)}>Retry</button></div> :
       !result?.data.length && <div className="ac-empty">{!result ? 'Loading…' : child && !result.pending.children && current.get('status')==='awaiting_admin' ? 'No link requests awaiting your approval. Requests appear here after the specialist accepts.' : updates && !result.pending.updates ? 'No profile updates awaiting review.' : 'No matching records.'}</div>}
      {result?.total>0 && <footer><span>{result.from}–{result.to} of {result.total}{!child && ' · Tab counts show pending admin reviews'}</span>
        <div>{[-1,1].map(step=><button key={step} disabled={step<0 ? result.current_page===1 : result.current_page===result.last_page}
          onClick={()=>go({...Object.fromEntries(current),page:result.current_page+step})}>{step<0?'Previous':'Next'}</button>)}</div>
      </footer>}
    </div>
    {row && result && React.createElement(updates ? ProfileReview : Review, {
      initialDecision,tab,row, close:()=>setRow(null), saved:message=>{setNotice(message);setRow(null);reload(version+1);}
    })}
  </section>;
}

function ProfileReview({row,close,saved}) {
  const dialog = useRef(null);
  const [busy,setBusy] = useState(false);
  const [error,setError] = useState('');
  useEffect(()=>{
    const node = dialog.current;
    node.showModal();
    return ()=>node.close();
  },[]);
  async function decide(decision) {
    if (busy) return;
    setBusy(true);
    setError('');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    try {
      await axios.post(api+'specialist-profile-requests/'+row.id,{decision},{
        headers:{Accept:'application/json',...(token?{'X-CSRF-TOKEN':token}:{})}
      });
      saved(decision==='approved' ? row.specialist+'’s profile was updated.' : 'Request rejected. The profile is unchanged.');
    } catch(e) {
      setError(failure(e));
      setBusy(false);
    }
  }
  return <dialog ref={dialog} aria-labelledby="update-title" onCancel={e=>{e.preventDefault();if(!busy)close();}}>
    <div className="ac-line">
      <h2 id="update-title">Review profile changes</h2>
      <button className="ac-icon" disabled={busy} onClick={close} aria-label="Close">×</button>
    </div>
    <div className="ac-summary">
      <span className="ac-person"><i>{row.specialist[0]}</i><span><b>{row.specialist}</b><small>{row.email} · {dates(row.date)}</small></span></span>
    </div>
    {row.changes.map(change=><section className="sd-diff" key={change.label}>
      <h3>{change.label}</h3>
      <dl>
        <div><dt>Current</dt><dd dir="auto">{change.current ?? 'Not set'}</dd></div>
        <div><dt>Proposed</dt><dd dir="auto">{change.proposed ?? 'Remove this value'}</dd></div>
      </dl>
    </section>)}
    {row.note && <div className="sd-note"><b>Specialist’s note</b><p dir="auto">{row.note}</p></div>}
    {error && <p role="alert" className="ac-error">{error}</p>}
    <footer>
      <button className="ac-error" disabled={busy} onClick={()=>decide('rejected')}>Reject request</button>
      <button className="ac-primary" disabled={busy} onClick={()=>decide('approved')}>Approve changes</button>
    </footer>
  </dialog>;
}

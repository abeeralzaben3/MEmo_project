'use strict';
const find = selector => document.querySelector(selector);
const label = key => key.replaceAll('_', ' ').replace(/^./, c => c.toUpperCase());
function add(parent, tag, text = '') {
    const item = document.createElement(tag);
    item.textContent = text;
    parent.append(item);
    return item;
}
function button(parent, title, action) {
    const control = add(parent, 'button', title);
    control.type = 'button';
    control.onclick = action;
    return control;
}
async function request(url, method = 'GET', data, csrfToken = find('meta[name="csrf-token"]').content) {
    const response = await fetch(url, {
        method, mode: 'same-origin', credentials: 'same-origin',
        headers: {Accept:'application/json', 'Content-Type':'application/json',
            'X-CSRF-TOKEN':csrfToken},
        body: JSON.stringify(data)
    });
    if (response.status === 204) return;
    const result = await response.json().catch(() => null);
    if (response.status === 401 && method === 'GET') location.replace(document.body.dataset.login);
    if (!response.ok || !result) {
        const error = new Error(result?.message || 'Request failed. Please reload and try again.');
        error.status = response.status;
        throw error;
    }
    return result;
}
const menu = find('#user-menu');
if (menu) {
    document.addEventListener('click', e => { if(!menu.contains(e.target)) menu.open = false; });
    document.addEventListener('keydown', e => { if(e.key === 'Escape') menu.open = false; });
    window.addEventListener('pageshow', e => { if(e.persisted) location.reload(); });
    find('[aria-current]')?.scrollIntoView({block:'nearest',inline:'nearest'});
}
find('[data-session]')?.addEventListener('submit', async event => {
    event.preventDefault();
    const sessionForm = event.currentTarget;
    const submit = sessionForm.querySelector('button');
    const alert = sessionForm.querySelector('[role=alert]');
    if (submit.disabled) return;
    submit.disabled = true;
    alert.textContent = '';
    try {
        const fields = Object.fromEntries(new FormData(sessionForm));
        await request(sessionForm.action, 'POST', fields, fields._token);
        location.replace(sessionForm.dataset.next);
    } catch(error) {
        alert.textContent = error.status === 419
            ? 'Your session expired. Reload this page and try again.'
            : error.message;
    } finally {
        submit.disabled = false;
    }
});

const notifications = find('[data-notifications]');
notifications?.addEventListener('toggle', async () => {
    if (!notifications.open) return;
    const status = notifications.querySelector('[role="status"]');
    const list = notifications.querySelector('ul');
    const count = notifications.querySelector('.notification-count');
    status.textContent = 'Loading notifications…';
    list.replaceChildren();
    try {
        const data = await request(notifications.dataset.notifications);
        count.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
        count.hidden = !data.unread_count;
        notifications.querySelector('summary').setAttribute('aria-label',
            data.unread_count ? 'Notifications, ' + data.unread_count + ' unread' : 'Notifications');
        status.textContent = data.notifications.length ? '' : 'No notifications yet.';
        for (const item of data.notifications) {
            const row = add(list, 'li');
            add(row, 'strong', item.title);
            if (!item.is_read) add(row, 'span', 'Unread').className = 'notification-unread';
            add(row, 'p', item.message);
        }
    } catch {
        status.textContent = 'Notifications are unavailable. Close and reopen to retry.';
    }
});

function records(page) {
    const options = {
        role:['parent','specialist'], status:['active','inactive','suspended'],
        verification_status:['approved','rejected'], subscriber_type:['child','specialist'],
        subscription_status:['pending','active','expired','cancelled'],
        template_key:['choice','sort','sequence'], difficulty:['easy','medium','hard'],
        is_active:['1','0'], skill_type:['cognitive','academic','social','motor','communication']
    };
    const resources = {
        accounts:['Accounts','full_name email phone role status','search role status','status'],
        specialists:['Specialists','full_name email specialization verification_status','status','verification_status approved_scope verification_note'],
        subscriptions:['Subscriptions','full_name subscriber_type plan_type amount currency start_date end_date subscription_status payment_status','subscriber_type subscription_status'],
        'learning-domains':['Learning domains','id code name name_ar skill_type','search skill_type','code name name_ar skill_type description'],
        categories:['Skill categories','id code name name_ar learning_domain_id','learning_domain_id','learning_domain_id code name name_ar'],
        skills:['Sub-skills','id code name name_ar skill_category_id','skill_category_id','skill_category_id code name name_ar'],
        objectives:['Learning objectives','id code description description_ar sub_skill_id','sub_skill_id','sub_skill_id code description description_ar'],
        activities:['Activities','id code title title_ar template_key is_active','search learning_objective_id template_key is_active','learning_objective_id code title title_ar description template_key content_json is_active']
    };
    const filters = find('#filters'), table = find('table'), paging = find('#paging');
    const dialog = find('dialog'), editor = find('#editor'), status = find('[role=status]');
    let key, url, fields, columns, revision = 0, current = 1;
    function field(form,name,value,filter=false) {
        const choices = name==='status' && key==='specialists' ? ['pending','approved','rejected'] : options[name];
        const wrapper = add(form,'label',label(name));
        const input = add(wrapper,choices?'select':/description|json|note/.test(name)?'textarea':'input');
        input.name = name;
        if (choices) {
            if(filter || name==='skill_type' || name==='verification_status') input.add(new Option(filter?'All':'Select…',''));
            for(const v of choices) input.add(new Option(name==='is_active'?(v==='1'?'Active':'Inactive'):label(v),v));
        }
        if(name.endsWith('_id')) { input.type='number'; input.min=1; }
        if(value != null) input.value = name==='is_active'?String(Number(value)):typeof value==='object'?JSON.stringify(value,null,2):value;
    }
    function edit(item={},level) {
        const levels = level !== undefined;
        const record = level ?? item;
        const id = item.id;
        let endpoint = url+(id?'/'+id:'');
        let names = fields;
        if(levels) {
            endpoint += '/levels'+(level.id?'/'+level.id:'');
            names = level.id?'settings_json':'difficulty settings_json';
        } else if(key==='activities' && !id) names += ' difficulty settings_json';
        if(key==='accounts') endpoint += '/status';
        if(key==='specialists') endpoint += '/verification';
        editor.replaceChildren();
        add(editor,'h2',(record.id?'Update ':'Add ')+(levels?'level':resources[key][0]));
        if(['accounts','specialists'].includes(key)) {
            for(const [k,v] of Object.entries(item)) {
                if(v!=null && typeof v!=='object' && !names.split(' ').includes(k)) add(editor,'div',label(k)+' · '+v);
            }
            if(item.user) add(editor,'strong',item.user.full_name+' · '+item.user.email);
            if(item.has_credential) {
                const link = add(editor,'a','View credential');
                link.href = url+'/'+id+'/credential';
                link.target = '_blank';
            }
        }
        for(const name of names.split(' ')) field(editor,name,record[name]);
        const error = add(editor,'span');
        error.setAttribute('role','alert');
        const save = add(editor,'button','Save');
        button(editor,'Cancel',()=>dialog.close());
        editor.onsubmit = async e => {
            e.preventDefault();
            save.disabled = true;
            try {
                const body = Object.fromEntries(new FormData(editor));
                for(const name of ['content_json','settings_json']) {
                    if(name in body) body[name] = body[name]?JSON.parse(body[name]):null;
                }
                if(key==='activities' && !id) {
                    body.initial_level = {difficulty:body.difficulty,settings_json:body.settings_json};
                    delete body.difficulty;
                    delete body.settings_json;
                }
                await request(endpoint,record.id?'PATCH':'POST',body);
                dialog.close();
                load(current);
            } catch(e) { error.textContent = e.message; }
            finally { save.disabled = false; }
        };
        dialog.showModal();
    }
    async function load(number=1) {
        const token = ++revision;
        current = number;
        status.textContent = 'Loading…';
        table.replaceChildren();
        paging.replaceChildren();
        const params = new URLSearchParams(new FormData(filters));
        params.set('page',number);
        try {
            const result = await request(url+'?'+params);
            if(token!==revision) return;
            const rows = result.data ?? result;
            status.textContent = rows.length ? (result.total ?? rows.length)+' records' : 'No records found.';
            const header = table.insertRow();
            for(const name of columns) add(header,'th',label(name));
            if(fields) add(header,'th','Actions');
            for(const item of rows) {
                const row = table.insertRow();
                for(const name of columns) {
                    const value = item[name] ?? item.user?.[name];
                    add(row,'td',name==='is_active'?(Number(value)?'Active':'Inactive'):value??'—');
                }
                if(!fields) continue;
                const actions = row.insertCell();
                button(actions,['accounts','specialists'].includes(key)?'Review':'Edit',async()=>{
                    try {
                        const detail = await request(url+'/'+item.id);
                        if(token===revision) edit(detail);
                    } catch(e) { status.textContent = e.message; }
                });
                if(key==='learning-domains') button(actions,'Delete',async()=>{
                    if(!confirm('Delete '+item.name+'?')) return;
                    try { await request(url+'/'+item.id,'DELETE'); load(); }
                    catch(e) { status.textContent = e.message; }
                });
                if(key==='activities') {
                    for(const level of item.levels) button(actions,label(level.difficulty),()=>edit(item,level));
                    button(actions,'Add level',()=>edit(item,{}));
                }
            }
            if(number>1) button(paging,'Previous',()=>load(number-1));
            if(number<result.last_page) button(paging,'Next',()=>load(number+1));
        } catch(e) { if(token===revision) status.textContent = e.message; }
    }
    function openResource(name) {
        key = name;
        url = page.dataset[name] || page.dataset.url;
        const [title,cols,filter,editable] = resources[key];
        fields = editable;
        columns = cols.split(' ');
        find('h1').textContent = title;
        filters.replaceChildren();
        for(const fieldName of filter.split(' ')) field(filters,fieldName,null,true);
        add(filters,'button','Apply');
        if(fields?.includes('code')) button(filters,'Add new',()=>edit());
        filters.onsubmit = e => { e.preventDefault(); load(); };
        load();
    }
    if(page.dataset.resource==='learning-domains') {
        for(const name of ['learning-domains','categories','skills','objectives'])
            button(find('#tabs'),resources[name][0],()=>openResource(name));
    }
    openResource(page.dataset.resource);
}
if(find('#records')) records(find('#records'));


import '../css/reports.css';

async function request(url, method = 'GET', data, signal) {
    const response = await fetch(url, {
        method, signal, cache:'no-store', credentials:'same-origin',
        headers:{Accept:'application/json', 'Content-Type':'application/json',
            'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
        body:data && JSON.stringify(data),
    });
    const result = await response.json().catch(() => null);
    if (!response.ok || !result) throw new Error(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Please retry.');
    return result;
}

function node(tag, text) {
    const el = document.createElement(tag);
    el.textContent = text;
    return el;
}

function createReport(form) {
    const get = selector => form.querySelector(selector);
    const fields = form.elements;
    const child = fields.child;
    const plan = fields.learning_plan_id;
    const submit = get('[type=submit]');
    const status = get('[data-preview-status]');
    const preview = get('[data-preview]');
    const error = get('[data-error]');
    const list = get('[data-scores]');
    const manual = get('[data-manual-fields]');
    const dialog = form.closest('dialog');
    let controller, facts;
    const ai = () => fields.mode.value === 'ai';
    const selected = () => [...list.querySelectorAll(':checked')].map(box => facts.results[Number(box.dataset.index)]);

    function update() {
        manual.hidden = ai();
        manual.querySelectorAll('textarea').forEach(field => field.disabled = ai());
        get('[data-ai-hint]').hidden = !ai();
        submit.textContent = ai() ? 'Generate draft & review' : 'Save draft & review';
        submit.disabled = !facts;
        if (!facts) return;
        const rows = selected();
        const average = rows.length ? Math.round(rows.reduce((sum,r) => sum + 100*r.score/r.max_score,0)/rows.length*10)/10 + '%' : 'No scores';
        const metrics = get('[data-metrics]');
        metrics.replaceChildren();
        for (const [label,value] of [
            ['Selected results · '+rows.length, average],
            ['Previous period · '+facts.previous.count, facts.previous.average_percent == null ? 'No scores' : facts.previous.average_percent+'%'],
            ['Completed sessions', facts.sessions.length],
        ]) {
            const tile = node('div', label);
            tile.append(node('strong',value));
            metrics.append(tile);
        }
    }

    async function refresh() {
        controller?.abort();
        const current = controller = new AbortController();
        facts = null;
        update();
        error.textContent = '';
        preview.hidden = true;
        status.textContent = '';
        if (!child.value) return;
        if (!plan.value) { status.textContent = 'Add a goal in My Children first to create a learning plan.'; return; }
        const params = new URLSearchParams();
        for (const key of ['learning_plan_id','period_start','period_end']) {
            if (!fields[key].value) return;
            params.set(key,fields[key].value);
        }
        status.textContent = 'Loading progress…';
        try {
            const result = await request(child.selectedOptions[0].dataset.preview+'?'+params,'GET',undefined,current.signal);
            if (current.signal.aborted) return;
            facts = result;
            const context = get('[data-context]');
            context.replaceChildren();
            for (const g of facts.goals) context.append(node('p','Goal · '+g.title+' · Target '+g.target_score+' '+(g.description ?? '')));
            for (const a of facts.activities) context.append(node('p','Activity · '+a.title+' · '+a.goal));
            for (const s of facts.sessions) context.append(node('p','Session · '+s.date+' · '+(s.feedback || 'No shared feedback')));
            if (!context.childElementCount) context.append(node('p','No supporting records in this period.'));
            list.replaceChildren();
            facts.results.forEach((r,index) => {
                const label = document.createElement('label');
                const box = document.createElement('input');
                box.type='checkbox';
                box.name='result_ids';
                box.value=r.result_id;
                box.dataset.index=index;
                box.checked=index<100;
                label.append(box, node('span',[r.activity,r.completed_at,r.score+'/'+r.max_score,r.source,
                    r.attempts!=null && r.attempts+' attempts',r.duration_seconds!=null && r.duration_seconds+' sec',r.assistance?.replaceAll('_',' ')].filter(Boolean).join(' · ')));
                list.append(label);
            });
            if (!facts.results.length) list.append(node('p','No scored activities for this plan and period.'));
            status.textContent = 'Comparing with '+facts.previous_period.join(' – ')+' · all scores in the same plan';
            preview.hidden=false;
            update();
        } catch (e) { if (!current.signal.aborted) status.textContent=e.message; }
    }

    function chooseChild() {
        for (const option of plan.options) option.hidden = option.disabled = option.dataset.child !== child.value;
        plan.value = [...plan.options].find(option => !option.disabled)?.value || '';
        refresh();
    }

    child.onchange = () => {
        form.querySelectorAll('textarea').forEach(field => field.value='');
        chooseChild();
    };
    for (const field of [plan,fields.period_start,fields.period_end]) field.onchange=refresh;
    list.onchange=update;
    form.querySelectorAll('[name=mode]').forEach(el => el.onchange=update);
    document.querySelectorAll('[data-open-dialog="create-report"]').forEach(button => {
        button.addEventListener('click', () => {
            fields.mode.value=button.dataset.reportMode || 'manual';
            chooseChild();
        });
    });
    form.onsubmit = async event => {
        event.preventDefault();
        if (!facts || submit.disabled) return;
        const data = Object.fromEntries(new FormData(form));
        data.result_ids = selected().map(r => r.result_id);
        if (data.result_ids.length>100) { error.textContent='Choose up to 100 scores.'; return; }
        if (ai() && !data.result_ids.length && !facts.sessions.length) {
            error.textContent='Select a score or a period with completed sessions.'; return;
        }
        const url=child.selectedOptions[0].dataset[data.mode];
        error.textContent='';
        submit.textContent=ai()?'Generating local AI draft…':'Saving…';
        const controls=[...form.querySelectorAll('button, input, textarea, select')].filter(e=>!e.disabled);
        controls.forEach(el=>el.disabled=true);
        dialog.oncancel=e=>e.preventDefault();
        try {
            const saved=await request(url,'POST',data);
            location.assign(form.dataset.list+'?tab=drafts&report='+saved.id);
        } catch(e) {
            controls.forEach(el=>el.disabled=false);
            dialog.oncancel=null;
            error.textContent=e.message;
            update();
        }
    };
}

function review(form) {
    const message=form.querySelector('[data-message]');
    const pdf=form.querySelector('[data-pdf]');
    pdf.onclick=async () => {
        pdf.disabled=true;
        try { await (await import('./report-pdf.js')).download(form); }
        catch { message.textContent='PDF export failed. Please retry.'; }
        finally { pdf.disabled=false; }
    };
    if (form.dataset.sent==='1') return;
    const check=form.elements.reviewed;
    form.addEventListener('input', e=>{ if(check && e.target!==check) check.checked=false; });
    form.onsubmit=async event=>{
        event.preventDefault();
        const send=event.submitter?.value==='send';
        const data=Object.fromEntries(new FormData(form));
        if (send && (!data.recipient_id || !check?.checked || !data.recommendations.trim())) {
            message.textContent='Add recommendations, choose a parent and confirm your review.'; return;
        }
        const buttons=form.querySelectorAll('button');
        buttons.forEach(el=>el.disabled=true);
        message.textContent=send?'Sending…':'Saving…';
        try {
            await request(send?form.dataset.send:form.dataset.save,send?'POST':'PATCH',data);
            if (send) location.assign(location.pathname+'?tab=published&report='+form.dataset.id);
            else message.textContent='Draft saved. Nothing has been sent.';
        } catch(e) { message.textContent=e.message; }
        finally { buttons.forEach(el=>el.disabled=false); }
    };
}

document.querySelectorAll('[data-create-report]').forEach(createReport);
document.querySelectorAll('[data-review-report]').forEach(review);

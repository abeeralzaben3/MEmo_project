import { PDFDocument } from 'pdf-lib';

// Render with the browser's font shaping so mixed Arabic/English content stays legible.
export async function download(form) {
    const pdf = await PDFDocument.create();
    const canvas = document.createElement('canvas');
    canvas.width=1240;
    canvas.height=1754;
    const ctx=canvas.getContext('2d');
    const meta=form.dataset;
    let y=0;
    const sections=[...form.querySelectorAll('[data-section]')].map(el=>[el.dataset.section,el.value.trim()]);
    await document.fonts.ready;

    function line(text, size=26, weight=400, color='#381454') {
        ctx.font=weight+' '+size+'px "Segoe UI", Arial, sans-serif';
        ctx.fillStyle=color;
        ctx.direction=/^[^a-zA-Z]*[\u0600-\u06ff]/.test(text)?'rtl':'ltr';
        ctx.textAlign='start';
        ctx.fillText(text,ctx.direction==='rtl'?1140:100,y,1040);
        y+=Math.ceil(size*1.6);
    }
    function begin(){
        ctx.fillStyle='#fff';ctx.fillRect(0,0,1240,1754);
        y=105;
        line('MEMO    /    '+(meta.sent==='1'?'PUBLISHED':'DRAFT')+'    /    '+meta.source,22,700,'#755486');
        y+=35;
        line('Progress report',46,700);
        line(meta.name,34,600);
        line(meta.period+'     ·     '+meta.author,23,400,'#675578');
        y+=40;
    }
    async function finish(){
        y=1675;
        line('Memo   /   '+meta.id+'                                         '+(pdf.getPageCount()+1),20,500,'#675578');
        const image=await pdf.embedJpg(canvas.toDataURL('image/jpeg',0.94));
        pdf.addPage([595,842]).drawImage(image,{x:0,y:0,width:595,height:842});
    }
    begin();
    for(const [heading,body] of sections){
        if(!body)continue;
        if(y>1500){await finish();begin();}
        line(heading,30,700);
        for(const paragraph of body.split(/\r?\n/)){
            ctx.font='400 26px "Segoe UI", Arial, sans-serif';
            let row='';
            for(const word of paragraph.split(/(\s+)/)){
                if(row && ctx.measureText(row+word).width>1040){
                    if(y>1590){await finish();begin();}
                    line(row.trim()); row='';
                }
                for(const char of word){
                    if(ctx.measureText(row+char).width>1040){
                        if(y>1590){await finish();begin();}
                        line(row); row='';
                    }
                    row+=char;
                }
            }
            if(y>1590){await finish();begin();}
            line(row.trim());
        }
        y+=25;
    }
    await finish();
    const a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([await pdf.save()],{type:'application/pdf'}));
    a.download='Memo-report-'+meta.id+'.pdf';
    a.click();
    setTimeout(()=>URL.revokeObjectURL(a.href),30000);
}

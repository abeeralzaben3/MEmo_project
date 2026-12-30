const fs=require('fs'), path=require('path');
const root=path.join(__dirname,'package');
const put=(p,s)=>{const f=path.join(root,p);fs.mkdirSync(path.dirname(f),{recursive:true});fs.writeFileSync(f,s)};
const esc=s=>String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
const head='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
const A='http://schemas.openxmlformats.org/drawingml/2006/main',P='http://schemas.openxmlformats.org/presentationml/2006/main',R='http://schemas.openxmlformats.org/officeDocument/2006/relationships';
const rel=(id,type,target)=>'<Relationship Id="'+id+'" Type="'+R+'/'+type+'" Target="'+target+'"/>';
const rels=s=>head+'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'+s+'</Relationships>';
const em=n=>Math.round(n*9525);
const slides=[
['Learning, connected.','A shared space for children, families and specialists.','memo-hero.png'],
['Learning needs a shared view','The challenge',[['Scattered plans','Activities, goals and session updates can live in different places.'],['Limited visibility','Families need to understand what their child is working on.'],['Manual follow-up','Specialists need time to review results and prepare reports.']]],
['Meet MEMO','One platform connects learning plans, daily practice and specialist feedback.','memo-family.png'],
['Four roles, one workflow','Each workspace supports a different part of the learning journey.',[['Child','Practice assigned activities and see progress.'],['Parent','Follow the family view and request sessions.'],['Specialist','Assign activities, review results and write reports.'],['Admin','Review specialist accounts and approval requests.']]],
['A dashboard built for children','Daily progress and upcoming sessions are easy to find.','family-space-child.png',['My Tasks and Learning','Sessions and progress history','Achievements and daily progress']],
['Practice through activities','Children open assigned activities and return to their learning plan.','learning/memory.png',['Picture matching and memory','Number and shape activities','Results linked to the child’s task']],
['Plan, review, follow up','The specialist workspace brings children, activities and reports together.','memo-guide.png',['Review family link requests','Send assignments for approval','Review results and prepare reports']],
['Families stay involved','Parents follow their child’s plan and request a specialist or session.','family-space-parent.png',['Choose a specialist','Request an available time','Follow the child’s progress']],
['Approval connects the roles','A child–specialist link becomes active after review.',[['01  Request','Parent requests a link with a specialist.'],['02  Accept','Specialist accepts the family request.'],['03  Review','Admin approves or rejects the link.'],['04  Connect','Approved link appears in the child’s records.']]],
['Meet in a session','A parent requests a time from the specialist’s availability.','how-session.png',['Choose an available time','Accept or decline the request','Join the confirmed session']],
['Reports with human review','AI can help draft a report using available session and activity results.','how-report.png',['Generate a draft from recorded data','Specialist reads and edits the draft','Send the reviewed report']],
['Make progress visible','The child’s progress view brings completion and achievements together.','child-fluent/medal.png',['Track completed activities','Review results over time','Celebrate earned achievements']],
['From request to feedback','Walk through a typical learning cycle.',[['01  Connect','Family and specialist complete link approval.'],['02  Assign','Specialist selects an activity and child. Admin reviews.'],['03  Practice','Child opens and completes the approved activity.'],['04  Review','Specialist reviews results and prepares feedback.']]],
['Where MEMO can grow','Potential next steps for the platform.',[['More activities','Expand the library across learning goals and levels.'],['Richer insights','Explore clearer trends from recorded results.'],['Accessibility','Continue testing navigation and readability with families.']]],
['Thank you.','Questions?','memo-hero.png']
];
let media=new Map();
function image(file){if(!media.has(file)){let id=media.size+1;media.set(file,id);put('ppt/media/image'+id+'.png',fs.readFileSync(path.join('public/images',file)))}return media.get(file)}
const xfrm=(x,y,w,h)=>'<a:xfrm><a:off x="'+em(x)+'" y="'+em(y)+'"/><a:ext cx="'+em(w)+'" cy="'+em(h)+'"/></a:xfrm>';
const fill=c=>'<a:solidFill><a:srgbClr val="'+c+'"/></a:solidFill>';
const treeStart='<p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr><p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>';
let overrides='', presrels='', ids='';
slides.forEach(([title,sub,content,points],idx)=>{
 let n=idx+1,id=2,sh='',used=new Set(),dark=n===1||n===15;
 function shape(x,y,w,h,c){let k=id++;sh+='<p:sp><p:nvSpPr><p:cNvPr id="'+k+'" name="Card"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr><p:spPr>'+xfrm(x,y,w,h)+'<a:prstGeom prst="roundRect"><a:avLst/></a:prstGeom>'+fill(c)+'<a:ln><a:noFill/></a:ln></p:spPr></p:sp>'}
 function txt(t,x,y,w,h,size,c,b=false){let k=id++;sh+='<p:sp><p:nvSpPr><p:cNvPr id="'+k+'" name="Text">'+(t.startsWith(String(n).padStart(2,'0')+'  /')&&n<15?'<a:hlinkClick r:id="rIdNext" action="ppaction://hlinksldjump"/>':'')+'</p:cNvPr><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr><p:spPr>'+xfrm(x,y,w,h)+'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:noFill/><a:ln><a:noFill/></a:ln></p:spPr><p:txBody><a:bodyPr wrap="square" lIns="0" tIns="0" rIns="0" bIns="0"/><a:lstStyle/><a:p><a:r><a:rPr lang="en-US" sz="'+Math.round(size*100)+'" b="'+(b?1:0)+'">'+fill(c)+'<a:latin typeface="Aptos"/></a:rPr><a:t>'+esc(t)+'</a:t></a:r></a:p></p:txBody></p:sp>'}
 function pic(file,x,y,w,h){let m=image(file);used.add(m);let buf=fs.readFileSync(path.join('public/images',file)),iw=buf.readUInt32BE(16),ih=buf.readUInt32BE(20),scale=Math.min(w/iw,h/ih),nw=iw*scale,nh=ih*scale;x+=(w-nw)/2;y+=(h-nh)/2;w=nw;h=nh;let k=id++;sh+='<p:pic><p:nvPicPr><p:cNvPr id="'+k+'" name="MEMO illustration"/><p:cNvPicPr/><p:nvPr/></p:nvPicPr><p:blipFill><a:blip r:embed="rIdI'+m+'"/><a:stretch><a:fillRect/></a:stretch></p:blipFill><p:spPr>'+xfrm(x,y,w,h)+'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr></p:pic>'}
 txt('memo.',45,22,120,35,22,dark?'E3C7FF':'7027B4',true);
 txt('MEMO  /  PLATFORM STORY',170,30,400,22,10,dark?'D8B9F6':'755493',true);
 txt(String(n).padStart(2,'0')+'  /  15',845,505,95,20,10,dark?'D8B9F6':'755493');
 let ink=dark?'FFFFFF':'39135F';
 if(dark){txt(title,46,135,490,125,43,ink,true);txt(sub,48,275,420,90,22,'E5CFFF');pic(content,535,100,370,340)}
 else if(Array.isArray(content)){
  txt(title,48,82,865,62,35,ink,true);txt(sub,50,150,850,52,17,'654F7B');
  let gap=16,w=(864-gap*(content.length-1))/content.length,colors=['E9D9FF','DCEBFF','D5F4E8','FFE8CA'];
  content.forEach(([t,d],i)=>{let x=48+i*(w+gap);shape(x,220,w,230,colors[i]);txt(t,x+15,244,w-30,58,22,ink,true);txt(d,x+15,310,w-30,120,17,'51376B')});
 } else {
  txt(title,48,90,455,95,32,ink,true);txt(sub,50,185,440,82,18,'654F7B');
  (points||[]).forEach((t,i)=>{shape(50,278+i*49,7,29,'8B45D6');txt(t,70,280+i*49,425,43,16,'51376B',true)});
  shape(525,92,388,365,'E9DFFF');pic(content,538,104,360,340);
 }
 let bg=dark?'32134F':'F8F4FF';
 let timing='<p:timing><p:tnLst><p:par><p:cTn id="1" dur="indefinite" restart="never" nodeType="tmRoot"><p:childTnLst><p:par><p:cTn id="2" dur="650" fill="hold"><p:stCondLst><p:cond delay="0"/></p:stCondLst><p:childTnLst><p:animEffect transition="in" filter="fade"><p:cBhvr><p:cTn id="3" dur="650"/><p:tgtEl><p:spTgt spid="5"/></p:tgtEl></p:cBhvr></p:animEffect></p:childTnLst></p:cTn></p:par></p:childTnLst></p:cTn></p:par></p:tnLst></p:timing>';
 put('ppt/slides/slide'+n+'.xml',head+'<p:sld xmlns:p="'+P+'" xmlns:a="'+A+'" xmlns:r="'+R+'"><p:cSld><p:bg><p:bgPr>'+fill(bg)+'<a:effectLst/></p:bgPr></p:bg>'+treeStart+sh+'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr><p:transition spd="med"><p:fade/></p:transition>'+timing+'</p:sld>');
 put('ppt/slides/_rels/slide'+n+'.xml.rels',rels(rel('rId1','slideLayout','../slideLayouts/slideLayout1.xml')+(n<15?rel('rIdNext','slide','slide'+(n+1)+'.xml'):'')+[...used].map(m=>rel('rIdI'+m,'image','../media/image'+m+'.png')).join('')));
 overrides+='<Override PartName="/ppt/slides/slide'+n+'.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slide+xml"/>';
 presrels+=rel('rId'+n,'slide','slides/slide'+n+'.xml');ids+='<p:sldId id="'+(255+n)+'" r:id="rId'+n+'"/>';
});
put('_rels/.rels',rels(rel('rId1','officeDocument','ppt/presentation.xml')));
put('ppt/presentation.xml',head+'<p:presentation xmlns:p="'+P+'" xmlns:a="'+A+'" xmlns:r="'+R+'"><p:sldMasterIdLst><p:sldMasterId id="2147483648" r:id="rIdM"/></p:sldMasterIdLst><p:sldIdLst>'+ids+'</p:sldIdLst><p:sldSz cx="9144000" cy="5143500"/><p:notesSz cx="6858000" cy="9144000"/></p:presentation>');
put('ppt/_rels/presentation.xml.rels',rels(presrels+rel('rIdM','slideMaster','slideMasters/slideMaster1.xml')));
const clr='<p:clrMap accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" bg1="lt1" bg2="lt2" tx1="dk1" tx2="dk2" hlink="hlink" folHlink="folHlink"/>';
put('ppt/slideMasters/slideMaster1.xml',head+'<p:sldMaster xmlns:p="'+P+'" xmlns:a="'+A+'" xmlns:r="'+R+'"><p:cSld>'+treeStart+'</p:spTree></p:cSld>'+clr+'<p:sldLayoutIdLst><p:sldLayoutId id="2147483649" r:id="rId1"/></p:sldLayoutIdLst><p:txStyles><p:titleStyle/><p:bodyStyle/><p:otherStyle/></p:txStyles></p:sldMaster>');
put('ppt/slideMasters/_rels/slideMaster1.xml.rels',rels(rel('rId1','slideLayout','../slideLayouts/slideLayout1.xml')+rel('rId2','theme','../theme/theme1.xml')));
put('ppt/slideLayouts/slideLayout1.xml',head+'<p:sldLayout xmlns:p="'+P+'" xmlns:a="'+A+'" xmlns:r="'+R+'" type="blank" preserve="1"><p:cSld name="Blank">'+treeStart+'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sldLayout>');
put('ppt/slideLayouts/_rels/slideLayout1.xml.rels',rels(rel('rId1','slideMaster','../slideMasters/slideMaster1.xml')));
let colors=['000000','FFFFFF','39135F','F8F4FF','7027B4','8B45D6','D5F4E8','DCEBFF','FFE8CA','E9D9FF','0563C1','954F72'];
let names=['dk1','lt1','dk2','lt2','accent1','accent2','accent3','accent4','accent5','accent6','hlink','folHlink'];
let font='<a:latin typeface="Aptos"/><a:ea typeface=""/><a:cs typeface=""/>';
let sf='<a:solidFill><a:schemeClr val="phClr"/></a:solidFill>';
put('ppt/theme/theme1.xml',head+'<a:theme xmlns:a="'+A+'" name="MEMO"><a:themeElements><a:clrScheme name="MEMO">'+names.map((v,i)=>'<a:'+v+'><a:srgbClr val="'+colors[i]+'"/></a:'+v+'>').join('')+'</a:clrScheme><a:fontScheme name="Aptos"><a:majorFont>'+font+'</a:majorFont><a:minorFont>'+font+'</a:minorFont></a:fontScheme><a:fmtScheme name="MEMO"><a:fillStyleLst>'+sf.repeat(3)+'</a:fillStyleLst><a:lnStyleLst>'+('<a:ln w="9525">'+sf+'<a:prstDash val="solid"/></a:ln>').repeat(3)+'</a:lnStyleLst><a:effectStyleLst>'+('<a:effectStyle><a:effectLst/></a:effectStyle>').repeat(3)+'</a:effectStyleLst><a:bgFillStyleLst>'+sf.repeat(3)+'</a:bgFillStyleLst></a:fmtScheme></a:themeElements></a:theme>');
put('[Content_Types].xml',head+'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/ppt/presentation.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml"/><Override PartName="/ppt/slideMasters/slideMaster1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideMaster+xml"/><Override PartName="/ppt/slideLayouts/slideLayout1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideLayout+xml"/><Override PartName="/ppt/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>'+overrides+'</Types>');


const initial=JSON.parse(document.getElementById('payload').textContent)
const {cms,crm,smtp,stats}=initial
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()})
const {pages,faq,gallery,settings,templates,mods,privacySettings,replies,routing,versions,notice}=cms
let privacy=cms.privacy
let {reqs,people}=crm
const host='../',example={name:'Giulia Rossi',email:'giulia@example.com',tel:'',town:'Arezzo'}
const src=s=>s?.startsWith('data:')?s:s?.startsWith('up-')?'../foto.php?f='+s:'../assets/'+s
let busy=false
const sender=()=>smtp.user.includes('@')?smtp.user:settings.email
async function mailTest(){
 const box=$('#mailtest')
 if(busy)return
 busy=true
 box.innerHTML=note('Spedizione in corso, può volerci mezzo minuto.')
 try{
  const fd=new FormData()
  Object.entries({op:'mailtest',csrf:initial.csrf,data:'{}',rev:0}).forEach(([k,v])=>fd.append(k,v))
  const res=await fetch('./',{method:'POST',body:fd})
  if(!res.ok)throw Error('Il server non ha risposto. Ricarica il pannello e riprova.')
  const out=await res.json()
  if(!out.ok)throw Error(out.error)
  const about=`<small>Server ${esc(out.server)}<br>Da ${esc(out.from)}<br>A ${esc(out.to)}</small>`
  box.innerHTML=out.sent?note('<b>Partita.</b> Il server di posta l’ha accettata. Se non la trovi, guarda nello spam.'+about,'inbox'):note(`<b>Non partita.</b> ${esc(out.why)}`+about+(out.log?`<small style="white-space:pre-wrap">${esc(out.log)}</small>`:''),'warn')
 }catch(e){box.innerHTML=note(esc(e.message),'warn')}
 busy=false
}
async function sync(op,data,rev){
 if(busy)return
 busy=true
 const fd=new FormData()
 Object.entries({op,csrf:initial.csrf,data:JSON.stringify(data),rev}).forEach(([k,v])=>fd.append(k,v))
 try{
 const res=await fetch('./',{method:'POST',body:fd})
 if(!res.ok)throw Error('Controlla la sessione e la dimensione dei dati.')
 const out=await res.json()
 if(!out.ok)throw Error(out.error)
 if(op==='cms'){
  initial.cmsRev++
  for(const [idx,name] of Object.entries(out.uploads))gallery[idx].src=name
 }else if(op==='crm'||op==='reply'){
  initial.crmRev++
  if(out.row)Object.assign(reqs.find(r=>r.id===out.row.id),out.row)
 }else{location.reload();return}
 D.close();render();toast(out.result||'Modifiche salvate')
 }catch(e){alert('Verifica il salvataggio. '+e.message+' Il pannello verrà ricaricato.');location.reload()}
 finally{busy=false}
}
function persist(section='cms'){
 cms.privacy=privacy
 sync(section,section==='cms'?cms:{people,reqs},initial[section+'Rev'])
}
function removeItem(what,n){
 if(!confirm(what==='drop'?'Eliminare il contatto e tutte le sue richieste?':'Eliminare questa richiesta e le risposte?'))return
 if(what==='drop'){
 people.splice(n,1);reqs=reqs.filter(r=>r.p!==n);reqs.forEach(r=>{if(r.p>n)r.p--})
 }else reqs=reqs.filter(r=>r.id!==n)
 persist('crm')
}
// Copia dell'informativa così come la legge il pubblico, per lo storico.
const months=n=>+n===1?'1 mese':+n+' mesi'
const snapshot=()=>privacy.replaceAll('{email_privacy}',privacySettings.mail).replaceAll('{conservazione}',months(privacySettings.months))+(privacySettings.analytics?'\n\nStatistiche aggregate\n\n'+initial.statsText:'')
const newVersion=()=>{const s=snapshot();if(s!==versions.at(-1))versions.push(s)}
// Giorno in cui la pratica chiusa verrà cancellata, vuoto se non è prevista.
function expiry(r){
 if(r.status!==3||r.job||!r.closed)return ''
 const [y,m,d]=r.closed.split('-').map(Number)
 return new Date(y,m-1+Number(privacySettings.months),d).toLocaleDateString('it-IT')
}
function policy(){
 const ps=privacySettings
 return heading('Privacy e cookie','Informativa e gestione dei dati.')+tabs(['Informativa','Statistiche','Conservazione','Avviso cookie'],'tab',tab)+`<div class="settings"><section class="pane stack">${[
 ()=>form('policy',input('Email per i diritti','mail',ps.mail,'email','required')+area('Testo pubblico · {email_privacy} e {conservazione} si compilano da soli','body',privacy,20)+check('Verificata dal titolare','approval',ps.approval),'Pubblica nuova versione'),
 ()=>form('cookies',check('Attiva conteggi aggregati','analytics',ps.analytics)+note('Disattivando le statistiche vengono eliminati i conteggi. Nessun pixel pubblicitario. L’informativa mostra automaticamente la sezione sulle statistiche quando attive.')),
 ()=>form('retention',input('Cancella le pratiche chiuse dopo mesi','months',ps.months,'number','required min=1 max=120')+note('Alla scadenza il sistema elimina le pratiche chiuse senza lavoro e i contatti rimasti senza richieste. Il termine si aggiorna da solo nell’informativa. Quelle segnate come lavoro acquisito restano.','warn')+input('Segnala le pratiche ancora aperte dopo giorni','days',ps.days,'number','required min=1 max=3650')+input('Ciclo log del server · nota interna','log',ps.log)+input('Ciclo backup · nota interna','backup',ps.backup)+note('La segnalazione non cancella dati. Le email nella casella aziendale vanno eliminate a mano con lo stesso termine.')),
 ()=>form('notice',check('Mostra l’avviso all’ingresso nel sito','on',notice.on)+area('Testo','text',notice.text,4)+note('Con le statistiche attive si aggiunge da solo “Contiamo le visite in forma aggregata, senza cookie”. Il sito usa solo strumenti tecnici: se aggiungi Analytics, Pixel o mappe serve un banner con consenso.'))
 ][tab]()}</section><section class="pane stack"><h2>Storico</h2>${versions.map((x,i)=>link('Versione '+(i+1),'version:'+i)).reverse().join('')}<a href="../contatti/privacy-policy/" target="_blank" rel="noopener">Apri informativa ↗</a></section></div>`
}
function config(){
 return heading('Impostazioni','Configurazione e accesso.')+tabs(['Azienda','Posta SMTP','Accesso'],'tab',tab)+`<section class="pane stack" style="max-width:760px">${[
 ()=>form('settings',input('Nome visualizzato','name',settings.name,'text','required')+pair(input('Telefono','tel',settings.tel,'tel','required'),input('Email pubblica','email',settings.email,'email','required'))+input('Indirizzo','addr',settings.addr,'text','required')+input('Amministratore','admin',settings.admin,'text','required')+check('Permetti indicizzazione sul dominio definitivo','live',settings.live)+note('Verifica ragione sociale, recapiti e informativa anche nella sezione Privacy.')),
 ()=>form('smtp',note(routing.test?'Modalità test · '+esc(routing.address):'Produzione · destinatari reali','warn')+check('Abilita invii SMTP','enabled',smtp.enabled)+pair(input('Server SMTP','host',smtp.host),sel('Porta · 587 STARTTLS / 465 TLS','port',['587','465'],String(smtp.port)))+input('Utente SMTP · indirizzo completo della casella che spedisce','user',smtp.user)+input('Password · lascia vuoto per mantenere quella salvata','pass','','password')+note('Se cambi server o utente, reinserisci la password. Le email partono da · '+esc(sender())+'. In prova puoi usare la tua casella, in produzione quella dell’azienda.'),'Salva configurazione')+`<hr><h2>Prova la spedizione</h2><p>Usa i dati salvati e scrive a ${esc(routing.address)||'una casella ancora da indicare'}. Se qualcosa non va, ti dice che cosa.</p><div>${btn('Invia email di prova','mailtest','mail','btn soft')}</div><div id="mailtest" role="status"></div>`,
 ()=>form('password',note('Account · '+esc(initial.login))+input('Password attuale','old','','password','required')+input('Nuova password','password','','password','required minlength="14"')+input('Ripeti password','repeat','','password','required'),'Aggiorna e accedi di nuovo')
 ][tab]()}</section>`
}
function wizard(){return heading('Installazione','Configurazione completata.')+`<div class="pane stack"><h2>Database collegato</h2><p>${esc(initial.engine)} · Prefisso ${esc(initial.prefix)}</p>${badge('Wizard bloccato','green')}${note('Dati riservati in marmorini-private/storage. Per una nuova installazione usa il pacchetto originale in una cartella separata.')}${link('Controlla impostazioni','go:10')}</div>`}
function counts(key){
 const obj={}
 for(const r of stats)if(r.kind===key&&r.daydate>=date(1-period))obj[r.bucket]=(obj[r.bucket]||0)+Number(r.n)
 return Object.entries(obj).sort((a,b)=>b[1]-a[1])
}
function bars(key){
 const arr=counts(key).filter(([a,b])=>key!=='paths'||b>=10)
 const total=arr.reduce((a,x)=>a+x[1],0)
 return arr.map(([k,n])=>{
 const name=key==='pages'?pages[k].name:key==='paths'?k.split('-').map(x=>pages[x].name).join(' → '):k
 return `<div style="padding:10px 0"><div class="bar"><span>${esc(name)}</span><b>${num(n)} · ${Math.round(100*n/total)}%</b></div><div style="background:#edf1f8;height:6px;border-radius:4px"><div style="background:#104ef4;width:${100*n/total}%;height:100%;border-radius:4px"></div></div></div>`}).join('')||empty(key==='paths'?'Visibili dai 10 passaggi in su.':'Nessun dato nel periodo.')
}
function metrics(){
 const r=reqs.filter(r=>r.date>=date(1-period))
 return `<div class="metrics">${[['Pagine viste',counts('pages').reduce((n,x)=>n+x[1],0),3],['Richieste',r.length,1],['Preventivi',r.filter(a=>a.type===0).length,1],['Contatti totali',people.length,2]].map(([label,n,j],i)=>`<button class="pane metric" style="--c:${colors[i]}" data-a="go:${j}"><span>${label}</span><strong style="display:block;color:${colors[i]};font-size:34px">${num(n)}</strong></button>`).join('')}</div>`
}
const trafficCard=()=>panel('Provenienza','Dettagli','analytics:1',bars('sources'))
function charts(){return `<div class="cols">${panel('Pagine visitate','Dettagli','analytics:3',bars('pages'))}${panel('Dispositivi','Dettagli','analytics:2',bars('devices'))}</div>`}
function statistics(){
 const box=(label,key)=>panel(label,'','',bars(key))
 const byDay=Array.from({length:period},(_,i)=>{let day=date(1+i-period);return [day,stats.reduce((n,x)=>n+(x.kind==='pages'&&x.daydate===day?+x.n:0),0)]})
 const mx=Math.max(1,...byDay.map(x=>x[1]))
 return heading('Statistiche','Conteggi aggregati · '+(privacySettings.analytics?'attivi':'disattivati'),periodSelect())+metrics()+tabs(['Panoramica','Provenienza','Tecnologia','Percorsi'],'tab',tab)+[
 ()=>panel('Andamento giornaliero','','',`<div style="height:145px;display:flex;align-items:end;gap:3px">${byDay.map(([d,n])=>`<div title="${fmt(d)} · ${n}" style="height:${Math.max(1,100*n/mx)}%;background:#104ef4;flex:1;border-radius:5px"></div>`).join('')}</div><div class="bar"><small>${fmt(byDay[0][0])}</small><small>Oggi</small></div>`)+charts(),
 ()=>pair(trafficCard(),box('Fasce orarie','time'))+box('Italia ed estero','area')+note('Il canale dipende dal referrer. Zona disponibile solo quando il server fornisce il paese. Nessuna ricerca geografica esterna.'),
 ()=>pair(box('Browser','browsers'),box('Sistemi','systems'))+box('Dispositivi','devices')+box('Larghezza finestra · fasce','width')+note('Dati ricavati dalle intestazioni HTTP già disponibili. Molti browser non comunicano la larghezza. Non rileviamo la risoluzione esatta.'),
 ()=>pair(box('Passaggi diretti','paths'),box('Pagine','pages'))+note('Mostriamo coppie di pagine con almeno 10 passaggi. Nessuna ricostruzione delle sessioni individuali.')
 ][tab]()
}



const $=q=>document.querySelector(q),$$=q=>[...document.querySelectorAll(q)],D=$('dialog'),main=$('main'),esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=n=>n.toLocaleString('it-IT',{useGrouping:'always'}),today=new Date(),date=(offset=0)=>{let d=new Date(today);d.setDate(d.getDate()+offset);return [d.getFullYear(),('0'+(d.getMonth()+1)).slice(-2),('0'+d.getDate()).slice(-2)].join('-')},fmt=(s,full=false)=>new Date(s+'T12:00:00').toLocaleDateString('it-IT',full?{weekday:'long',day:'numeric',month:'long',year:'numeric'}:{day:'numeric',month:'short'}),cap=s=>s[0].toUpperCase()+s.slice(1)
const paths={home:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',mail:'M2 5h20v14H2zM2 5l10 8L22 5',calendar:'M3 5h18v16H3zM7 3v4m10-4v4M3 10h18M8 14h1m3 0h1m3 0h1M8 17h1m3 0h1',people:'M15 21v-2a6 5 0 0 0-12 0v2M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0M16 3a4 4 0 0 1 0 8m1 4q5 1 4 6',pages:'M8 3h9l4 4v11H8zM16 3v5h5M4 7v14h12M11 11h6m-6 3h5',img:'M3 3h18v18H3zM3 17l5-5 4 4 4-6 5 6M10 8a2 2 0 1 1-4 0 2 2 0 1 1 4 0',chart:'M4 20V10m5 10V4m6 16v-7m5 7V7',chat:'M3 4h18v13H9l-6 4zM7 9h10M7 12h6',shield:'M12 2q5 3 9 3 1 13-9 17Q2 18 3 5q5 0 9-3M8 12l3 3 5-6',settings:'M3 6h3m5 0h10M3 12h11m5 0h2M3 18h5m5 0h8M11 6a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0m8 6a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0m-6 6a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0',db:'M3 6a9 3.5 0 0 0 18 0 9 3.5 0 0 0-18 0v12a9 3.5 0 0 0 18 0V6M3 12a9 3.5 0 0 0 18 0',plus:'M4 12h16M12 4v16',check:'M4 12l5 5L20 6',close:'M5 5l14 14M19 5 5 19',menu:'M3 6h18M3 12h18M3 18h18',bell:'M4 17q2-3 2-8a6 6 0 0 1 12 0q0 5 2 8ZM10 20q2 3 4 0',globe:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M2 12h20M12 2q9 10 0 20-9-10 0-20',form:'M5 4h14v18H5zM9 2h6v4H9zM8 10h8m-8 4h8m-8 4h4',eye:'M2 12q10-16 20 0-10 16-20 0M15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0',bolt:'M14 2 4 14h7l-1 8 10-13h-7z',heat:'M4 12q0-3 4-2 2-2 4 0 2-2 4 0 4-1 4 2v7q0 3-4 2-2 2-4 0-2 2-4 0-4 1-4-2ZM8 10v11m4-11v11m4-11v11M7 7c-3-3 1-3 0-5m5 5c-3-3 1-3 0-5m5 5c-3-3 1-3 0-5',sun:'M5 12h14l3 9H2zM9 12l-1 9m7-9 1 9M4 16h16M8 9a4 4 0 1 1 8 0M12 1v1m-9 6h1m16 0h1M5 3l1 1m13-1-1 1',water:'M12 2C10 6 5 10 5 15a7 7 0 0 0 14 0c0-5-5-9-7-13zm-4 13q0 3 3 4',snow:'M12 2v20M3 7l18 10M3 17 21 7M9 4l3 3 3-3M9 20l3-3 3 3M4 11l3-2-1-4M18 19l-1-4 4-2M4 13l3 2-1 4m12-14-1 4 4 2',edit:'M4 16 17 3l4 4L8 20l-5 1ZM14 6l4 4',clock:'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M12 6v6l4 2',money:'M19 5C8-4 1 21 14 21q3 0 5-2M4 10h11m-11 4h10',send:'M2 3l20 9-20 9 3-9zM5 12h9'}
const ic=(k,n=20)=>`<svg width="${n}" height="${n}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${paths[k]}"/></svg>`,btn=(t,a,i='',c='btn')=>`<button type="button" class="${c}" data-a="${a}">${i?ic(i,18):''}${t}</button>`,link=(t,a)=>btn(t,a,'','link'),badge=(s,c='')=>`<span class="tag ${c}">${esc(s)}</span>`,panel=(t,s,a,b)=>`<section class="pane"><div class="bar"><h2 class="titleLink">${t}</h2>${a?link(s,a):''}</div>${b}</section>`,heading=(t,s,b='')=>`<div class="bar top"><div><h1>${t}<em>.</em></h1><p class="muted">${s}</p></div>${b}</div>`,input=(l,k,v='',type='text',extra='')=>`<label>${l}<input name="${k}" type="${type}" value="${esc(v)}" ${extra}></label>`,area=(l,k,v,n=4)=>`<label>${l}<textarea name="${k}" rows="${n}" required>${esc(v)}</textarea></label>`,options=(arr,v)=>arr.map((x,i)=>`<option value="${esc(x)}" ${v===x?'selected':''}>${esc(x)}</option>`).join(''),sel=(l,k,arr,v)=>`<label>${l}<select name="${k}">${options(arr,v)}</select></label>`,check=(l,k,v=false)=>`<label class="flex"><input type="checkbox" name="${k}" ${v?'checked':''}>${l}</label>`,submit=(t='Salva modifiche',i='check')=>`<div><button class="btn">${ic(i,18)}${t}</button></div>`,form=(act,body,t,i)=>`<form class="stack" data-form="${act}" autocomplete="off">${body}${submit(t,i)}</form>`,tabs=(a,act,v)=>`<div class="tabs">${a.map((x,i)=>btn(x,act+':'+i,'',i===v?'on':'')).join('')}</div>`,pair=(a,b)=>`<div class="half">${a+b}</div>`,note=(t,c='')=>`<div class="note ${c}">${t}</div>`,empty=s=>`<p class="muted">${s}</p>`,ico=(i,c='')=>`<span class="mono ${c}">${ic(i,23)}</span>`
const sections=[['Gestione','Bacheca','home','Richieste','mail','Contatti','people','Statistiche','chart'],['Sito web','Pagine e testi','pages','Immagini','img','Moduli','form','Privacy e cookie','shield'],['Comunicazione','Risposte pronte','chat','Email e notifiche','send'],['Sistema','Impostazioni','settings','Installazione','db']]
const titles=sections.flatMap(([g,...a])=>a.filter((_,i)=>!(i%2)))

let page=0,filter=0,period=30,tab=0,tmpl=0,wiz=0,done=false,toastTimer,sub=0


const types=['Preventivo','Assistenza','Informazioni'],services=pages.slice(5,14).map(x=>x.name).concat('Da definire'),statusList=['Nuova','In corso','Risposta','Chiusa']



const colors=['#104ef4','#008d9f','#7655e7','#e47615'],active=()=>reqs.filter(x=>x.status<2),modal=(t,b)=>{D.innerHTML=`<div class="bar"><h2>${esc(t)}</h2>${btn('<span class="hide">Chiudi</span>','close','close','icon')}</div><div class="stack">${b}</div>`;D.querySelector('.icon').setAttribute('aria-label','Chiudi');if(!D.open)D.showModal();D.scrollTop=0},toast=s=>{clearTimeout(toastTimer);$('#toast').textContent=s;toastTimer=setTimeout(()=>$('#toast').textContent='',3200)}
function frame(){
let i=0
$('#side').innerHTML=`<button class="logo" data-a="go:0"><img src="../assets/nero.png" alt="F.lli Marmorini"></button><nav>${sections.map(([g,...a])=>`<div class="cap group">${g}</div>`+a.map((n,j)=>j%2?'':`<button class="nav ${page===i?'on':''}" data-a="go:${i++}">${ic(a[j+1])}${n}${n==='Richieste'&&active().length?`<i>${active().length}</i>`:''}</button>`).join('')).join('')}</nav><div class="end"><a class="nav" href="${host}" target="_blank" rel="noopener noreferrer">${ic('globe')}Apri il sito</a>${link('Esci','logout')}</div>`
$('header').innerHTML=`<button class="mobile icon" aria-label="Menu" data-a="menu">${ic('menu')}</button><span class="mobile"><img src="../assets/nero.png" class="logoMail" alt="F.lli Marmorini"></span><strong>${titles[page]}</strong><span class="grow"></span><button class="demo tag" data-a="demo">${!smtp.enabled?'Posta sospesa':routing.test?'Test':'Produzione'}</button><button class="icon ${active().length?'bell':''}" aria-label="Notifiche" data-a="alerts">${ic('bell',22)}</button><button class="profile flex" data-a="go:10"><span class="avatar">${esc(settings.admin.split(' ').map(x=>x[0]).join('').slice(0,2))}</span><span class="bio"><b>${esc(settings.admin)}</b><small>Amministratore</small></span></button>`
document.title=titles[page]+' · F.lli Marmorini'
}
const sprite=(s)=>ico(['bolt','heat','snow','water','heat','sun','sun','water','settings','mail'][s],['','orange','purple','green','orange','','orange','green',''][s])
function reqRow(r){return `<button class="row" data-a="req:${r.id}">${sprite(r.svc)}<span class="grow"><b>${esc(people[r.p].name)}</b><small>${types[r.type]} · ${services[r.svc]}</small></span><span class="tr">${badge(statusList[r.status],['','orange','green','grey'][r.status])}<small>${esc(r.when)}${r.date<=date(-privacySettings.days)&&r.status!==3?' · Verifica dati':''}</small>${r.failed?.length?badge('Email non consegnata','orange'):''}</span></button>`}





const periodSelect=()=>`<select class="compact" aria-label="Periodo" id="period">${[7,30,90].map(x=>`<option value="${x}" ${period===x?'selected':''}>Ultimi ${x} giorni</option>`).join('')}</select>`

const mailAlert=()=>{const bad=reqs.filter(r=>r.failed?.length);return bad.length?`<section class="pane stack"><h2>${bad.length===1?'Un’email non è stata consegnata':'Email non consegnate per '+bad.length+' richieste'}</h2>${bad.slice(0,5).map(reqRow).join('')}</section>`:''}
const range=()=>`<div class="bar"><h2>Panoramica</h2>${periodSelect()}</div>`
function home(){let n=active().length,m=active().filter(x=>x.type===0).length;return `<section class="hero"><div class="arch"></div><svg class="wave" viewBox="0 0 590 230" preserveAspectRatio="none">${[0,12,26].map((y,i)=>`<path d="M0 235C215 ${230-y} 206 ${175+y} 308 ${140+y}S500 ${60+y} 600 ${37+y}" stroke="white" opacity="${1-i*.22}" fill="none" stroke-width="1.4"/>`).join('')}</svg><img class="tech" src="../assets/tecnico.png" alt=""><div class="flex cap">${ic('calendar',16)}${fmt(date(),true)}</div><h1>Buongiorno, <em>${esc(settings.admin.trim().split(' ')[0])}.</em></h1><p>Hai <b>${n} ${n===1?'richiesta':'richieste'}</b> da gestire, di cui <b>${m} ${m===1?'preventivo':'preventivi'}</b>.</p><div class="flex">${btn('Nuova richiesta','new','plus')}${btn('Statistiche','go:3','chart','btn soft')}</div></section>${mailAlert()}${range()}${metrics()}<div class="cols">${panel('Ultime richieste','Vedi tutte','go:1',reqs.slice(0,4).map(reqRow).join('')||empty('Nessuna richiesta ricevuta.'))}${trafficCard()}</div>${charts()}`}


const findBox=p=>`<input id="find" type="search" class="search" aria-label="${p}" placeholder="${p}">`,results=(s,html)=>`<div id="results" class="${s}">${html}</div><p id="none" hidden>Nessun risultato. Prova con un altro termine.</p>`
function requests(){let data=reqs.filter(r=>!filter||(filter===1?r.status<2:filter===2?r.type===0:filter===3?r.type===2:r.status>=2))
return heading('Richieste',active().length+' da gestire',btn('Nuova richiesta','new','plus'))+`<section class="pane stack">${findBox('Cerca per nome o servizio')}${tabs(['Tutte','Da gestire','Preventivi','Informazioni','Gestite'],'filter',filter)}${results('',data.map(reqRow).join('')||empty('Nessuna richiesta in questa vista.'))}</section>`}
const svcList=()=>sel('Servizio','svc',services),contactFields=(p={})=>input('Nome e cognome','name',p.name,'text','required')+pair(input('Email','email',p.email,'email','required'),input('Telefono','tel',p.tel,'tel'))+input('Comune','town',p.town),personSelect=p=>`<label>Contatto<select name="p">${people.map((x,i)=>`<option value="${i}" ${i===p?'selected':''}>${esc(x.name)}</option>`).join('')}</select></label>`
function newRequest(){modal('Nuova richiesta',form('new',note('Registrazione manuale senza notifiche.')+contactFields()+pair(sel('Tipo','type',types),svcList())+area('Messaggio','body',''),'Aggiungi richiesta','plus'))}
function detail(id){let r=reqs.find(x=>x.id===id),p=people[r.p]
modal(types[r.type]+' · '+services[r.svc],`<div class="bar"><div><h3>${esc(p.name)}</h3><small>${esc(p.town)} · ${esc(p.tel)}</small><small>${esc(p.email)}</small></div>${badge(statusList[r.status])}</div><small>${esc(r.when)} · ${esc(r.delivery||'Inserimento manuale')} ${r.policy?' · Informativa v'+esc(r.policy):''}</small>${link('Elimina richiesta','erase:'+id)}<div class="note text">${esc(r.body)}</div>${r.failed?.length||r.queue?.length?note((r.failed?.length?'Email non consegnata. Controlla la posta SMTP e riprova. ':'Email in attesa di un nuovo tentativo. ')+link('Riprova ora','retry:'+id),'warn'):''}<div class="flex wrap">${r.status===0?link('Prendi in carico','next:'+id):''}${r.status===3?link('Riapri','next:'+id):link('Chiudi · lavoro acquisito','won:'+id)+link('Chiudi senza lavoro','lost:'+id)}</div>${r.status===3?`<small>${r.job?'Lavoro acquisito · nessuna cancellazione automatica':expiry(r)?'Cancellazione automatica dal '+expiry(r):''}</small>`:''}${r.replies.map(t=>note('<b>Risposta</b><div class="text">'+esc(t)+'</div>','inbox')).join('')}`+form('reply:'+id,`<h3 class="split">Rispondi a ${esc(p.name.split(' ')[0])}</h3><label>Risposte pronte<select id="reply" data-id="${id}"><option value="">Scrivi da zero</option>${replies.map(([n],i)=>`<option value="${i}">${esc(n)}</option>`).join('')}</select></label>`+input('Oggetto','subject',`Re: ${types[r.type]} · ${services[r.svc]}`,'text','required')+area('Messaggio','message','',5)+routeNote(p.email)+btn('Anteprima grafica','replyview:'+id,'eye','btn soft')+'<div id="replyview"></div>',smtp.enabled?(routing.test?'Invia alla casella test':'Invia al cliente'):'Salva come nota senza inviare','send'))}





function contacts(){return heading('Contatti','Rubrica e storico delle richieste.',btn('Aggiungi contatto','person:-1','plus'))+`<div class="pane stack">${findBox('Cerca nome, email o comune')}${results('',people.map((p,i)=>`<button class="row" data-a="person:${i}">${ico('people')}<span class="grow"><b>${esc(p.name)}</b><small>${esc(p.email)} · ${esc(p.town)}</small></span>${ic('edit',17)}</button>`).join(''))}</div>`}
function person(id){modal(id<0?'Nuovo contatto':'Scheda contatto',form('person:'+id,contactFields(people[id]))+(id<0?'':`${link('Elimina contatto e storico','drop:'+id)}<h3>Storico</h3>${reqs.filter(r=>r.p===id).map(reqRow).join('')||empty('Nessuna richiesta.')}`))}



const imageTag=(n,c='pic')=>gallery[n]?`<img class="${c} ${n===0?'cover':''}" src="${src(gallery[n].src)}" alt="${esc(gallery[n].alt)}">`:ico('pages')
const imgSelect=(l,k,n)=>`<label>${l}<select name="${k}"><option value="-1">Senza immagine</option>${gallery.map((g,i)=>`<option value="${i}" ${i===n?'selected':''}>${esc(g.alt)}</option>`).join('')}</select></label>`
function content(){pages[14].status=privacySettings.approval?"Verificata":"Da verificare";if(tab===4)return cardList();let list=pages.map((p,i)=>({...p,i})).filter(p=>!tab||(tab===1?p.i<5||p.i===14:p.i>=5&&p.i<14))
return heading('Pagine e testi','15 pagine del sito e domande frequenti.',btn('Nuova FAQ','faq:-1','plus'))+`<div class="bar wrap">${tabs(['Tutte','Principali','Servizi','FAQ','Card'],'tab',tab)}${findBox(tab===3?'Cerca una domanda':'Cerca una pagina')}</div>`+(tab===3?results('pane',faq.map((x,i)=>`<button class="row" data-a="faq:${i}"><span class="grow">${esc(x[0])}</span>${ic('edit')}</button>`).join('')):results('tiles',list.map(p=>`<button class="pane tile" data-a="edit:${p.i}">${imageTag(p.photo)}<div class="body"><b>${esc(p.name)}</b><div class="bar">${badge(p.status,p.status==='Da verificare'?'orange':'green')}${ic('edit',18)}</div></div></button>`).join('')))}
function pageEditor(id){if(id===14)return go(7);let p=pages[id]
modal(p.name,`<small>www.fratellimarmorini.it/${p.slug}</small>`+form('edit:'+id,`<div class="tabs">${btn('Anteprima','preview:'+id,'eye','btn soft')}${link('Libreria immagini','go:5')}</div>`+input('Titolo della pagina','title',p.title,'text','required')+fields(p,id)+([3,4].includes(id)?'':input('Testo del pulsante','cta',p.cta,'text','required'))+imgSelect('Immagine della pagina','photo',p.photo)+imageTag(p.photo,'pic editorpic')+(id>=5?'<h3>Card in homepage e servizi</h3>'+imgSelect('Fotografia della card','card',p.card)+imageTag(p.card,'pic cardpic')+input('Titolo della card','cardTitle',p.cardTitle)+area('Descrizione della card','cardText',p.cardText,2):'')+`<h3>Motori di ricerca</h3>`+input('Titolo SEO','seo',p.seo)+area('Meta description','description',p.description,3),'Salva e pubblica')+(id===0||id===2?cards():''))}
let tempEdit
function preview(id){let o=Object.fromEntries(new FormData(D.querySelector('form')));editorValues(o);tempEdit={...pages[id],...o,photo:+o.photo,card:o.card?+o.card:-1};modal('Anteprima dei contenuti',`<div class="hero"><h1>${esc(o.title)}</h1></div>${o.photo>=0?imageTag(+o.photo):''}<div class="text">${esc(o.txt)}</div><b>${esc(o.cta)}</b>${o.cardTitle?`<h3>Card</h3>${imageTag(+o.card)}<b>${esc(o.cardTitle)}</b><p>${esc(o.cardText)}</p>`:''}${btn('Torna alla modifica','backedit:'+id)}`)}
const usages=i=>pages.flatMap(p=>[p.photo===i?p.name:null,p.card===i?'Card · '+p.name:null]).filter(Boolean)
function media(){return heading('Immagini','Fotografie delle pagine e delle card.',btn('Aggiungi immagine','photo:-1','plus'))+results('tiles',gallery.map((g,i)=>`<button class="pane tile" data-a="photo:${i}">${imageTag(i)}<div class="body"><b>${esc(g.alt)}</b><small>${esc(usages(i).join(' / ')||'Non utilizzata')}</small></div></button>`).join(''))}
function photo(id){modal(id<0?'Aggiungi immagine':'Dettagli immagine',form('photo:'+id,`<div id="picture">${id<0?'':imageTag(id)}</div><label>${id<0?'Scegli una foto':'Sostituisci in tutti gli utilizzi'}<input type="file" id="upload" accept="image/png,image/jpeg,image/webp" ${id<0?'required':''}></label>`+input('Testo alternativo','alt',gallery[id]?.alt,'text','required')+note('JPG, PNG o WebP fino a 5 MB. Massimo 12 megapixel.')+(id<0?'':`<b>Utilizzata in</b>${usages(id).map(x=>esc(x)).join(' · ')||'Nessuna pagina'}`),'Salva foto'))}






















function render(){frame();main.innerHTML=[home,requests,contacts,statistics,content,media,formsPage,policy,quick,emails,config,wizard][page]()+`<div class="footnote"><button type="button" class="link" data-a="refresh">Aggiorna dati</button> · F.lli Marmorini · ${settings.live?'Indicizzazione attiva':'Indicizzazione sospesa'} · ${link('Esci','logout')}</div>`;sample();mailPreview();quickPreview();routingPreview()}
function go(id){D.close();document.body.classList.remove('open');page=id;filter=tab=0;render();window.scrollTo(0,0)}
function action(a){let [key,v]=a.split(':'),id=Number(v)
if(busy)return;if(extraAction(key,id,v))return;switch(key){
case 'go':go(id);break
case 'menu':document.body.classList.add('open');break
case 'demo':go(9);break
case 'drop':case 'erase':removeItem(key,id);break
case 'refresh':location.reload();break
case 'logout':sync('logout',{});break
case 'alerts':modal('Da gestire',active().map(reqRow).join('')||empty('Tutte le richieste sono state gestite.'));break
case 'close':D.close();break
case 'quotes':go(1);filter=2;render();break
case 'filter':filter=id;render();break
case 'tab':tab=id;render();break
case 'tmpl':tmpl=id;render();break
case 'new':newRequest();break
case 'req':detail(id);break
case 'next':{let r=reqs.find(x=>x.id===id);r.status=1;delete r.closed;delete r.job;persist('crm');break}
case 'won':case 'lost':{let r=reqs.find(x=>x.id===id);r.status=3;r.closed=date();r.job=key==='won';persist('crm');break}
case 'mailtest':mailTest();break
case 'retry':sync('retry',{id},initial.crmRev);break
case 'person':person(id);break





case 'edit':pageEditor(id);break
case 'preview':preview(id);break
case 'backedit':{let old=pages[id];pages[id]=tempEdit;pageEditor(id);pages[id]=old;break}
case 'photo':photo(id);break
case 'faq':modal('Domanda frequente',form('faq:'+id,input('Domanda','title',faq[id]?.[0],'text','required')+area('Risposta','body',faq[id]?.[1]||'',7)));break

case 'version':modal('Versione '+(id+1),`<div class="text">${esc(versions[id])}</div>`);break
case 'mailsettings':go(10);tab=1;render();break


}}
document.addEventListener('click',e=>{let b=e.target.closest('[data-a]');if(b)action(b.dataset.a);else if(e.target.id==='veil')document.body.classList.remove('open')})
document.addEventListener('keydown',e=>{if(e.key==='Escape')document.body.classList.remove('open')})
document.addEventListener('input',e=>{let t=e.target;if(t.id==='find'){let n=0;for(let el of $('#results').children){el.hidden=!el.textContent.toLowerCase().includes(t.value.toLowerCase().trim());if(!el.hidden)n++}$('#none').hidden=!!n}
if(t.closest('[data-form^="quick:"]'))quickPreview();if(t.closest('[data-form=mail]'))mailPreview();if(t.closest('form[data-form^="reply:"]')&&$('#replyview'))$('#replyview').innerHTML='';if(t.closest('[data-form=routing]'))routingPreview()
if(t.closest('[data-form=module]'))sample()

})
document.addEventListener('change',e=>{let t=e.target
if(t.id==='period'){period=+t.value;render()}
if(t.id==='reply'){let r=reqs.find(x=>x.id==t.dataset.id);t.form.elements.message.value=t.value===''?'':populate(replies[+t.value][1],people[r.p],services[r.svc],r.body)};if(t.closest('[data-form=reply]')||t.id==='reply'||t.closest('dialog form[data-form^="reply:"]')){if($('#replyview'))$('#replyview').innerHTML=''}

if(['photo','card'].includes(t.name)){let tag=t.closest("label").nextElementSibling;tag.outerHTML=imageTag(+t.value,'pic')}
if(t.id==='upload'){let f=t.files[0];if(!f)return;if(!['image/png','image/jpeg','image/webp'].includes(f.type)||f.size>5242880){t.value='';$('#picture').innerHTML=note('Scegli una foto JPG, WebP o PNG fino a 5 MB.','warn');return}let reader=new FileReader();t.form.querySelector('button').disabled=true;reader.onload=()=>{if(!t.isConnected)return;$('#picture').innerHTML=`<img class="pic" src="${reader.result}" alt="Anteprima">`;t.form.querySelector('button').disabled=false};reader.readAsDataURL(f)}
})
document.addEventListener('submit',e=>{e.preventDefault();if(busy)return;let f=e.target,[k,i]=f.dataset.form.split(':'),id=+i,x=Object.fromEntries(new FormData(f)),msg='Modifiche salvate'
for(let t of f.querySelectorAll('input[required],textarea[required]'))if(t.type!=='checkbox'&&!t.value.trim()){t.focus();t.setCustomValidity('Completa il campo.');t.reportValidity();t.oninput=()=>t.setCustomValidity('');return}
if(k==='smtp'||k==='password')return sync(k,x,initial.smtpRev)
if(k==='reply'&&smtp.enabled&&!routing.test&&!confirm('Inviare la risposta al cliente?'))return
if(k==='reply')return sync('reply',{id,...x,style:replyTemplate(f).style,cmsRev:initial.cmsRev,smtpRev:initial.smtpRev},initial.crmRev)
if(saveExtra(k,x,f))return;switch(k){
case 'new':{let {name,email,tel,town,type,svc,body}=x,p=people.findIndex(v=>v.email.toLowerCase()===email.toLowerCase());if(p<0)p=people.push({name,email,tel,town})-1;reqs.unshift({id:Date.now(),date:date(),p,type:types.indexOf(type),svc:services.indexOf(svc),body,status:0,when:fmt(date()),replies:[]});filter=0;msg='Richiesta aggiunta';break}

case 'person':people[id<0?people.length:id]=x;break


case 'quick':{let j=id<0?replies.length:id;replies[j]=[x.title,x.body,x.style];quickIdx=j;break}case 'faq':faq[id<0?faq.length:id]=[x.title,x.body];break
case 'edit':editorValues(x);Object.assign(pages[id],x,{photo:+x.photo,card:+(x.card??-1)});break
case 'photo':{let file=f.querySelector("#upload").files[0];gallery[id<0?gallery.length:id]={src:file?$('#picture img').src:gallery[id].src,alt:x.alt};break}
case 'module':Object.assign(mods[tab],{...x,recipient:x.recipient.trim()},{enabled:!!x.enabled,phone:!!x.phone,town:!!x.town,service:!!x.service});break
case 'policy':privacy=x.body;privacySettings.mail=x.mail;privacySettings.approval=!!x.approval;newVersion();break
case 'cookies':if(privacySettings.analytics&&!x.analytics&&!confirm('Disattivare le statistiche ed eliminare i conteggi?'))return;privacySettings.analytics=!!x.analytics;newVersion();break
case 'retention':Object.assign(privacySettings,x,{months:+x.months});newVersion();break
case 'notice':notice.on=!!x.on;notice.text=x.text.trim();break

case 'settings':Object.assign(settings,x,{live:!!x.live});break
}
persist(['new','person'].includes(k)?'crm':'cms')})



function cards(){return `<h3>Card dei servizi</h3><div class="tiles">${pages.map((p,i)=>p.cardTitle&&i>=5?`<button class="pane tile" type="button" data-a="edit:${i}">${imageTag(p.card)}<div class="body"><b>${esc(p.cardTitle)}</b><small>${esc(p.cardText)}</small></div></button>`:'').join('')}</div>`}
function cardList(){return heading('Card dei servizi','Testi e immagini in homepage e nella pagina Servizi.')+tabs(['Tutte','Principali','Servizi','FAQ','Card'],'tab',tab)+cards().slice(cards().indexOf('<div'))}


function fields(p,id){
let a=p.txt.split('\n\n')
let labels=[['Sopratitolo','Servizi · Etichetta','Servizi · Titolo','Servizi · Introduzione','Azienda · Etichetta','Azienda · Titolo','Azienda · Testo','Azienda · Assistenza','Contatti · Etichetta','Contatti · Titolo','Contatti · Testo'],['Introduzione','Azienda · Etichetta','Azienda · Titolo','Presentazione','Approfondimento','Metodo · Titolo','Fase 1','Titolo','Descrizione','Fase 2','Titolo','Descrizione','Fase 3','Titolo','Descrizione','Preventivo · Etichetta','Preventivo · Titolo'],['Introduzione','Etichetta','Guida','Titolo FAQ'],['Introduzione','Etichetta','Titolo'],['Introduzione','Etichetta','Telefono · Titolo']][id]||['Introduzione','Titolo sezione','Descrizione',...a.slice(3,-1).map((_,i)=>'Intervento '+(i+1)),'Indicazioni per il cliente']
return `<details class="blockEdit"><summary>Testi e sezioni · ${a.length} campi</summary><div class="stack">${a.map((s,i)=>s.length>70?area(labels[i]||'Testo','text'+i,s,Math.min(5,Math.ceil(s.length/55)+1)):input(labels[i]||'Titolo','text'+i,s,'text','required')).join('')}</div></details>`}
function editorValues(o){let arr=Object.keys(o).filter(k=>k.startsWith('text'));o.txt=arr.map(k=>o[k].replace(/\n{2,}/g,'\n')).join('\n\n');arr.forEach(k=>delete o[k]);return o}






































const styles=['Classico','Tecnico','Essenziale'],graphics=['Firma','Fotografia','Essenziale']
let quickIdx=0,smallPreview=false




const populate=(t,p,svc,body='Vorrei valutare un impianto da 6 kW sul tetto della mia abitazione.')=>String(t).replace(/\{(nome|servizio|email|messaggio)\}/g,(_,k)=>({nome:p.name.split(' ')[0],servizio:svc,email:p.email,messaggio:body}[k]))
function routeNote(email){return note(`<b>${routing.test?'Test · Tutte le email a':'Produzione · A'}</b> ${esc(routing.test?routing.address:email)}<small>${smtp.enabled?'SMTP attivo':'Posta sospesa'}</small>`,routing.test?'warn':'inbox')}
const wave=`<svg viewBox="0 0 360 95" preserveAspectRatio="none" class="swirls" aria-hidden="true">${[0,9,20].map(v=>`<path d="M-5 96C162 116 152 ${87-v} 207 ${69-v}S273 ${33-v} 366 ${36-v}" fill="none" stroke="white" opacity=".8" stroke-width="1.15"/>`).join('')}</svg>`
function brand(light=false){return `<img src="${src(light?'bianco.png':'nero.png')}" alt="F.lli Marmorini" class="logoMail ${light?'inverse':''}">`}
function stylePicker(names,style){return `<fieldset><legend>Stile grafico</legend><div class="styleGrid">${names.map((s,i)=>`<label class="choice"><input type="radio" name="style" value="${s}" ${style===s?'checked':''}><span class="swatch s${i}"><i></i><i></i><i></i></span>${s}</label>`).join('')}</div></fieldset>`}
function letter(m,p,s,body){let fill=t=>esc(populate(t,p,s,body)),variant=graphics.indexOf(m.style),internal=m.name===templates[1].name,reply=m.name===templates[2].name,photo=pages[5+Math.max(services.indexOf(s),0)].photo,visual=variant===1
return `<article class="letter l${variant}"><div class="paperHead" ${visual?`style="background-image:linear-gradient(90deg,#061e54fa,#08277698),url('${src(gallery[photo]?.src||'fotovoltaico.jpg')}')"`:''}>${brand(visual)}${variant===0?`<span class="orb"></span>${wave}`:''}<div class="letterCap">${internal?'NOTIFICA INTERNA':reply?'ASSISTENZA CLIENTI':'RICHIESTA RICEVUTA'}</div><h2>${fill(m.title)}</h2></div><div class="paperBody"><div class="text">${fill(m.body)}</div><div class="receipt">${sprite(Math.max(0,services.indexOf(s)))}<div><small>${internal?'Contatto':'Servizio richiesto'}</small><b>${esc(internal?p.email:s)}</b></div></div>${internal?'':`<div class="letterSign">Un saluto da Arezzo,<br><b>${esc(settings.name)}</b></div>`}</div><footer><div><b>${esc(settings.tel)}</b> &nbsp; · &nbsp; ${esc(settings.email)}</div>${esc(settings.addr)}</footer></article>`}
const formRead=f=>Object.fromEntries(new FormData(f))
const previewTop=title=>`<div class="bar wrap"><h2>${title}</h2><div class="switcher">${['Desktop','Mobile'].map((l,i)=>btn(l,'size:'+i,'',!!i===smallPreview?'chosen':'')).join('')}</div></div>`
const previewShell=(title,id)=>`<section class="stack sticky previewArea">${previewTop(title)}<div id="${id}" class="stack"></div></section>`
function envelope(m,email,p,service,body){return `<div class="envelope"><span>${badge(routing.test?'Test':'Produzione',routing.test?'orange':'green')} &nbsp; A · ${esc(routing.test?routing.address:email)}</span><b>${esc(populate(m.subject,p,service,body))}</b></div><div class="sheet ${smallPreview?'narrow':''}">${letter(m,p,service,body)}</div>`}
function emails(){let m=templates[tmpl];return heading('Email e notifiche','Conferme, avvisi interni e risposte personalizzate.',btn('Posta SMTP','mailsettings','settings','btn soft'))+`<div class="delivery bar wrap"><div class="flex wrap">${badge(routing.test?'Modalità test':'Produzione',routing.test?'orange':'green')}<span>${routing.test?'Solo a '+esc(routing.address):'Al cliente e al gestore del modulo'}</span></div>${link('Gestisci destinatari','addresses')}</div>`+tabs([...templates.map(x=>x.name),'Destinatari'],'emailtab',tmpl)+(tmpl===3?routePage():`<div class="settings"><section class="pane">${form('mail',(tmpl===2?note('Il campo {messaggio} contiene la risposta preparata nella scheda della richiesta.'):check('Invio automatico','auto',m.auto))+(tmpl===1?sel('Modulo di provenienza','origin',mods.map(x=>x.name),mods[sub].name)+input('Destinatario in produzione','recipient',mods[sub].recipient,'email','required'):'')+stylePicker(graphics,m.style)+input('Oggetto','subject',m.subject,'text','required')+input('Titolo','title',m.title,'text','required')+area('Messaggio','body',m.body,5)+`<small>Campi disponibili · {nome}, {servizio}, {messaggio}, {email}</small><div class="warnText" role="alert"></div>`,'Salva modello')}</section>${previewShell('Anteprima email','mailPreview')}</div>`)}
function mailPreview(){let f=$('form[data-form=mail]');if(!f)return;let m={...templates[tmpl],...formRead(f)},p=example;$('#mailPreview').innerHTML=envelope(m,m.recipient||p.email,p,services[5],tmpl===2?populate(replies[0][1],p,services[5]):undefined)}
function routePage(){return `<div class="settings"><div class="pane">${form('routing',`<h2>Modalità di consegna</h2><label class="flex"><input type="radio" name="mode" value="test" ${routing.test?'checked':''}>Test · una sola casella</label><label class="flex"><input type="radio" name="mode" value="prod" ${routing.test?'':'checked'}>Produzione · destinatari effettivi</label>`+input('La tua email di prova','address',routing.address,'email','required')+'<h3>Notifiche interne in produzione</h3>'+mods.map((m,i)=>input(m.name,'admin'+i,m.recipient,'email','required')).join('')+note('La modalità vale anche per le risposte manuali. Attiva gli invii da Impostazioni solo quando sei pronto.'),'Salva destinatari')}</div><div class="pane stack"><h2>Riepilogo consegne</h2><div id="routePreview" class="stack"></div></div></div>`}
function routingPreview(){let f=$('form[data-form=routing]');if(!f)return;let m=formRead(f),test=m.mode==='test'
$('#routePreview').innerHTML=note(test?'Tutti i messaggi sono indirizzati alla casella di prova, compresi quelli normalmente destinati ai clienti.':'In produzione le conferme e le risposte vanno al cliente. Le notifiche interne seguono il modulo.',test?'warn':'inbox')+[['Conferma al cliente','Email inserita nel modulo',0],['Notifica · Contatti',m.admin0,1],['Notifica · Preventivo',m.admin1,1],['Risposta manuale','Email del contatto',2]].map(([l,s,i])=>`<div class="flex">${ico('mail')}<div class="grow"><b>${l}</b><small>${i!==2&&!templates[i].auto?'Automatismo disattivato':esc(test?m.address:s)}</small></div></div>`).join('')}


function quick(){let r=replies[quickIdx]||['',''];return heading('Risposte pronte','Scegli un modello e modifica il testo o la grafica.',btn('Nuova risposta','addquick','plus'))+`<div class="settings"><div class="stack"><section class="pane">${replies.map(([n,t],i)=>`<button class="row ${quickIdx===i?'selectedReply':''}" data-a="choose:${i}">${ico('chat')}<div class="grow"><b>${esc(n)}</b><small>${esc(t)}</small></div>${ic('edit',17)}</button>`).join('')}</section><section class="pane">${form('quick:'+quickIdx,input('Nome del modello','title',r[0],'text','required')+stylePicker(graphics,r[2]||templates[2].style)+area('Testo della risposta','body',r[1],6)+note('I campi {nome} e {servizio} vengono compilati dalla richiesta. La grafica è personalizzabile per ogni modello.'),'Salva risposta')}</section></div>${previewShell('Anteprima risposta','quickPreview')}</div>`}
function quickPreview(){let f=$('form[data-form^="quick:"]');if(!f)return;let m=formRead(f),p=example;$('#quickPreview').innerHTML=envelope({...templates[2],style:m.style},p.email,p,services[5],populate(m.body,p,services[5]))}
function formsPage(){let m=mods[tab];return heading('Moduli','Personalizza i moduli e prova il flusso di una richiesta.',link('Gestisci notifiche','go:9'))+tabs(mods.map(m=>m.name),'tab',tab)+`<div class="settings"><section class="pane">${form('module',check('Modulo attivo','enabled',m.enabled)+stylePicker(styles,m.style)+input('Titolo del modulo','title',m.title,'text','required')+input('Notifiche in produzione','recipient',m.recipient,'email','required')+'<h3>Campi facoltativi</h3><div class="flex wrap">'+check('Telefono','phone',m.phone)+check('Comune','town',m.town)+check('Servizio','service',m.service)+'</div>'+area('Informativa breve','notice',m.notice,4)+input('Conferma dopo l’invio','confirm',m.confirm,'text','required'),'Salva modulo')}</section>${previewShell('Anteprima modulo','sample')}</div>`+note('La simulazione mostra le anteprime senza registrare dati né inviare email. La resa grafica può variare in base al programma di posta.')}
function sample(){let f=$('form[data-form="module"]');if(!f)return;let m=formRead(f),i=styles.indexOf(m.style)
let service=`<label>Tipo di impianto<select disabled><option>Fotovoltaico</option></select></label>`,email=input('Email *','demo',example.email,'email','disabled'),town=input('Comune','demo','Arezzo','text','disabled'),phone=input('Telefono','demo','','tel','disabled placeholder="Facoltativo"')
$('#sample').innerHTML=m.enabled?`<div class="sheet ${smallPreview?'narrow':''}"><article class="letter publicForm l${i}"><div class="paperHead">${brand(i===1)}${i===0?`<span class="orb"></span>${wave}`:''}${i===1?`<img class="formPerson" alt="" src="${src('tecnico.png')}">`:''}<div class="letterCap">${tab?'PREVENTIVO GRATUITO':'CONTATTI'}</div><h2>${esc(m.title)}</h2></div><div class="paperBody stack">${input('Nome e cognome *','example',example.name,'text','disabled')}${email}${m.town&&m.phone?pair(phone,town):m.town?town:m.phone?phone:''}${m.service?service:''}<label>Messaggio *<textarea disabled rows="2">Vorrei informazioni per un impianto fotovoltaico ad Arezzo.</textarea></label><small>${esc(m.notice)}</small>${btn('Simula richiesta','submitSample','send')}</div></article></div><small>La prova usa dati fittizi senza salvataggio.</small>`:note('Modulo disattivato')}
function sampleRequest(){let f=$('form[data-form="module"]');if(!f.reportValidity())return;let m=formRead(f),p=example,r={id:reqs.length,p:0,type:tab?0:2,svc:5,status:0,replies:[],when:'Ora',body:'Vorrei informazioni per un impianto fotovoltaico ad Arezzo.'};modal('Richiesta simulata',note(esc(m.confirm),'inbox')+note('Anteprima senza invio.')+templates.slice(0,2).map((t,i)=>`<h3>${t.name}</h3>`+(t.auto?envelope(t,i?m.recipient:p.email,p,services[5],r.body):note('Invio automatico disattivato.'))).join(''))}
function replyTemplate(f){let n=f.querySelector('#reply').value;return {...templates[2],style:n!==''&&replies[+n][2]||templates[2].style,subject:f.elements.subject.value}}
function extraAction(key,id){
switch(key){
case 'size':smallPreview=!!id;$$('.sheet').forEach(x=>x.classList.toggle('narrow',smallPreview));$$('.switcher button').forEach((b,i)=>b.classList.toggle('chosen',!!i===smallPreview));return true
case 'pending':go(1);filter=1;render();return true
case 'analytics':go(3);tab=id;render();return true
case 'addresses':tmpl=3;render();return true
case 'emailtab':tmpl=id;render();return true

case 'choose':quickIdx=id;render();return true
case 'addquick':quickIdx=-1;render();$('[data-form="quick:-1"] input').focus();return true
case 'submitSample':sampleRequest();return true
case 'replyview':{let f=D.querySelector('form');if(!f.reportValidity())return true;let r=reqs.find(x=>x.id===id),p=people[r.p];$('#replyview').innerHTML=envelope(replyTemplate(f),p.email,p,services[r.svc],f.elements.message.value);$('#replyview').scrollIntoView({block:'nearest'});return true}
default:return false}}
function saveExtra(k,x,f){
if(k==='routing'){if(x.mode==='prod'&&routing.test&&!confirm('Da ora le email vanno ai destinatari reali. Partono da '+sender()+'. È la casella giusta?'))return true;routing.test=x.mode==='test';routing.address=x.address;mods.forEach((m,i)=>m.recipient=x['admin'+i]);persist();return true}
if(k==='mail'){if(tmpl===2&&!x.body.includes('{messaggio}')){$('.warnText').textContent='Inserisci {messaggio} nel testo per includere la risposta.';return true}if(tmpl===1)mods[sub].recipient=x.recipient;Object.assign(templates[tmpl],{subject:x.subject,title:x.title,body:x.body,style:x.style,auto:!!x.auto});persist();return true}
return false}
document.addEventListener('change',e=>{let t=e.target;if(t.name==='origin'){sub=t.selectedIndex;t.form.elements.recipient.value=mods[sub].recipient;mailPreview()}})
render()

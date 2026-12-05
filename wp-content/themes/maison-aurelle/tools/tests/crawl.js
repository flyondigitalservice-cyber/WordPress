const { chromium } = require('playwright');
const BASE = process.env.SITE_URL || 'http://localhost:8080/site';
(async()=>{
  const b=await chromium.launch(); const p=await b.newPage();
  const errors=[]; p.on('console',m=>{if(m.type()==='error')errors.push(p.url()+' '+m.text())}); p.on('pageerror',e=>errors.push(p.url()+' '+e.message));
  const queue=[BASE+'/'], seen=new Set(), status={}, imgs=new Set(), a11y=[];
  while(queue.length && seen.size<120){
    const u=queue.shift(); if(seen.has(u))continue; seen.add(u);
    const r=await p.goto(u,{waitUntil:'load'}).catch(e=>null); status[u]=r?r.status():'ERR';
    if(!r||r.status()>=400) continue;
    const info=await p.evaluate(()=>{
      const out={links:[...document.querySelectorAll('a[href]')].map(a=>a.href),imgs:[...document.images].map(i=>i.currentSrc||i.src).filter(Boolean),issues:[]};
      if(!document.documentElement.lang) out.issues.push('no lang');
      document.querySelectorAll('img:not([alt])').forEach(i=>out.issues.push('img no alt '+i.src));
      const ids={}; document.querySelectorAll('[id]').forEach(e=>{ids[e.id]=(ids[e.id]||0)+1}); for(const k in ids) if(ids[k]>1) out.issues.push('dup id '+k);
      document.querySelectorAll('button,a[href],[role=button]').forEach(e=>{ if(e.closest('[hidden],[aria-hidden=true]'))return; const n=(e.getAttribute('aria-label')||e.textContent||e.getAttribute('title')||'').trim()|| (e.querySelector('img[alt]:not([alt=""])')?'img':''); if(!n && !e.getAttribute('aria-labelledby')) out.issues.push('unnamed '+e.tagName+' '+(e.className||'').toString().slice(0,40)+' '+(e.getAttribute('href')||''))});
      document.querySelectorAll('input:not([type=hidden]):not([type=submit]),select,textarea').forEach(e=>{ if(e.closest('[hidden]'))return; const lab=e.labels&&e.labels.length||e.getAttribute('aria-label')||e.getAttribute('aria-labelledby')||e.closest('label'); if(!lab) out.issues.push('unlabelled '+e.tagName+' '+e.name)});
      const h1=document.querySelectorAll('h1').length; if(h1!==1) out.issues.push('h1 count '+h1);
      return out;});
    info.issues.forEach(i=>a11y.push(u.replace(BASE,'')+' :: '+i));
    info.imgs.forEach(i=>imgs.add(i));
    for(const l of info.links){ const c=l.split('#')[0]; if(c.startsWith(BASE) && !c.includes('add-to-cart') && !c.includes('wp-admin') && !c.includes('logout') && !c.includes('remove_item') && !c.includes('?') && !/\.(webp|jpe?g|png)$/.test(c) && !seen.has(c)) queue.push(c);}
  }
  const bad=Object.entries(status).filter(([u,s])=>s!==200);
  const badImg=[]; for(const i of imgs){ const r=await p.request.get(i).catch(()=>null); if(!r||r.status()!==200) badImg.push(i+' '+(r&&r.status()));}
  console.log('pages',seen.size,'non-200',JSON.stringify(bad,null,1));
  console.log('images',imgs.size,'broken',badImg);
  console.log('console errors',errors.length,errors.slice(0,10));
  const uniq=[...new Set(a11y)]; console.log('a11y issues',uniq.length); const t={};uniq.forEach(x=>{const k=x.split(' :: ')[1].replace(/_\d+/,'_N').replace(/http.*/,'');t[k]=(t[k]||0)+1});console.log(t);console.log(uniq.filter(x=>x.includes('describedby')).slice(0,40).join('\n'));
  await b.close();
})();

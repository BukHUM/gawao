/* Gawao Instant Search (Ctrl+K) */
(()=>{
const C=window.GawaoSearchCfg,D=document,S=window.localStorage;
if(!C)return;
const T=C.i18n||{},K='gawao_is_recent',E={'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'};
let idx,req,M,I,B,L=[],A=0,P;

const on=(e,v,f,o)=>e.addEventListener(v,f,o||!1),
up=()=>M&&M.classList.contains('is-open'),
nm=s=>String(s||'').toLowerCase().replace(/[đĐ]/g,'d').normalize('NFD').replace(/[\u0300-\u036f]/g,'').normalize('NFC'),
es=s=>String(s||'').replace(/[&<>"]/g,c=>E[c]),
hr=u=>u?(u[0]==='/'&&u[1]!=='/'?(C.home||'')+u:u):'#',
ld=()=>idx?Promise.resolve(idx):(req||(req=fetch(C.url,{credentials:'omit'}).then(r=>r.ok?r.json():[]).then(a=>(idx=(Array.isArray(a)?a:[]).map(x=>({...x,_t:nm(x.t),_k:nm(x.k),_c:nm(x.c),_e:nm(x.e)})))).catch(()=>(idx=[])))),
gr=()=>{try{const r=JSON.parse(S.getItem(K)||'[]');return Array.isArray(r)?r.slice(0,5):[];}catch{return[];}},
sr=x=>{if(x&&x.t&&x.u)try{S.setItem(K,JSON.stringify([{t:x.t,u:x.u,c:x.c||''},...gr().filter(i=>i.u!==x.u)].slice(0,5)));}catch{}};

const hi=(s,ks)=>{
const r=String(s||''),n=nm(r),g=[];
if(!r||!ks.length||n.length!==r.length)return es(r);
ks.forEach(k=>{for(let p=0,i;k&&(i=n.indexOf(k,p))>-1;p=i+k.length)g.push([i,i+k.length]);});
if(!g.length)return es(r);
g.sort((a,b)=>a[0]-b[0]||b[1]-a[1]);
let o='',c=0;
g.forEach(([x,y])=>{if(y>c){const a=x>c?x:c;o+=es(r.slice(c,a))+'<mark>'+es(r.slice(a,y))+'</mark>';c=y;}});
return o+es(r.slice(c));
};

const fn=q=>{
const nq=nm(q).trim();
if(!nq||!idx)return[];
const ks=nq.split(/\s+/).filter(Boolean),ht=[];
for(const x of idx){
const p=x._t.indexOf(nq);
let s=x._t===nq?200:(!p?120:(p>0?80:0)),at=1,ok=1;
for(const w of ks){
const ti=x._t.indexOf(w),ki=x._k.indexOf(w),ci=x._c.indexOf(w),ei=x._e.indexOf(w);
if(ti<0&&ki<0&&ci<0&&ei<0){ok=0;break;}
if(ti>-1)s+=(!ti||x._t[ti-1]===' ')?42:28;else at=0;
if(ki>-1||ci>-1)s+=18;
if(ei>-1)s+=8;
}
if(ok)ht.push({x,s:s+(ks.length>1&&at?30:0)});
}
return ht.sort((a,b)=>b.s-a.s||(b.x.d||'').localeCompare(a.x.d||'')).slice(0,C.max||12).map(h=>h.x);
};

const rw=(x,n,ks)=>`<a class="gis-item${n===A?' is-act':''}" href="${es(hr(x.u))}" data-i="${n}">${x.i?`<img class="gis-th" src="${es(hr(x.i))}" alt="" loading="lazy">`:''}<div class="gis-inf"><div class="gis-top"><span class="gis-ttl">${hi(x.t,ks)}</span>${x.c?`<span class="gis-bdg">${es(x.c)}</span>`:''}</div>${x.e?`<div class="gis-exc">${hi(x.e,ks)}</div>`:''}</div></a>`,
sc=(l,b='')=>`<div class="gis-sec"><span>${es(l)}</span>${b}</div>`,
add=(a,ks)=>a.map(x=>rw(x,L.push(x)-1,ks)).join('');

const rd=()=>{
if(!B)return;
const q=I.value.trim();L=[];A=0;
if(!q){
const rc=gr(),pn=C.pinned||[];
let h=(rc.length?sc(T.recent,`<button type="button" class="gis-clr" data-clr="1">${es(T.clear)}</button>`)+add(rc,[]):'')+(pn.length?sc(T.pinned)+add(pn,[]):'');
if(!h&&idx)h=add(idx.slice(0,6),[]);
B.innerHTML=h||`<div class="gis-emp">${es(T.loading)}</div>`;return;
}
if(!idx){B.innerHTML=`<div class="gis-emp">${es(T.loading)}</div>`;return;}
const rs=fn(q),ks=nm(q).split(/\s+/).filter(Boolean);
B.innerHTML=rs.length?sc(`${T.results} (${rs.length})`)+add(rs,ks):`<div class="gis-emp"><strong>${es(T.no_results)}</strong>${es(T.try_again||'')}</div>`;
};

const mv=n=>{
if(L.length){A=(n+L.length)%L.length;B.querySelectorAll('.gis-item').forEach((e,i)=>{e.classList.toggle('is-act',i===A);if(i===A)e.scrollIntoView({block:'nearest'});});}
},
cls=()=>{if(up()){M.classList.remove('is-open');P&&P.focus&&P.focus();}};

const open=v=>{
if(!M){
M=D.createElement('div');M.className='gis-modal';M.setAttribute('role','dialog');
M.innerHTML=`<div class="gis-box"><div class="gis-head"><svg class="gis-ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg><input type="search" class="gis-inp" autocomplete="off" spellcheck="false" placeholder="${es(T.placeholder)}"><button type="button" class="gis-esc" data-cls="1">ESC</button></div><div class="gis-body"></div><div class="gis-foot"><span>${es(T.hint_full)}</span><kbd class="gis-kbd">Ctrl+K</kbd></div></div>`;
D.body.appendChild(M);I=M.querySelector('.gis-inp');B=M.querySelector('.gis-body');
on(I,'input',rd);
on(I,'keydown',e=>{const k=e.key;if(k==='ArrowDown'||k==='ArrowUp'){e.preventDefault();mv(A+(k[5]==='D'?1:-1));}else if(k==='Enter'&&L[A]){e.preventDefault();sr(L[A]);location.href=hr(L[A].u);}});
on(M,'click',e=>{
const g=e.target,a=g.closest('.gis-item');
if(g===M||g.closest('[data-cls]'))cls();
else if(g.closest('[data-clr]')){try{S.removeItem(K);}catch{}rd();}
else if(a&&L[+a.dataset.i])sr(L[+a.dataset.i]);
});
}
P=D.activeElement;M.classList.add('is-open');
if(typeof v==='string'&&v)I.value=v;
rd();ld().then(rd);setTimeout(()=>{I.focus();I.select();},15);
};

on(D,'keydown',e=>{
if(C.ctrlK&&(e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();up()?cls():open();}
else if(e.key==='Escape'&&up()){e.preventDefault();cls();}
else if(C.slash&&!up()&&e.key==='/'&&!e.ctrlKey&&!e.metaKey&&!e.altKey){
const g=D.activeElement;if(!g||(!/^(INPUT|TEXTAREA|SELECT)$/.test(g.tagName)&&!g.isContentEditable)){e.preventDefault();open();}
}
});

const TR='[data-gawao-search],.gawao-search-trigger,a[href$="#gawao-search"]',
HJ='.search-field,input[name="s"],.wp-block-search__input,[data-search-toggle]';
on(D,'mouseover',e=>{e.target.closest&&e.target.closest(TR)&&ld();},{passive:!0});
on(D,'click',e=>{
const g=e.target;if(!g.closest)return;
if(g.closest(TR)){e.preventDefault();open();return;}
const h=C.hijack&&g.closest(HJ);
if(h&&(!M||!M.contains(h))){e.preventDefault();h.blur&&h.blur();open(h.value||'');}
},!0);

window.GawaoInstantSearch={open,close:cls};
})();
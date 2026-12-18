/* Gawao Interactive Blocks v1.0.0 — Zero-Cookie Vanilla JS (<9KB) */
!function(){
"use strict";
var L=(window.GawaoIBFront&&window.GawaoIBFront.i18n)||{},P=".gib-",
t=function(k,f){return L[k]||f;},
$=function(e,s){return e.querySelector(P+s);},
$$=function(e,s){return[].slice.call(e.querySelectorAll(P+s));},
on=function(e,v,f){if(e)e.addEventListener(v,f);},
esc=function(s){var d=document.createElement("div");d.textContent=s==null?"":s;return d.innerHTML;};
function faq(el){
if(el._g)return;el._g=1;
on(el,"click",function(e){
var b=e.target.closest(P+"faq-q");if(!b||!el.contains(b))return;
var it=b.closest(P+"faq-item"),p=it&&$(it,"faq-a");if(!p)return;
var o=!it.classList.contains("is-open");
it.classList.toggle("is-open",o);b.setAttribute("aria-expanded",o);p.hidden=!o;
});
var inp=$(el,"faq-input"),emp=$(el,"faq-empty");
on(inp,"input",function(){
var v=inp.value.trim().toLowerCase(),n=0;
$$(el,"faq-item").forEach(function(it){var m=!v||it.textContent.toLowerCase().indexOf(v)>-1;it.hidden=!m;if(m)n++;});
if(emp)emp.hidden=n>0;
});
}
function cl(el){
if(el._g)return;el._g=1;
var k=el.dataset.key||"gib_cl",cbs=$$(el,"cl-cb"),tot=cbs.length,
cnt=$(el,"cl-count"),bar=$(el,"prog-bar"),prg=$(el,"prog");
function up(sv){
var dn=[];cbs.forEach(function(c,i){if(c.checked)dn.push(i);var r=c.closest(P+"cl-row");if(r)r.classList.toggle("is-done",c.checked);});
var p=tot?Math.round(dn.length/tot*100):0;
if(cnt)cnt.textContent=dn.length+" / "+tot+" ("+p+"%)";
if(bar)bar.style.width=p+"%";if(prg)prg.setAttribute("aria-valuenow",p);
if(sv)try{localStorage.setItem(k,JSON.stringify(dn));}catch(e){}
}
try{JSON.parse(localStorage.getItem(k)||"[]").forEach(function(i){if(cbs[i])cbs[i].checked=true;});}catch(e){}
up(0);
on(el,"change",function(e){if(e.target.classList.contains("gib-cl-cb"))up(1);});
on($(el,"cl-reset"),"click",function(){cbs.forEach(function(c){c.checked=false;});try{localStorage.removeItem(k);}catch(e){}up(0);});
}
function qz(el){
if(el._g)return;el._g=1;
var dn=$(el,"qz-data"),c;if(!dn)return;
try{c=JSON.parse(dn.textContent);}catch(e){return;}
var qs=c.questions||[],os=c.outcomes||[];if(!qs.length||!os.length)return;
var stg=$(el,"qz-stage"),stp=$(el,"qz-step"),bar=$(el,"prog-bar"),qEl=$(el,"qz-q"),
ops=$(el,"qz-opts"),prv=$(el,"qz-prev"),nxt=$(el,"qz-next"),res=$(el,"qz-res"),i=0,pk=[];
function draw(){
var q=qs[i];if(stp)stp.textContent=t("step","Step")+" "+(i+1)+" "+t("of","of")+" "+qs.length;
if(bar)bar.style.width=Math.round((i+1)/qs.length*100)+"%";if(qEl)qEl.textContent=q.q;
ops.innerHTML=q.options.map(function(o,j){var s=pk[i]===j;return'<button type="button" class="gib-qz-opt'+(s?" is-sel":"")+'" data-opt="'+j+'" role="radio" aria-checked="'+s+'"><span class="gib-qz-dot"></span><span>'+esc(o.label)+"</span></button>";}).join("");
if(prv)prv.hidden=!i;
if(nxt){nxt.disabled=pk[i]==null;nxt.textContent=i<qs.length-1?t("next_question","Next"):t("see_result","Result");}
}
function fin(){
var sc={},mx={};os.forEach(function(o){sc[o.id]=mx[o.id]=0;});
qs.forEach(function(q,qi){
var b={};q.options.forEach(function(op){var w=op.weights||{};os.forEach(function(o){var v=+(w[o.id]||0);if((b[o.id]||0)<v)b[o.id]=v;});});
os.forEach(function(o){mx[o.id]+=(b[o.id]||0);var ch=q.options[pk[qi]];if(ch&&ch.weights)sc[o.id]+=+(ch.weights[o.id]||0);});
});
var w=os[0];os.forEach(function(o){if(sc[o.id]>sc[w.id])w=o;});
var mp=mx[w.id]>0?Math.min(100,Math.round(sc[w.id]/mx[w.id]*100)):95;
res.innerHTML='<div class="gib-qz-card"><div class="gib-qz-badges"><span class="gib-qz-b1">'+esc(t("recommended_for_you","Recommended"))+"</span>"+(w.badge?'<span class="gib-qz-b2">'+esc(w.badge)+"</span>":"")+'<span class="gib-qz-b2">'+esc(t("match_label","Match"))+": "+mp+'%</span></div><h4 class="gib-qz-rt">'+esc(w.title)+"</h4>"+(w.desc?'<p class="gib-qz-rd">'+esc(w.desc)+"</p>":"")+'<div class="gib-qz-act">'+(w.cta_url?'<a class="gib-btn-pri" href="'+esc(w.cta_url)+'">'+esc(w.cta_label||t("recommended_for_you","View"))+"</a>":"")+'<button type="button" class="gib-btn-ghost gib-qz-rst">'+esc(t("start_over","Reset"))+"</button></div>"+(c.disclaimer?'<p class="gib-qz-ymyl">'+esc(c.disclaimer)+"</p>":"")+"</div>";
stg.hidden=true;res.hidden=false;
}
on(ops,"click",function(e){var b=e.target.closest(P+"qz-opt");if(b){pk[i]=+b.dataset.opt;draw();}});
on(prv,"click",function(){if(i>0){i--;draw();}});
on(nxt,"click",function(){if(pk[i]!=null){if(i<qs.length-1){i++;draw();}else fin();}});
on(res,"click",function(e){if(e.target.closest(P+"qz-rst")){i=0;pk=[];res.hidden=true;stg.hidden=false;draw();}});
}
function boot(r){var d=r||document;$$(d,"faq").forEach(faq);$$(d,"cl").forEach(cl);$$(d,"qz").forEach(qz);}
window.GawaoIBInit=boot;
if(document.readyState==="loading")on(document,"DOMContentLoaded",function(){boot();});else boot();
}();

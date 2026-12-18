/* Gawao Interactive Blocks v1.0.0 — Zero-Cookie Vanilla JS */
!function(){
"use strict";
var L=(window.GawaoIBFront&&window.GawaoIBFront.i18n)||{},
t=function(k,f){return L[k]||f;},
$=function(e,s){return e.querySelector(s);},
$$=function(e,s){return[].slice.call(e.querySelectorAll(s));},
on=function(e,v,f){if(e)e.addEventListener(v,f);},
esc=function(s){var d=document.createElement("div");d.textContent=s==null?"":s;return d.innerHTML;};

function faq(el){
if(el._g)return;el._g=1;
on(el,"click",function(e){
var b=e.target.closest(".gib-faq-q");if(!b||!el.contains(b))return;
var it=b.closest(".gib-faq-item"),p=it&&$(it,".gib-faq-a");if(!p)return;
var o=!it.classList.contains("is-open");
it.classList.toggle("is-open",o);b.setAttribute("aria-expanded",o);p.hidden=!o;
});
var inp=$(el,".gib-faq-input"),emp=$(el,".gib-faq-empty");
on(inp,"input",function(){
var v=inp.value.trim().toLowerCase(),n=0;
$$(el,".gib-faq-item").forEach(function(it){var m=!v||it.textContent.toLowerCase().indexOf(v)>-1;it.hidden=!m;if(m)n++;});
if(emp)emp.hidden=n>0;
});
}

function cl(el){
if(el._g)return;el._g=1;
var k=el.dataset.key||"gib_cl",cbs=$$(el,".gib-cl-cb"),tot=cbs.length,
cnt=$(el,".gib-cl-count"),bar=$(el,".gib-prog-bar"),prg=$(el,".gib-prog");
function up(sv){
var dn=[];
cbs.forEach(function(c,i){if(c.checked)dn.push(i);var r=c.closest(".gib-cl-row");if(r)r.classList.toggle("is-done",c.checked);});
var p=tot?Math.round(dn.length/tot*100):0;
if(cnt)cnt.textContent=dn.length+" / "+tot+" ("+p+"%)";
if(bar)bar.style.width=p+"%";if(prg)prg.setAttribute("aria-valuenow",p);
if(sv)try{localStorage.setItem(k,JSON.stringify(dn));}catch(e){}
}
try{JSON.parse(localStorage.getItem(k)||"[]").forEach(function(i){if(cbs[i])cbs[i].checked=true;});}catch(e){}
up(0);
on(el,"change",function(e){if(e.target.classList.contains("gib-cl-cb"))up(1);});
on($(el,".gib-cl-reset"),"click",function(){cbs.forEach(function(c){c.checked=false;});try{localStorage.removeItem(k);}catch(e){}up(0);});
}

function qz(el){
if(el._g)return;el._g=1;
var dn=$(el,".gib-qz-data"),cfg;if(!dn)return;
try{cfg=JSON.parse(dn.textContent);}catch(e){return;}
var qs=cfg.questions||[],outs=cfg.outcomes||[];if(!qs.length||!outs.length)return;
var stg=$(el,".gib-qz-stage"),stp=$(el,".gib-qz-step"),bar=$(el,".gib-prog-bar"),
qEl=$(el,".gib-qz-q"),ops=$(el,".gib-qz-opts"),prv=$(el,".gib-qz-prev"),
nxt=$(el,".gib-qz-next"),res=$(el,".gib-qz-res"),i=0,pk=[];
function draw(){
var c=qs[i],p=Math.round((i+1)/qs.length*100);
if(stp)stp.textContent=t("step","Step")+" "+(i+1)+" "+t("of","of")+" "+qs.length;
if(bar)bar.style.width=p+"%";if(qEl)qEl.textContent=c.q;
ops.innerHTML=c.options.map(function(o,j){var s=pk[i]===j;return'<button type="button" class="gib-qz-opt'+(s?" is-sel":"")+'" data-opt="'+j+'" role="radio" aria-checked="'+s+'"><span class="gib-qz-dot"></span><span>'+esc(o.label)+"</span></button>";}).join("");
if(prv)prv.hidden=!i;
if(nxt){nxt.disabled=pk[i]==null;nxt.textContent=i===qs.length-1?t("see_result","See Recommendation"):t("next_question","Next Question");}
}
function fin(){
var sc={},mx={};outs.forEach(function(o){sc[o.id]=mx[o.id]=0;});
qs.forEach(function(q,qi){
var b={};q.options.forEach(function(op){var w=op.weights||{};outs.forEach(function(o){var v=+(w[o.id]||0);if(!b[o.id]||v>b[o.id])b[o.id]=v;});});
outs.forEach(function(o){mx[o.id]+=(b[o.id]||0);});
var ch=q.options[pk[qi]];if(ch&&ch.weights)outs.forEach(function(o){sc[o.id]+=+(ch.weights[o.id]||0);});
});
var w=outs[0];outs.forEach(function(o){if(sc[o.id]>sc[w.id])w=o;});
var mp=mx[w.id]>0?Math.min(100,Math.round(sc[w.id]/mx[w.id]*100)):95,
cta=w.cta_url?'<a class="gib-btn-pri" href="'+esc(w.cta_url)+'">'+esc(w.cta_label||t("recommended_for_you","Recommended"))+"</a>":"";
res.innerHTML='<div class="gib-qz-card"><div class="gib-qz-badges"><span class="gib-qz-b1">'+esc(t("recommended_for_you","Recommended for You"))+"</span>"+(w.badge?'<span class="gib-qz-b2">'+esc(w.badge)+"</span>":"")+'<span class="gib-qz-b2">'+esc(t("match_label","Match"))+": "+mp+'%</span></div><h4 class="gib-qz-rt">'+esc(w.title)+"</h4>"+(w.desc?'<p class="gib-qz-rd">'+esc(w.desc)+"</p>":"")+'<div class="gib-qz-act">'+cta+'<button type="button" class="gib-btn-ghost gib-qz-rst">'+esc(t("start_over","Start Over"))+"</button></div>"+(cfg.disclaimer?'<p class="gib-qz-ymyl">'+esc(cfg.disclaimer)+"</p>":"")+"</div>";
stg.hidden=true;res.hidden=false;
}
on(ops,"click",function(e){var b=e.target.closest(".gib-qz-opt");if(b){pk[i]=+b.dataset.opt;draw();}});
on(prv,"click",function(){if(i>0){i--;draw();}});
on(nxt,"click",function(){if(pk[i]!=null){if(i<qs.length-1){i++;draw();}else fin();}});
on(res,"click",function(e){if(e.target.closest(".gib-qz-rst")){i=0;pk=[];res.hidden=true;stg.hidden=false;draw();}});
}

function boot(r){var c=r||document;$$(c,".gib-faq").forEach(faq);$$(c,".gib-cl").forEach(cl);$$(c,".gib-qz").forEach(qz);}
window.GawaoIBInit=boot;
if(document.readyState==="loading")on(document,"DOMContentLoaded",function(){boot();});else boot();
}();

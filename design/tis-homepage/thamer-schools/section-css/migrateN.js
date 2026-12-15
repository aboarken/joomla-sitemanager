// Split page 175's page CSS into per-section CSS (row_custom_css) by testing every rule against the live page.
const {chromium}=require('playwright');const fs=require('fs');const PID=process.argv[2]||'175';
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1536,height:900}});
await p.goto('https://www.tis.edu.sa/index.php?option=com_sppagebuilder&view=page&id='+PID+'&r='+Date.now(),{waitUntil:'load',timeout:90000});await p.waitForTimeout(2500);
const out=await p.evaluate(()=>{
 const sheet=[...document.styleSheets].find(s=>{try{return [...s.cssRules].some(r=>r.cssText&&r.cssText.includes('ts-collage'))}catch(e){return false}});
 const root=document.querySelector('.sp-page-builder:not(.mod-sppagebuilder)');
 const secs=[...root.querySelectorAll('section.sppb-section')].filter(s=>!s.parentElement.closest('section.sppb-section'));
 const secOf=e=>{for(const s of secs) if(s===e||s.contains(e)) return s; return null};
 const split=sel=>{const a=[];let d=0,c='';for(const ch of sel){if(ch==='('||ch==='[')d++;if(ch===')'||ch===']')d--;if(ch===','&&d===0){a.push(c.trim());c=''}else c+=ch}if(c.trim())a.push(c.trim());return a};
 const strip=s=>s.replace(/::?(before|after|placeholder|selection|marker|-webkit-[a-z-]+)\b/g,'').replace(/:(hover|focus-visible|focus-within|focus|active|visited)\b/g,'');
 const stripState=s=>strip(s).replace(/\.(active|animated|in|show|open|collapsed|sppb-wow|fadeInUp)\b/g,'');
 const q=s=>{try{return [...document.querySelectorAll(s||'*:not(*)')]}catch(e){return null}};
 const res={sections:secs.map(s=>s.id),per:{},left:[],keyframes:[],supports:[],dropped:0,bad:[]};
 const add=(sid,media,txt)=>{(res.per[sid]=res.per[sid]||[]).push([media,txt])};
 const walk=(rules,media)=>{for(const r of rules){
   if(r.type===7){res.keyframes.push(r.cssText);continue}
   if(r.type===12){res.supports.push(r.cssText);continue}
   if(r.type===4){walk(r.cssRules,(media?media+' and ':'')+r.conditionText);continue}
   if(r.type!==1){res.left.push((media?'@media '+media+'{':'')+r.cssText+(media?'}':''));continue}
   const body=r.style.cssText;
   for(const sel of split(r.selectorText)){
     let els=q(strip(sel));if(els===null){res.bad.push(sel);continue}
     if(!els.length) els=q(stripState(sel))||[];
     if(!els.length){res.dropped++;continue}
     const bySec=new Map();let outside=[];
     for(const e of els){const s=secOf(e);if(s){if(!bySec.has(s))bySec.set(s,[]);bySec.get(s).push(e)}else outside.push(e)}
     if(outside.length){
       // wrapper/ancestor rules: custom properties are copied into every section, anything else stays page-level
       const props=[...r.style].filter(n=>n.startsWith('--'));
       if(props.length&&outside.every(e=>e.contains(secs[0])||secs.some(s=>e.contains(s)))){const v=props.map(n=>n+':'+r.style.getPropertyValue(n).trim()).join(';');for(const s of secs) add(s.id,media,'#addonId{'+v+'}')}
       const rest=[...r.style].filter(n=>!n.startsWith('--'));
       if(rest.length) res.left.push((media?'@media '+media+'{':'')+sel+'{'+rest.map(n=>n+':'+r.style.getPropertyValue(n)+(r.style.getPropertyPriority(n)?' !important':'')).join(';')+'}'+(media?'}':''));
     }
     let rest=sel.replace(/^\.sp-page-builder(?=[\s>])\s*>?\s*/,'');if(rest===sel){res.left.push(sel+'{'+body+'}');continue}
     for(const [s,want] of bySec){
       const id='#'+CSS.escape(s.id);const W=new Set(want);
       const tryv=v=>{const m=q(stripState(v)) ;if(!m) return null;const inS=m.filter(e=>secOf(e)===s);return inS};
       const vs=[];const desc=tryv(id+' '+rest),self=/^[.:\[]/.test(rest)?tryv(id+rest):[];
       const cov=arr=>arr&&arr.filter(e=>W.has(e)).length;
       const dW=cov(desc)||0,sW=cov(self)||0;
       if(dW) vs.push('#addonId '+rest); if(sW) vs.push('#addonId'+rest);
       if(dW+sW<want.length) vs.push('#addonId :is('+rest+')');
       add(s.id,media,vs.join(',')+'{'+body+'}');
     }
   }
 }};
 walk(sheet.cssRules,'');
 return res});
fs.writeFileSync('/tmp/claude-0/s/203032586177/scratchpad/mig/m'+PID+'.json',JSON.stringify(out));
console.log('sections',out.sections.length,'perSec',Object.fromEntries(Object.entries(out.per).map(([k,v])=>[k,v.length])),'left',out.left.length,'kf',out.keyframes.length,'sup',out.supports.length,'dropped',out.dropped,'bad',out.bad.length);
await b.close()})();

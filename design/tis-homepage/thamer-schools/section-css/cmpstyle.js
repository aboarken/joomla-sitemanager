// compare computed styles in one section between the old page CSS and the new section CSS. args: pid width sectionSelector
const {chromium}=require('playwright');const fs=require('fs');(async()=>{const [pid,w,sel]=process.argv.slice(2);
const oldcss=fs.readFileSync(`/tmp/claude-0/s/203032586177/scratchpad/mig/old${pid}.css`,'utf8');const rows=JSON.parse(fs.readFileSync(`/tmp/claude-0/s/203032586177/scratchpad/mig/rows${pid}.json`,'utf8'));
const b=await chromium.launch();const snap=async(mode)=>{const p=await b.newPage({viewport:{width:+w,height:900}});
await p.goto(`https://www.tis.edu.sa/index.php?option=com_sppagebuilder&view=page&id=${pid}&r=`+Date.now(),{waitUntil:'load',timeout:90000});await p.waitForTimeout(1500);
if(mode==='old'){await p.evaluate(([oldcss,ids])=>{for(const s of document.styleSheets){let rules;try{rules=s.cssRules}catch(e){continue}
  const kill=(list,parent)=>{for(let i=list.length-1;i>=0;i--){const r=list[i];if(r.cssRules&&r.type!==1){kill(r.cssRules,r);if(!r.cssRules.length)(parent||s).deleteRule(i);continue}
   if(r.selectorText&&ids.some(id=>r.selectorText.startsWith(id))&&!/^#section-id-[^ ]+(\.sppb-row-overlay)?$/.test(r.selectorText)){(parent||s).deleteRule(i)}}};
  if(s.href&&s.href.includes('/css/page-')) kill(rules,null)}
  for(const st of document.querySelectorAll('style'))if(st.textContent.includes('@keyframes tis-rise'))st.textContent='';
  const n=document.createElement('style');n.textContent=oldcss;document.head.appendChild(n)},[oldcss,Object.keys(rows)]);await p.waitForTimeout(500)}
const res=await p.evaluate((sel)=>{const props=['display','position','margin-top','margin-bottom','margin-left','margin-right','padding-top','padding-bottom','padding-left','padding-right','width','height','top','left','font-size','grid-template-columns','gap','min-height','transform','opacity','background-color','color','border-top-width','text-align','line-height'];
 const out=[];document.querySelectorAll(sel+' *').forEach((e,i)=>{const c=getComputedStyle(e);out.push(props.map(p=>c.getPropertyValue(p)).join('|'))});return out},sel);await p.close();return res};
const a=await snap('old'),n=await snap('new');let diffs=0;const props=['display','position','margin-top','margin-bottom','margin-left','margin-right','padding-top','padding-bottom','padding-left','padding-right','width','height','top','left','font-size','grid-template-columns','gap','min-height','transform','opacity','background-color','color','border-top-width','text-align','line-height'];
const p2=await b.newPage({viewport:{width:+w,height:900}});await p2.goto(`https://www.tis.edu.sa/index.php?option=com_sppagebuilder&view=page&id=${pid}`,{waitUntil:'load'});const names=await p2.evaluate(sel=>[...document.querySelectorAll(sel+' *')].map(e=>e.tagName.toLowerCase()+'.'+[...e.classList].slice(0,3).join('.')),sel);
for(let i=0;i<Math.min(a.length,n.length);i++){if(a[i]!==n[i]){const A=a[i].split('|'),N=n[i].split('|');const d=props.map((p,k)=>A[k]!==N[k]?p+':'+A[k]+'→'+N[k]:null).filter(Boolean);if(d.length&&diffs<25){console.log(names[i],d.join('  '))}diffs++}}
console.log('total differing elements',diffs,'of',a.length);await b.close()})();

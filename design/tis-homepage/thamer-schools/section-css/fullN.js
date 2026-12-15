// full-page screenshot with motion frozen, for before/after comparison. args: tag
const {chromium}=require('playwright');(async()=>{const tag=process.argv[2],PID=process.argv[3]||'175';const b=await chromium.launch();
for(const [w,h] of [[1536,900],[820,1100],[390,800]]){const p=await b.newPage({viewport:{width:w,height:h}});const errs=[];p.on('pageerror',e=>errs.push(e.message.slice(0,100)));
await p.addInitScript(()=>{document.addEventListener('DOMContentLoaded',()=>{const s=document.createElement('style');s.textContent='*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important}.sppb-wow{visibility:visible!important;opacity:1!important}.eb-inst,.eb-backdrop,#sp-cookie-consent,#sp-header{display:none!important}';document.head.appendChild(s)})});
await p.goto('https://www.tis.edu.sa/index.php?option=com_sppagebuilder&view=page&id='+PID+'&r='+Date.now(),{waitUntil:'load',timeout:90000});await p.waitForTimeout(2500);
const H=await p.evaluate(()=>document.body.scrollHeight);for(let y=0;y<H;y+=600){await p.evaluate(v=>scrollTo(0,v),y);await p.waitForTimeout(80)}await p.evaluate(()=>scrollTo(0,0));await p.waitForTimeout(1500);
const ph=await p.evaluate(()=>{const m=document.querySelector('#sp-main-body').getBoundingClientRect();return [Math.round(m.top+scrollY),Math.round(m.height)]});
await p.screenshot({path:`/tmp/claude-0/s/203032586177/scratchpad/mig/p${PID}_${tag}_${w}.png`,fullPage:true,clip:{x:0,y:ph[0],width:w,height:ph[1]}});console.log(tag,w,ph,JSON.stringify(errs));await p.close()}await b.close()})();

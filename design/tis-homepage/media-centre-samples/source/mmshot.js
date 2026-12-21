const {chromium}=require('playwright');(async()=>{const b=await chromium.launch();const ids=process.argv.slice(2);
for(const id of ids){for(const w of [1536,390]){const p=await b.newPage({viewport:{width:w,height:900}});const errs=[];p.on('pageerror',e=>errs.push(e.message.slice(0,120)));
await p.goto('https://www.tis.edu.sa/?option=com_sppagebuilder&view=page&id='+id+'&preview=1&r='+Date.now(),{waitUntil:'networkidle',timeout:90000}).catch(()=>{});
await p.evaluate(async()=>{for(let y=0;y<document.body.scrollHeight;y+=600){scrollTo(0,y);await new Promise(r=>setTimeout(r,120))}scrollTo(0,0)});await p.waitForTimeout(2500);
await p.addStyleTag({content:'#sp-cookie-consent,.sp-cookie-consent{display:none!important}.sppb-wow{visibility:visible!important;animation:none!important;opacity:1!important}'});
const r=await p.evaluate(()=>({h1:document.querySelectorAll('h1').length,ov:document.documentElement.scrollWidth-innerWidth,H:document.body.scrollHeight,
 arts:document.querySelectorAll('.sppb-addon-article').length,ifr:[...document.querySelectorAll('iframe.mc-ev-if')].map(f=>f.offsetHeight),
 tabs:document.querySelectorAll('.sppb-tab-pane').length,feeds:[...document.querySelectorAll('.mc-feed')].map(f=>f.offsetHeight)}));
console.log(id,w,JSON.stringify(r),JSON.stringify(errs));
await p.screenshot({path:`mmshots/p${id}_${w}.png`,fullPage:true});await p.close()}}await b.close()})();

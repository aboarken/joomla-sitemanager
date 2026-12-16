// load the live homepage, apply a sample's CSS in this browser only, rename the items for the preview, open About and capture it
const {chromium}=require('playwright');const fs=require('fs');(async()=>{const b=await chromium.launch();
const NAMES={'/about/thamer-schools':'Thamer Schools','/about/policies':'School Policies','/about/services':'Student Services','/about/facilities':'Campus & Facilities'};
for(const s of ['now','a','b','c']){const css=s==='now'?'':fs.readFileSync(`/tmp/claude-0/s/203032586177/scratchpad/menu/menu_${s}.css`,'utf8');
 const p=await b.newPage({viewport:{width:1536,height:900},deviceScaleFactor:2});
 await p.addInitScript(([css,s,NAMES])=>{document.addEventListener('DOMContentLoaded',()=>{const st=document.createElement('style');st.textContent=css+'.eb-inst,.eb-backdrop,#sp-cookie-consent{display:none!important}';document.head.appendChild(st);
   if(s!=='now')for(const a of document.querySelectorAll('.sp-megamenu-parent .sp-dropdown a'))if(NAMES[a.getAttribute('href')])a.textContent=NAMES[a.getAttribute('href')]})},[css,s,NAMES]);
 await p.goto('https://www.tis.edu.sa/?r='+Date.now(),{waitUntil:'load',timeout:90000});await p.waitForTimeout(2500);
 const li=p.locator('.sp-megamenu-parent > li').filter({has:p.locator(':scope > a',{hasText:'About'})}).first();await li.hover();await p.waitForTimeout(1000);
 const box=await li.locator('.sp-dropdown').boundingBox();
 await p.screenshot({path:`/tmp/claude-0/s/203032586177/scratchpad/menu/menu_${s}.png`,clip:{x:Math.max(0,box.x-260),y:0,width:Math.min(1536,box.width+520),height:Math.min(900,box.y+box.height+40)}});
 console.log(s,JSON.stringify(box));await p.close()}await b.close()})();

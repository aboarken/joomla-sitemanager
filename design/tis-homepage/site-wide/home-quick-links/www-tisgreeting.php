<?php
/* T.I.S. website homepage: greeting, dates and the video's Pause / Play button.
   Layout for a Custom module, shown on the homepage by the SP Page Builder Module add-on. */
defined('_JEXEC') or die;
?>
<p class="tis-greet"><b>Welcome to T.I.S.</b><span></span><span></span></p>
<script>(function(){function go(){var d=document,g=d.querySelector('.tis-greet');if(!g||g.dataset.ok)return;g.dataset.ok=1;
var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var f=function(o,l){try{return new Intl.DateTimeFormat(l||'en-GB',Object.assign({timeZone:'Asia/Riyadh'},o)).format(new Date())}catch(e){return''}};
var t=function(){var h=+f({hour:'numeric',hour12:false})||new Date().getHours();g.children[0].textContent=h<12?'Good morning':h<17?'Good afternoon':'Good evening';
g.children[1].textContent=f({weekday:'long',day:'numeric',month:'long',year:'numeric'});g.children[2].textContent=f({day:'numeric',month:'long',year:'numeric'},'en-u-ca-islamic-umalqura')};t();setInterval(t,60000);
var row=d.querySelector('.tis-r-journey:not(.tis-r-journey-top) .sppb-row'),hd=d.querySelector('.tis-r-journey-top .sppb-column-addons');if(row&&hd&&!d.querySelector('.tis-nav')){var nav=d.createElement('div');nav.className='tis-nav';nav.innerHTML='<button type="button" aria-label="Previous stage"></button><button type="button" aria-label="Next stage"></button>';hd.appendChild(nav);var st=function(k){var c=row.firstElementChild;row.scrollBy({left:k*(c?c.getBoundingClientRect().width+24:320),behavior:reduce?'auto':'smooth'})};nav.firstChild.addEventListener('click',function(){st(-1)});nav.lastChild.addEventListener('click',function(){st(1)});var chk=function(){nav.hidden=row.scrollWidth<=row.clientWidth+4};chk();addEventListener('resize',chk)}
var v=d.querySelector('.tis-r-hero video'),w=d.querySelector('.tis-r-hero .addon-root-button-group');if(!v||!w)return;
var b=d.createElement('button');b.type='button';b.className='tis-vbtn';b.innerHTML='<i aria-hidden="true"></i><span></span>';w.appendChild(b);
var s=function(){b.classList.toggle('tis-off',v.paused);b.lastChild.textContent=v.paused?'Play video':'Pause video'};
v.addEventListener('play',s);v.addEventListener('pause',s);b.addEventListener('click',function(){if(v.paused){var p=v.play();p&&p.catch&&p.catch(function(){})}else v.pause()});
if(reduce)v.pause();s()}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go()})();</script>

(function(){
	var d=document,h=d.getElementById('hdr'),p=d.getElementById('progress'),t=d.getElementById('toTop');
	function onScroll(){
		var y=window.scrollY,max=d.documentElement.scrollHeight-innerHeight;
		if(h)h.classList.toggle('scrolled',y>20);
		if(p)p.style.width=(max>0?y/max*100:0)+'%';
		if(t)t.classList.toggle('show',y>600);
	}
	var tick=false;addEventListener('scroll',function(){if(!tick){tick=true;requestAnimationFrame(function(){onScroll();tick=false})}},{passive:true});requestAnimationFrame(onScroll);
	if(t)t.onclick=function(){scrollTo({top:0,behavior:'smooth'})};
	var b=d.getElementById('menuBtn');
	if(b)b.onclick=function(){var o=d.body.classList.toggle('menu-open');b.setAttribute('aria-expanded',o)};
	d.querySelectorAll('.nav a').forEach(function(a){a.addEventListener('click',function(){d.body.classList.remove('menu-open')})});
	var els=d.querySelectorAll('.rv');setTimeout(function(){els.forEach(function(e){e.classList.add('in')})},2500);
	if('IntersectionObserver' in window){
		var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:.12});
		els.forEach(function(e){io.observe(e)});
	}else els.forEach(function(e){e.classList.add('in')});
	// counters
	d.querySelectorAll('[data-count]').forEach(function(el){
		var end=+el.dataset.count,suf=el.dataset.suffix||'',done=false;
		new IntersectionObserver(function(es,o){if(es[0].isIntersecting&&!done){done=true;var s=null;(function step(ts){s=s||ts;var k=Math.min((ts-s)/1400,1);el.textContent=Math.floor(end*k)+suf;if(k<1)requestAnimationFrame(step)})(performance.now())}}).observe(el);
	});
	// quote slider
	var sl=d.querySelectorAll('.qslide'),nav=d.getElementById('qnav'),i=0,tm;
	if(sl.length&&nav){
		sl.forEach(function(_,n){var x=d.createElement('button');x.setAttribute('aria-label','Quote '+(n+1));x.onclick=function(){go(n,true)};nav.appendChild(x)});
		function go(n,manual){i=n;sl.forEach(function(s,k){s.classList.toggle('on',k===i);nav.children[k].classList.toggle('on',k===i)});if(manual){clearInterval(tm);tm=setInterval(function(){go((i+1)%sl.length)},7000)}}
		go(0,true);
	}
	// copy link
	var c=d.getElementById('copyLink');
	if(c)c.onclick=function(){navigator.clipboard.writeText(location.href);c.textContent='Copied ✓'};
})();
/* video facades (load YouTube only on click, privacy-enhanced) + "show more" */
document.addEventListener('click',function(e){
	var b=e.target.closest('.vbtn');
	if(b){var f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+b.dataset.id+'?autoplay=1&rel=0';f.allow='autoplay; encrypted-media; picture-in-picture';f.allowFullscreen=true;f.title='YouTube video';b.replaceWith(f);return}
	var m=e.target.closest('.vmore');
	if(m){m.closest('.vgroup').querySelectorAll('.more').forEach(function(x){x.hidden=false});m.parentNode.remove()}
});
/* gallery lightbox */
(function(){
	var lb=document.getElementById('lb');if(!lb)return;
	var items=[].slice.call(document.querySelectorAll('.gi')),i=0,im=lb.querySelector('img'),cp=lb.querySelector('figcaption'),last;
	function show(n){i=(n+items.length)%items.length;im.src=items[i].href;im.alt=items[i].dataset.cap;cp.textContent=items[i].dataset.cap}
	function open(n){last=document.activeElement;show(n);lb.hidden=false;lb.querySelector('.lbx').focus()}
	function close(){lb.hidden=true;if(last)last.focus()}
	items.forEach(function(a,n){a.addEventListener('click',function(e){e.preventDefault();open(n)})});
	lb.querySelector('.lbx').onclick=close;lb.querySelector('.lbp').onclick=function(){show(i-1)};lb.querySelector('.lbn').onclick=function(){show(i+1)};
	lb.addEventListener('click',function(e){if(e.target===lb)close()});
	document.addEventListener('keydown',function(e){if(lb.hidden)return;if(e.key==='Escape')close();if(e.key==='ArrowLeft')show(i-1);if(e.key==='ArrowRight')show(i+1)});
})();

/* about tabs */
(function(){var t=document.getElementById('tabs');if(!t)return;var b=t.querySelectorAll('.tab'),p=t.querySelectorAll('.panel');b.forEach(function(x){x.addEventListener('click',function(){b.forEach(function(y){y.classList.toggle('on',y===x)});p.forEach(function(q){q.classList.toggle('on',q.dataset.p===x.dataset.t)})})})})();

/* forms: prevent double submit */
document.addEventListener('submit',function(e){var f=e.target;if(f.matches&&f.matches('form[action*="admin-post"]')){var b=f.querySelector('button[type=submit]');if(b){b.disabled=true;b.dataset.l=b.textContent;b.textContent='Sending…'}}});
addEventListener('pageshow',function(e){if(e.persisted)document.querySelectorAll('form button[disabled]').forEach(function(b){b.disabled=false;if(b.dataset.l)b.textContent=b.dataset.l})});
/* hide thumbnails that fail to load (keeps the branded gradient poster) */
document.querySelectorAll('.vbtn img').forEach(function(i){function h(){i.style.display='none'}i.addEventListener('error',h);if(i.complete&&i.naturalWidth===0)h()});

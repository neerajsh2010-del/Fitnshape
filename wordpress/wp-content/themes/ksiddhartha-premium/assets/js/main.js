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
	var els=d.querySelectorAll('.rv');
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

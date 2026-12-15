<?php get_header();
$books = [
 ['Goa – Shaping India’s New Brand','book-goa.webp'],['Managing Himalayan Disasters','book-himalaya.webp'],
 ['Plan by Nature, Design with Technology','book-plan.webp'],['अंतरिक्ष – एक दुनिया का विज्ञान, अर्थ, राजनीति एवं भविष्य','book-antriksh.webp'],
 ['Nation, State, Territory and Geopolitics','book-nation.webp'],['Geopolitics: Decoding Intents, Lies, Narratives and Futures','book-geopolitics.webp'],
];
$quotes = [
 ['Curiosity is the greatest knowledge, peace is the greatest happiness and luxury.','On Power'],
 ['It is not the strongest of species that survives, nor the most intelligent, but the one most responsive to change.','On Success'],
 ['The greatest sign of an intellectual mind is to be able to engage a thought without agreeing to it.','On Knowledge'],
 ['A politician thinks of the next election. A statesman of the next generation.','On Government'],
 ['Everything we hear is an opinion, not a fact; everything we see is a perspective, not the truth.','On Intellect'],
];
$services = [
 ['🧭','Geostrategy & Policy Advisory','Strategic counsel for international and state governments on geopolitics, territory and national branding.'],
 ['🧠','Knowledge & Perception Management','Shaping narratives and thought leadership for institutions, leaders and organisations.'],
 ['🎓','Civil Services Mentoring','20+ years of guiding aspirants for IAS, IFS, IPS and IRS in Geography, IR and strategy.'],
 ['🌍','Earth Science Research','Palaeogeographic reconstruction, hazard perception and the Vasundhara mini-planet project.'],
 ['🎤','International Speaking','Seminars across Frankfurt, London and Bucharest on neocolonialism, branding India and thought leadership.'],
 ['📺','Media Commentary','Regular analyst across leading national news channels, newspapers and parliamentary TV.'],
];
?>
<section class="hero">
<div class="wrap">
	<div>
		<span class="eyebrow">Strategic Thinker · Geostrategist · Author</span>
		<h1>Decoding the world’s <em>intents, narratives</em> and futures.</h1>
		<p class="lead">Advisor to international and state governments, earth scientist and mentor of 1600+ civil servants — author of 50 books and 116 research articles.</p>
		<div class="actions"><a class="btn" href="#books">Explore the Books</a><a class="btn ghost" href="<?php echo esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/blog/')); ?>">Read the Journal →</a></div>
	</div>
	<div class="hero-photo"><img src="<?php echo ksp_img('hero-310.webp'); ?>" alt="Portrait of K Siddhartha, strategic thinker and author" width="310" height="466" fetchpriority="high" decoding="async"><div class="badge"><b>50</b>Books authored</div></div>
</div>
</section>

<section class="stats rv"><div class="wrap"><ul>
	<li><b data-count="50" data-suffix="+">50+</b><span>Books</span></li>
	<li><b data-count="116">116</b><span>Research articles</span></li>
	<li><b data-count="1600" data-suffix="+">1600+</b><span>Civil servants mentored</span></li>
	<li><b data-count="20" data-suffix="+">20+</b><span>Years of mentoring</span></li>
</ul></div></section>

<section class="s" id="about"><div class="wrap about">
	<div class="rv"><img src="<?php echo ksp_img('portrait-640.webp'); ?>" srcset="<?php echo ksp_img('portrait-640.webp'); ?> 640w, <?php echo ksp_img('portrait-1000.webp'); ?> 1000w" sizes="(max-width:960px) 100vw, 480px" alt="K Siddhartha with some of his 50 books" width="640" height="640" loading="lazy" decoding="async"></div>
	<div class="rv">
		<span class="eyebrow">Person &amp; Personality</span>
		<h2>Academician, author, mentor and strategic mind.</h2>
		<p>A distinguished earth scientist and educationist, K Siddhartha has written on cosmology, geology, meteorology, oceanography, environmental science, human geography, international relations and history. He is pursuing research in the palaeogeographic reconstruction of the whole world.</p>
		<ul class="roles"><li>Academician &amp; Author</li><li>Corporate Trainer</li><li>Earth Scientist</li><li>International Speaker</li><li>Media Personality</li><li>Strategic Thinker</li></ul>
		<a class="btn dark" href="#contact">Invite as Advisor</a>
	</div>
</div></section>

<section class="s" style="background:#fff"><div class="wrap">
	<div class="s-head c rv"><span class="eyebrow">What He Does</span><h2>Expertise across science, strategy and society</h2></div>
	<div class="grid g3">
	<?php foreach ($services as $s): ?>
		<div class="card service rv"><div class="ico"><?php echo $s[0]; ?></div><h3><?php echo esc_html($s[1]); ?></h3><p style="margin:0;color:var(--muted)"><?php echo esc_html($s[2]); ?></p></div>
	<?php endforeach; ?>
	</div>
</div></section>

<section class="s" id="books"><div class="wrap">
	<div class="s-head rv"><span class="eyebrow">Author of 50 Books</span><h2>Featured books</h2><p style="color:var(--muted)">From geopolitics and disaster management to space and sustainable planning.</p></div>
	<div class="grid g3">
	<?php foreach ($books as $b): ?>
		<article class="card book rv"><div class="imgw"><img src="<?php echo ksp_img($b[1]); ?>" alt="Book cover: <?php echo esc_attr($b[0]); ?>" width="480" height="640" loading="lazy" decoding="async"></div><div class="pad"><h3 style="margin:0"><?php echo esc_html($b[0]); ?></h3><span class="meta">K Siddhartha</span></div></article>
	<?php endforeach; ?>
	</div>
</div></section>

<section class="s dark-s" id="philosophy"><div class="wrap">
	<div class="s-head c rv"><span class="eyebrow">Philosophy in Quotes</span><h2>Ideas worth carrying</h2></div>
	<div class="quote rv">
	<?php foreach ($quotes as $q): ?><div class="qslide"><blockquote><?php echo esc_html($q[0]); ?></blockquote><cite><?php echo esc_html($q[1]); ?></cite></div><?php endforeach; ?>
		<div class="qnav" id="qnav"></div>
	</div>
</div></section>

<section class="s"><div class="wrap">
	<div class="s-head c rv"><span class="eyebrow">Latest from the Journal</span><h2>Articles &amp; analysis</h2></div>
	<?php $q = new WP_Query(['posts_per_page'=>3,'ignore_sticky_posts'=>1]);
	if ($q->have_posts()) : ?><div class="grid g3"><?php while ($q->have_posts()) : $q->the_post(); get_template_part('template-parts/card'); endwhile; wp_reset_postdata(); ?></div>
	<?php else: ?><p style="text-align:center;color:var(--muted)">New articles are coming soon.</p><?php endif; ?>
	<p style="text-align:center;margin-top:40px"><a class="btn dark" href="<?php echo esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/blog/')); ?>">View all articles</a></p>
</div></section>

<section class="s" style="padding-top:0"><div class="wrap"><div class="cta-band rv">
	<h2>Invite K Siddhartha as your advisor</h2>
	<p style="max-width:560px;margin:0 auto 26px">Policy advisory, keynote talks, thought-leadership training or mentorship — let’s talk.</p>
	<?php $to = get_theme_mod('ksp_email'); ?>
	<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:560px;margin:auto;display:grid;gap:12px;text-align:left">
		<input type="hidden" name="action" value="ksp_contact"><?php wp_nonce_field('ksp_contact','ksp_nonce'); ?>
		<input type="text" name="website" tabindex="-1" autocomplete="off" style="display:none">
		<input name="name" placeholder="Your name" required style="padding:14px 18px;border:0;border-radius:12px;font:inherit">
		<input type="email" name="email" placeholder="Email" required style="padding:14px 18px;border:0;border-radius:12px;font:inherit">
		<textarea name="message" rows="4" placeholder="How can he help?" required style="padding:14px 18px;border:0;border-radius:12px;font:inherit"></textarea>
		<button class="btn dark" type="submit" style="justify-content:center">Send enquiry</button>
		<?php if (isset($_GET['sent'])) echo '<p style="margin:0;font-weight:600">' . ($_GET['sent']==='1' ? 'Thank you — your message was sent.' : 'Sorry, something went wrong. Please try again.') . '</p>'; ?>
	</form>
</div></div></section>
<?php get_footer();

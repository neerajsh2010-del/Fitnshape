<?php
/* Template Name: About */
get_header();
$p = json_decode(file_get_contents(get_template_directory() . '/data/profile.json'), true) ?: ['roles'=>[],'timeline'=>[],'advisor'=>[]];
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Person &amp; Personality</span><h1>About K Siddhartha</h1><p>Strategic thinker, geostrategist, knowledge and perception management consultant, thought-leadership trainer and advisor to several international and state governments.</p></div></div>
<section class="s"><div class="wrap about">
	<div><img src="<?php echo ksp_img('portrait-640.webp'); ?>" srcset="<?php echo ksp_img('portrait-640.webp'); ?> 640w, <?php echo ksp_img('portrait-1000.webp'); ?> 1000w" sizes="(max-width:960px) 100vw, 480px" alt="K Siddhartha with some of his 50 books" width="640" height="640" decoding="async"></div>
	<div>
		<span class="eyebrow">The Brief</span><h2>Earth scientist, educationist and author of 50 books</h2>
		<p>A distinguished earth scientist and educationist, K Siddhartha is mentor to 1600+ civil servants, film personalities, entrepreneurs and policy makers. He has authored 50 books and 116 research articles across cosmology, geology, meteorology, oceanography, environmental sciences, human geography, international relations and history.</p>
		<p>As a mentor he has guided over 1600 students into the IAS, IFS, IPS, IRS and other civil services, with more than 20 years of experience in earth sciences mentoring. As an academician he is pursuing research in the palaeogeographic reconstruction of the whole world.</p>
		<div class="mini"><div><b>50</b><span>Books</span></div><div><b>116</b><span>Articles</span></div><div><b>1600+</b><span>Mentored</span></div><div><b>20+</b><span>Years</span></div></div>
	</div>
</div></section>

<section class="s" style="background:#fff"><div class="wrap">
	<div class="s-head c"><span class="eyebrow">Many roles, one mission</span><h2>The work</h2></div>
	<div class="tabs" id="tabs">
		<div class="tabbar" role="tablist"><?php foreach ($p['roles'] as $i => $r) echo '<button type="button" role="tab" class="tab' . ($i ? '' : ' on') . '" data-t="' . $i . '">' . esc_html($r['name']) . '</button>'; ?></div>
		<?php foreach ($p['roles'] as $i => $r): ?>
			<div class="panel<?php echo $i ? '' : ' on'; ?>" data-p="<?php echo $i; ?>"><h3><?php echo esc_html($r['name']); ?></h3><?php foreach ($r['paras'] as $t) echo '<p>' . esc_html($t) . '</p>'; ?></div>
		<?php endforeach; ?>
	</div>
</div></section>

<section class="s"><div class="wrap">
	<div class="s-head"><span class="eyebrow">Lectures &amp; Seminars</span><h2>Speeches and talks over the years</h2></div>
	<ol class="timeline"><?php foreach ($p['timeline'] as $t) echo '<li>' . ($t['y'] ? '<span class="yr">' . esc_html($t['y']) . '</span>' : '') . '<p>' . esc_html($t['t']) . '</p></li>'; ?></ol>
</div></section>

<section class="s dark-s"><div class="wrap">
	<div class="s-head c"><span class="eyebrow">Invite as Advisor</span><h2>Speaker, advisor, mentor</h2><p><?php echo esc_html($p['advisor'][0] ?? ''); ?></p></div>
	<p style="text-align:center"><a class="btn" href="<?php echo esc_url(ksp_url('contact')); ?>">Get in touch</a></p>
</div></section>
<?php get_footer();

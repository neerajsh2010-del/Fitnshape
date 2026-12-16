<?php
/* Template Name: Mentorship */
get_header();
$items = [
 ['Geography – GS','Core concepts and current linkages for General Studies.'],['Geography Optional','Deep, map-driven preparation for the optional paper.'],
 ['International Relations','Frameworks and live analysis of world affairs.'],['Strategy for Prelims','English and Hindi sessions on approach and elimination.'],
 ['Strategy for Mains','Answer writing, structure and value-addition.'],['Strategy for Essay','Building arguments with depth and clarity.'],
 ['GS Question Discussion','Walk-throughs of real exam questions.'],['Model / Demo Lessons','Multimedia lessons that make concepts stick.'],
];
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Guidance, Counselling &amp; Strategy</span><h1>Mentor for Civil Services</h1><p>Over 20 years of mentoring — 1600+ aspirants guided into the IAS, IFS, IPS, IRS and other services.</p></div></div>
<section class="s"><div class="wrap">
	<div class="grid g4"><?php foreach ($items as $i) echo '<div class="card service rv"><h2 class="h3">' . esc_html($i[0]) . '</h2><p style="margin:0;color:var(--muted)">' . esc_html($i[1]) . '</p></div>'; ?></div>
	<div class="cta-band rv" style="margin-top:60px"><h2>Learn with Ensemble IAS</h2><p>Classes, courses and test series run through the Ensemble IAS academy.</p><a class="btn dark" href="https://www.ensembleias.com" target="_blank" rel="noopener">Visit ensembleias.com</a></div>
</div></section>
<?php get_footer();

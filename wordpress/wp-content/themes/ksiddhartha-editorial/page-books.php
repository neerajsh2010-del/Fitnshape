<?php
/* Template Name: Books */
get_header();
$books = json_decode(file_get_contents(get_template_directory() . '/data/books.json'), true) ?: [];
$cats = array_values(array_unique(array_column($books, 'cat')));
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Author of 50 Books</span><h1>The Library</h1><p>Textbooks for the Civil Services, reference works, guides and Hindi titles on geography, geopolitics, environment and governance.</p></div></div>
<section class="s"><div class="wrap">
	<div class="filters"><div class="chips" id="bookChips">
		<a href="#" class="on" data-f="*">All (<?php echo count($books); ?>)</a>
		<?php foreach ($cats as $c) echo '<a href="#" data-f="' . esc_attr($c) . '">' . esc_html($c) . '</a>'; ?>
	</div></div>
	<div class="grid g4" id="bookGrid">
	<?php foreach ($books as $b): ?>
		<article class="card book" data-cat="<?php echo esc_attr($b['cat']); ?>">
			<div class="imgw"><?php if ($b['img']) echo '<img src="' . esc_url(get_template_directory_uri() . '/assets/img/books/' . $b['img']) . '" alt="Book cover: ' . esc_attr($b['title']) . '" width="480" height="640" loading="lazy" decoding="async">'; ?></div>
			<div class="pad"><span class="cat"><?php echo esc_html($b['cat']); ?></span><h2 style="margin:0;font-size:1.05rem;font-family:var(--serif)"<?php echo ksp_lang($b["title"]); ?>><?php echo esc_html($b["title"]); ?></h2>
			<a href="<?php echo esc_url($b['link']); ?>" target="_blank" rel="noopener" style="margin-top:auto;font-weight:600;font-size:.9rem">Details →</a></div>
		</article>
	<?php endforeach; ?>
	</div>
</div></section>
<script>
document.querySelectorAll('#bookChips a').forEach(function(a){a.onclick=function(e){e.preventDefault();
 document.querySelectorAll('#bookChips a').forEach(function(x){x.classList.remove('on')});a.classList.add('on');
 document.querySelectorAll('#bookGrid .card').forEach(function(c){c.style.display=(a.dataset.f==='*'||c.dataset.cat===a.dataset.f)?'':'none'})}});
</script>
<?php get_footer();

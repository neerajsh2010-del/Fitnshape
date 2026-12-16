</main>
<?php $s = fn($k) => esc_url(get_theme_mod($k)); ?>
<footer class="site-footer" id="site-footer">
<div class="wrap">
	<div class="fg">
		<div>
			<a class="brand" style="color:#fff" href="<?php echo esc_url(home_url('/')); ?>">K.<span>Siddhartha</span></a>
			<p style="margin-top:14px">Strategic thinker, earth scientist, mentor of 1600+ civil servants and author of 50 books.</p>
			<div class="social">
				<?php foreach (['ksp_twitter'=>'X','ksp_facebook'=>'f','ksp_instagram'=>'ig','ksp_linkedin'=>'in','ksp_youtube'=>'▶'] as $k=>$l) { $u = $s($k); if ($u) echo '<a href="'.$u.'" target="_blank" rel="noopener" aria-label="'.esc_attr($k).'">'.esc_html($l).'</a>'; } ?>
			</div>
		</div>
		<div><p class="fh">Explore</p>
			<?php wp_nav_menu(['theme_location'=>'footer','container'=>false,'fallback_cb'=>function(){ echo '<ul><li><a href="'.esc_url(home_url('/#about')).'">About</a></li><li><a href="'.esc_url(home_url('/#books')).'">Books</a></li><li><a href="'.esc_url(home_url('/#philosophy')).'">Philosophy</a></li><li><a href="'.esc_url(ksp_url('projects')).'">Projects</a></li><li><a href="'.esc_url(ksp_url('videos')).'">Videos</a></li><li><a href="'.esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/blog/')).'">Journal</a></li></ul>'; }]); ?>
		</div>
		<div><p class="fh">Expertise</p>
			<ul><li>Geopolitics</li><li>Earth Sciences</li><li>Civil Services Mentoring</li><li>Policy Advisory</li></ul>
		</div>
		<div><p class="fh">Join the community</p>
			<p style="margin:0">Fresh essays and analysis in your inbox.</p>
			<form class="news" id="newsletter" method="post" action="<?php echo esc_url(get_theme_mod('ksp_newsletter') ?: admin_url('admin-post.php')); ?>">
				<?php if (!get_theme_mod('ksp_newsletter')) ksp_form_fields('ksp_subscribe'); ?>
				<input type="email" name="email" placeholder="Your email" required autocomplete="email" aria-label="Email address"><button type="submit">Join</button>
			</form>
			<?php ksp_form_notice('news'); ?>
		</div>
	</div>
	<div class="copy"><span>© <?php echo date('Y'); ?> K Siddhartha. All rights reserved.</span><span>Author of 50 Books</span></div>
</div>
</footer>
<div role="complementary" aria-label="Quick contact"><a class="sticky-cta" href="<?php echo esc_url(ksp_url('contact')); ?>">Invite as Advisor →</a></div>
<button class="totop" id="toTop" aria-label="Back to top">↑</button>
<?php wp_footer(); ?>
</body></html>

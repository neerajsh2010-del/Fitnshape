<?php
/* Template Name: Contact */
get_header();
$s = fn($k) => esc_url(get_theme_mod($k));
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Invite as Advisor</span><h1>Get in touch</h1><p>Policy advisory, keynote talks, thought-leadership training or mentorship — tell us what you have in mind.</p></div></div>
<section class="s"><div class="wrap contact">
	<form method="post" id="contact" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="card cform">
		<?php ksp_form_fields('ksp_contact'); ?>
		<label>Your name<input name="name" autocomplete="name" required></label>
		<label>Email<input type="email" name="email" autocomplete="email" required></label>
		<label>How can he help?<textarea name="message" rows="6" required></textarea></label>
		<button class="btn dark" type="submit">Send enquiry</button>
		<?php ksp_form_notice('contact'); ?>
	</form>
	<aside>
		<div class="card" style="padding:28px"><h2 style="font-size:1.4rem">Speaks on</h2><ul class="roles" style="margin-bottom:0"><?php foreach (['International Affairs','Geopolitics','Education','Psychology','Societal trends','Urbanism','Palaeontology','Environment','Brand Management'] as $t) echo '<li>' . esc_html($t) . '</li>'; ?></ul></div>
		<div class="card" style="padding:28px;margin-top:20px"><h2 style="font-size:1.4rem">Follow</h2><div class="social" style="margin:0">
			<?php foreach (['ksp_twitter'=>'X','ksp_facebook'=>'Facebook','ksp_instagram'=>'Instagram','ksp_linkedin'=>'LinkedIn','ksp_youtube'=>'YouTube'] as $k => $l) { $u = $s($k); if ($u) echo '<a class="pill" href="' . $u . '" target="_blank" rel="noopener">' . esc_html($l) . '</a>'; } ?></div></div>
	</aside>
</div></section>
<?php get_footer();

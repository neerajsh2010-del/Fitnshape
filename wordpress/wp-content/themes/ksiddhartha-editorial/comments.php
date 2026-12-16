<?php if (post_password_required()) return; ?>
<section class="comments" id="comments">
<?php if (have_comments()) : ?><h2 style="font-size:1.5rem"><?php printf(esc_html(_n('%s Comment','%s Comments',get_comments_number(),'ksp')), number_format_i18n(get_comments_number())); ?></h2><ol class="comment-list"><?php wp_list_comments(['style'=>'ol','short_ping'=>true]); ?></ol><?php the_comments_navigation(); endif;
comment_form(['class_submit'=>'submit']); ?>
</section>

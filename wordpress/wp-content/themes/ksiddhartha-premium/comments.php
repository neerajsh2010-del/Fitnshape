<?php if (post_password_required()) return; ?>
<section class="comments" id="comments">
<?php if (have_comments()) : ?><h3><?php echo get_comments_number(); ?> Comments</h3><ol class="comment-list"><?php wp_list_comments(['style'=>'ol','short_ping'=>true]); ?></ol><?php the_comments_navigation(); endif;
comment_form(['class_submit'=>'submit']); ?>
</section>

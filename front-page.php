<?php
get_header();
?>

<?php get_template_part( 'components/milo-banner' ); ?>
<?php get_template_part( 'components/milo-gt-banner' ); ?>
<?php get_template_part( 'components/milo-hero' ); ?>
<?php
if ( ! milo_is_local() ) {
	get_template_part( 'components/milo-event' );
}
?>

<?php
while ( have_posts() ) :
    the_post();
    the_content();
endwhile;

get_footer();
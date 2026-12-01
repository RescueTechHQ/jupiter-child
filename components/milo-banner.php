<?php
/**
 * Homepage hours banner.
 *
 * Content is editable under Appearance → Customize → Homepage Banner.
 *
 * @package Jupiter_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$announcement = get_theme_mod(
	'milo_banner_announcement',
	__( '<b>Open for adoptions, fostering, and volunteering</b> Sunday, Monday, Wednesday, and Thursday, 11am-6pm and Friday and Saturday, 11am-5pm. Closed Tuesdays. <b>Volunteers always encouraged! Come meet our fabulous rescued animals!</b>', 'mk_framework' )
);
?>

<div class="milo-banner">
	<p class="milo-banner__announcement">
		<?php echo wp_kses_post( $announcement ); ?>
	</p>
</div>

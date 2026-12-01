<?php
/**
 * Homepage Giving Tuesday donate banner.
 *
 * Content is editable under Appearance → Customize → Giving Tuesday Banner.
 * Hidden after the end datetime (Pacific).
 *
 * @package Jupiter_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pacific = new DateTimeZone( 'America/Los_Angeles' );
$end_raw = get_theme_mod( 'milo_gt_banner_end', '2026-12-01 23:59' );

try {
	$end = new DateTimeImmutable( $end_raw, $pacific );
} catch ( Exception $e ) {
	return;
}

if ( current_datetime() > $end ) {
	return;
}

$assets = get_stylesheet_directory_uri() . '/assets/giving-tuesday';

$date = get_theme_mod(
	'milo_gt_banner_date',
	__( 'Giving Tuesday, December 1st', 'mk_framework' )
);
$heading = get_theme_mod(
	'milo_gt_banner_heading',
	__( 'Double your donation today!', 'mk_framework' )
);
$message = get_theme_mod(
	'milo_gt_banner_message',
	__( 'Two generous donors are doubling the first $15,000 we receive on Giving Tuesday. Every $1 you donate today could become $2 — helping Milo rescue even more animals.', 'mk_framework' )
);
$button_label = get_theme_mod(
	'milo_gt_banner_button_label',
	__( 'Donate Now', 'mk_framework' )
);
$button_url = get_theme_mod(
	'milo_gt_banner_button_url',
	home_url( '/donate/' )
);

$photos = array();
$photo_defaults = array(
	1 => array(
		'url' => $assets . '/dog.jpg',
		'alt' => __( 'A happy black and white dog looking up at the camera.', 'mk_framework' ),
	),
	2 => array(
		'url' => $assets . '/cat.jpg',
		'alt' => __( 'A tabby and white kitten sitting on a colorful striped blanket.', 'mk_framework' ),
	),
);

for ( $i = 1; $i <= 2; $i++ ) {
	$url = get_theme_mod( 'milo_gt_banner_photo_' . $i . '_url', $photo_defaults[ $i ]['url'] );
	if ( '' === trim( (string) $url ) ) {
		continue;
	}
	$photos[] = array(
		'url' => $url,
		'alt' => get_theme_mod( 'milo_gt_banner_photo_' . $i . '_alt', $photo_defaults[ $i ]['alt'] ),
	);
}
?>

<aside class="milo-gt-banner" aria-labelledby="milo-gt-banner-heading">
	<div class="milo-gt-banner__content">
		<?php if ( '' !== trim( (string) $date ) ) : ?>
			<p class="milo-gt-banner__date"><?php echo esc_html( $date ); ?></p>
		<?php endif; ?>
		<h2 class="milo-gt-banner__heading" id="milo-gt-banner-heading">
			<?php echo esc_html( $heading ); ?>
		</h2>
		<p class="milo-gt-banner__message">
			<?php echo esc_html( $message ); ?>
		</p>
		<a class="milo-gt-banner__btn" href="<?php echo esc_url( $button_url ); ?>">
			<svg class="milo-gt-banner__btn-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<path fill="currentColor" d="M12 21s-6.7-4.35-9.33-8.13C.74 10.1 1.1 6.9 3.4 5.2c2.05-1.52 4.82-1.1 6.45.66L12 8.12l2.15-2.26c1.63-1.76 4.4-2.18 6.45-.66 2.3 1.7 2.66 4.9.73 7.67C18.7 16.65 12 21 12 21z"/>
			</svg>
			<span class="milo-gt-banner__btn-label"><?php echo esc_html( $button_label ); ?></span>
		</a>
	</div>

	<?php if ( ! empty( $photos ) ) : ?>
		<ul class="milo-gt-banner__photos">
			<?php foreach ( $photos as $photo ) : ?>
				<li class="milo-gt-banner__photo">
					<img
						src="<?php echo esc_url( $photo['url'] ); ?>"
						alt="<?php echo esc_attr( $photo['alt'] ); ?>"
						width="1024"
						height="1024"
						loading="lazy"
						decoding="async"
					>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</aside>

<?php
/**
 * Jupiter child theme functions.
 *
 * @package Jupiter_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether this request is the Local WP preview site.
 *
 * @return bool
 */
function milo_is_local() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return is_string( $host ) && 'milo-local.local' === $host;
}

/**
 * Enqueue the event announcement styles (skipped on local preview).
 *
 * @return void
 */
function milo_enqueue_event_styles() {
	if ( milo_is_local() ) {
		return;
	}

	$relative = '/components/milo-event.css';
	$path     = get_stylesheet_directory() . $relative;

	if ( ! file_exists( $path ) ) {
		return;
	}

	wp_enqueue_style(
		'milo-event',
		get_stylesheet_directory_uri() . $relative,
		array(),
		filemtime( $path )
	);
}
add_action( 'wp_enqueue_scripts', 'milo_enqueue_event_styles', 20 );

/**
 * Mark the local preview site for CSS hooks.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function milo_local_body_class( $classes ) {
	if ( milo_is_local() ) {
		$classes[] = 'milo-is-local';
	}
	return $classes;
}
add_filter( 'body_class', 'milo_local_body_class' );

/**
 * Bust browser cache for the child theme stylesheet.
 *
 * Jupiter enqueues style.css without a file-based version, so the query string
 * stays fixed and local CSS edits look like they never applied.
 *
 * @param string $src    Stylesheet URL.
 * @param string $handle Style handle.
 * @return string
 */
function milo_bust_child_style_cache( $src, $handle ) {
	if ( 'mk-style' !== $handle ) {
		return $src;
	}

	$path = get_stylesheet_directory() . '/style.css';
	if ( ! file_exists( $path ) ) {
		return $src;
	}

	return add_query_arg( 'ver', (string) filemtime( $path ), remove_query_arg( 'ver', $src ) );
}
add_filter( 'style_loader_src', 'milo_bust_child_style_cache', 10000, 2 );

/**
 * Register Customizer settings for the homepage hero.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function milo_hero_customize_register( $wp_customize ) {
	$uploads = content_url( 'uploads/2026/02' );

	$wp_customize->add_section(
		'milo_hero',
		array(
			'title'       => __( 'Homepage Hero', 'mk_framework' ),
			'description' => __( 'Controls the hero at the top of the homepage.', 'mk_framework' ),
			'priority'    => 30,
		)
	);

	$wp_customize->add_setting(
		'milo_hero_heading',
		array(
			'default'           => __( 'Welcome to Milo Foundation', 'mk_framework' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_hero_heading',
		array(
			'label'   => __( 'Heading', 'mk_framework' ),
			'section' => 'milo_hero',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'milo_hero_subheading',
		array(
			'default'           => __( 'Help save a homeless pet today!', 'mk_framework' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_hero_subheading',
		array(
			'label'   => __( 'Subheading', 'mk_framework' ),
			'section' => 'milo_hero',
			'type'    => 'text',
		)
	);

	$image_defaults = array(
		'milo_hero_image_desktop' => $uploads . '/hueser024-scaled-e1773116240641-1920x675.jpg',
		'milo_hero_image_tablet'  => $uploads . '/hueser024-scaled-e1773116240641-1024x360.jpg',
		'milo_hero_image_mobile'  => $uploads . '/hueser024-scaled-e1773116240641-736x414.jpg',
	);

	$image_labels = array(
		'milo_hero_image_desktop' => __( 'Desktop image URL', 'mk_framework' ),
		'milo_hero_image_tablet'  => __( 'Tablet image URL', 'mk_framework' ),
		'milo_hero_image_mobile'  => __( 'Mobile image URL', 'mk_framework' ),
	);

	foreach ( $image_defaults as $id => $default ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $default,
				'sanitize_callback' => 'esc_url_raw',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $image_labels[ $id ],
				'description' => __( 'Paste a full image URL from the Media Library.', 'mk_framework' ),
				'section'     => 'milo_hero',
				'type'        => 'url',
			)
		);
	}

	$button_defaults = array(
		1 => array(
			'label' => __( 'Adopt', 'mk_framework' ),
			'url'   => home_url( '/pet-adoption-application/' ),
		),
		2 => array(
			'label' => __( 'Foster', 'mk_framework' ),
			'url'   => home_url( '/dog-cat-foster-program/' ),
		),
		3 => array(
			'label' => __( 'Support', 'mk_framework' ),
			'url'   => home_url( '/donate/' ),
		),
	);

	for ( $i = 1; $i <= 3; $i++ ) {
		$wp_customize->add_setting(
			'milo_hero_button_' . $i . '_label',
			array(
				'default'           => $button_defaults[ $i ]['label'],
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'milo_hero_button_' . $i . '_label',
			array(
				'label'   => sprintf(
					/* translators: %d: button number */
					__( 'Button %d label', 'mk_framework' ),
					$i
				),
				'section' => 'milo_hero',
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'milo_hero_button_' . $i . '_url',
			array(
				'default'           => $button_defaults[ $i ]['url'],
				'sanitize_callback' => 'esc_url_raw',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'milo_hero_button_' . $i . '_url',
			array(
				'label'   => sprintf(
					/* translators: %d: button number */
					__( 'Button %d URL', 'mk_framework' ),
					$i
				),
				'section' => 'milo_hero',
				'type'    => 'url',
			)
		);
	}
}
add_action( 'customize_register', 'milo_hero_customize_register' );

/**
 * Register Customizer settings for the homepage banner.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function milo_banner_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'milo_banner',
		array(
			'title'       => __( 'Homepage Banner', 'mk_framework' ),
			'description' => __( 'Controls the announcement banner at the top of the homepage.', 'mk_framework' ),
			'priority'    => 31,
		)
	);

	$wp_customize->add_setting(
		'milo_banner_announcement',
		array(
			/* Canonical hours: weekdays (Sun/Mon/Wed/Thu) 11–5; Fri–Sat 11–6. */
			'default'           => __( '<b>Open for adoptions, fostering, and volunteering</b> Sunday, Monday, Wednesday, and Thursday, 11am-5pm and Friday and Saturday, 11am-6pm. Closed Tuesdays. <b>Volunteers always encouraged! Come meet our fabulous rescued animals!</b>', 'mk_framework' ),
			'sanitize_callback' => 'wp_kses_post',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_banner_announcement',
		array(
			'label'   => __( 'Banner text', 'mk_framework' ),
			'section' => 'milo_banner',
			'type'    => 'textarea',
		)
	);
}
add_action( 'customize_register', 'milo_banner_customize_register' );

/**
 * Register Customizer settings for the Giving Tuesday donate banner.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function milo_gt_banner_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'milo_gt_banner',
		array(
			'title'       => __( 'Giving Tuesday Banner', 'mk_framework' ),
			'description' => __( 'Homepage donate banner for Giving Tuesday. Cleared automatically after the end datetime (Pacific).', 'mk_framework' ),
			'priority'    => 31.5,
		)
	);

	$wp_customize->add_setting(
		'milo_gt_banner_date',
		array(
			'default'           => __( 'Giving Tuesday, December 1st', 'mk_framework' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_gt_banner_date',
		array(
			'label'   => __( 'Date line', 'mk_framework' ),
			'section' => 'milo_gt_banner',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'milo_gt_banner_heading',
		array(
			'default'           => __( 'Double your donation today!', 'mk_framework' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_gt_banner_heading',
		array(
			'label'   => __( 'Heading', 'mk_framework' ),
			'section' => 'milo_gt_banner',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'milo_gt_banner_message',
		array(
			'default'           => __( 'Two generous donors are doubling the first $15,000 we receive on Giving Tuesday. Every $1 you donate today could become $2 — helping Milo rescue even more animals.', 'mk_framework' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_gt_banner_message',
		array(
			'label'   => __( 'Message', 'mk_framework' ),
			'section' => 'milo_gt_banner',
			'type'    => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'milo_gt_banner_button_label',
		array(
			'default'           => __( 'Donate Now', 'mk_framework' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_gt_banner_button_label',
		array(
			'label'   => __( 'Button label', 'mk_framework' ),
			'section' => 'milo_gt_banner',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'milo_gt_banner_button_url',
		array(
			'default'           => home_url( '/donate/' ),
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_gt_banner_button_url',
		array(
			'label'   => __( 'Button URL', 'mk_framework' ),
			'section' => 'milo_gt_banner',
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'milo_gt_banner_end',
		array(
			'default'           => '2026-12-01 23:59',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_gt_banner_end',
		array(
			'label'       => __( 'End datetime (Pacific, Y-m-d H:i)', 'mk_framework' ),
			'description' => __( 'Banner hides after this time.', 'mk_framework' ),
			'section'     => 'milo_gt_banner',
			'type'        => 'text',
		)
	);

	$gt_assets = get_stylesheet_directory_uri() . '/assets/giving-tuesday';
	$gt_photo_defaults = array(
		1 => array(
			'url'   => $gt_assets . '/dog.jpg',
			'alt'   => __( 'A happy black and white dog looking up at the camera.', 'mk_framework' ),
			'label' => __( 'Photo 1 (dog)', 'mk_framework' ),
		),
		2 => array(
			'url'   => $gt_assets . '/cat.jpg',
			'alt'   => __( 'A tabby and white kitten sitting on a colorful striped blanket.', 'mk_framework' ),
			'label' => __( 'Photo 2 (cat)', 'mk_framework' ),
		),
	);

	foreach ( $gt_photo_defaults as $i => $defaults ) {
		$url_id = 'milo_gt_banner_photo_' . $i . '_url';
		$alt_id = 'milo_gt_banner_photo_' . $i . '_alt';

		$wp_customize->add_setting(
			$url_id,
			array(
				'default'           => $defaults['url'],
				'sanitize_callback' => 'esc_url_raw',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$url_id,
			array(
				'label'   => $defaults['label'] . ' ' . __( 'URL', 'mk_framework' ),
				'section' => 'milo_gt_banner',
				'type'    => 'url',
			)
		);

		$wp_customize->add_setting(
			$alt_id,
			array(
				'default'           => $defaults['alt'],
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$alt_id,
			array(
				'label'   => $defaults['label'] . ' ' . __( 'alt text', 'mk_framework' ),
				'section' => 'milo_gt_banner',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'milo_gt_banner_customize_register' );

/**
 * Register Customizer settings for homepage events.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function milo_events_customize_register( $wp_customize ) {
	$uploads = content_url( 'uploads/2026/09' );

	$wp_customize->add_section(
		'milo_events',
		array(
			'title'       => __( 'Homepage Events', 'mk_framework' ),
			'description' => __( 'Up to three upcoming events. Clear a title to hide that slot. End times use Pacific time (Y-m-d H:i) and hide the event after they pass.', 'mk_framework' ),
			'priority'    => 32,
		)
	);

	$defaults = array(
		1 => array(
			'title'         => __( 'Woodlands Adoption Event', 'mk_framework' ),
			'description'   => '',
			'date'          => __( 'September 19, 2026 &middot; 11:30AM&ndash;2:00PM', 'mk_framework' ),
			'location'      => __( 'Woodlands Pet Food &amp; Treats &middot; 296 Bon Air Center, Greenbrae, CA 94904', 'mk_framework' ),
			'note'          => __( 'Find your forever furry friend!', 'mk_framework' ),
			'end'           => '2026-09-19 14:00',
			'photo_1_url'   => $uploads . '/img_1961-768x1024.jpg',
			'photo_1_alt'   => __( 'A fluffy red and white husky mix sitting on a sidewalk with her tongue out.', 'mk_framework' ),
			'photo_2_url'   => $uploads . '/img_2523-768x1024.jpg',
			'photo_2_alt'   => __( 'A brindle hound mix with a white muzzle standing in the grass.', 'mk_framework' ),
		),
		2 => array(
			'title'         => __( 'Shop for a Cause', 'mk_framework' ),
			'description'   => __( 'A percentage of all sales during the event will be donated to Milo Foundation, helping support our lifesaving rescue work and the animals in our care.', 'mk_framework' ),
			'date'          => __( 'September 26, 2026 &middot; 12:00&ndash;3:00PM', 'mk_framework' ),
			'location'      => __( 'Belinda Wickwire Jewelry &middot; 528 San Anselmo Ave, San Anselmo, CA 94960', 'mk_framework' ),
			'note'          => __( 'Come meet our dogs and kittens!', 'mk_framework' ),
			'end'           => '2026-09-26 15:00',
			'photo_1_url'   => $uploads . '/img_2574-768x1024.jpeg',
			'photo_1_alt'   => __( 'A tan and white shepherd mix with pale blue eyes looking up at the camera.', 'mk_framework' ),
			'photo_2_url'   => $uploads . '/img_4435-768x1024.jpg',
			'photo_2_alt'   => __( 'A curly black and white poodle mix standing on a tree stump in a eucalyptus grove.', 'mk_framework' ),
		),
		3 => array(
			'title'         => '',
			'description'   => '',
			'date'          => '',
			'location'      => '',
			'note'          => '',
			'end'           => '',
			'photo_1_url'   => '',
			'photo_1_alt'   => '',
			'photo_2_url'   => '',
			'photo_2_alt'   => '',
		),
	);

	$fields = array(
		'title'       => array(
			'label'             => __( 'Title', 'mk_framework' ),
			'type'              => 'text',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'description' => array(
			'label'             => __( 'Description', 'mk_framework' ),
			'type'              => 'textarea',
			'sanitize_callback' => 'wp_kses_post',
		),
		'date'        => array(
			'label'             => __( 'Date (display)', 'mk_framework' ),
			'type'              => 'text',
			'sanitize_callback' => 'wp_kses_post',
		),
		'location'    => array(
			'label'             => __( 'Location', 'mk_framework' ),
			'type'              => 'text',
			'sanitize_callback' => 'wp_kses_post',
		),
		'note'        => array(
			'label'             => __( 'Note', 'mk_framework' ),
			'type'              => 'text',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'end'         => array(
			'label'             => __( 'End datetime (Pacific, Y-m-d H:i)', 'mk_framework' ),
			'type'              => 'text',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'photo_1_url' => array(
			'label'             => __( 'Photo 1 URL', 'mk_framework' ),
			'type'              => 'url',
			'sanitize_callback' => 'esc_url_raw',
		),
		'photo_1_alt' => array(
			'label'             => __( 'Photo 1 alt text', 'mk_framework' ),
			'type'              => 'text',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'photo_2_url' => array(
			'label'             => __( 'Photo 2 URL', 'mk_framework' ),
			'type'              => 'url',
			'sanitize_callback' => 'esc_url_raw',
		),
		'photo_2_alt' => array(
			'label'             => __( 'Photo 2 alt text', 'mk_framework' ),
			'type'              => 'text',
			'sanitize_callback' => 'sanitize_text_field',
		),
	);

	for ( $i = 1; $i <= 3; $i++ ) {
		foreach ( $fields as $key => $field ) {
			$id = 'milo_event_' . $i . '_' . $key;
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $defaults[ $i ][ $key ],
					'sanitize_callback' => $field['sanitize_callback'],
					'transport'         => 'refresh',
				)
			);
			$wp_customize->add_control(
				$id,
				array(
					'label'   => sprintf(
						/* translators: 1: event number, 2: field label */
						__( 'Event %1$d %2$s', 'mk_framework' ),
						$i,
						$field['label']
					),
					'section' => 'milo_events',
					'type'    => $field['type'],
				)
			);
		}
	}
}
add_action( 'customize_register', 'milo_events_customize_register' );

/**
 * Sanitize a checkbox theme mod to '1' or ''.
 *
 * @param mixed $checked Raw value.
 * @return string
 */
function milo_sanitize_checkbox( $checked ) {
	return ( ! empty( $checked ) && '0' !== $checked && false !== $checked ) ? '1' : '';
}

/**
 * Sanitize a mid-width logo max-height in pixels.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function milo_sanitize_logo_max_height( $value ) {
	$value = absint( $value );
	if ( $value < 48 ) {
		return 48;
	}
	if ( $value > 136 ) {
		return 136;
	}
	return $value;
}

/**
 * Sanitize a CSS hex color (with fallback).
 *
 * @param string $color Raw color.
 * @return string
 */
function milo_sanitize_hex_color( $color ) {
	$color = sanitize_hex_color( $color );
	return $color ? $color : '#0d6703';
}

/**
 * Register Customizer settings for header layout and accessibility.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function milo_header_ux_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'milo_header_ux',
		array(
			'title'       => __( 'Header Layout & Accessibility', 'mk_framework' ),
			'description' => __( 'Fixes mid-width Adopt nav overlap, keyboard dropdowns, focus rings, and responsive map embeds. Changes apply site-wide after publish.', 'mk_framework' ),
			'priority'    => 33,
		)
	);

	$wp_customize->add_setting(
		'milo_mid_logo_max_height',
		array(
			'default'           => 80,
			'sanitize_callback' => 'milo_sanitize_logo_max_height',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_mid_logo_max_height',
		array(
			'label'       => __( 'Mid-width logo max height (px)', 'mk_framework' ),
			'description' => __( 'Applied between about 991px and 1140px so the logo does not cover Adopt. Default 80.', 'mk_framework' ),
			'section'     => 'milo_header_ux',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 48,
				'max'  => 136,
				'step' => 1,
			),
		)
	);

	$wp_customize->add_setting(
		'milo_nav_compact',
		array(
			'default'           => '1',
			'sanitize_callback' => 'milo_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_nav_compact',
		array(
			'label'       => __( 'Compact mid-width nav padding', 'mk_framework' ),
			'description' => __( 'Slightly tighter top-level link padding at laptop widths to keep Adopt clear of the logo.', 'mk_framework' ),
			'section'     => 'milo_header_ux',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'milo_keyboard_nav',
		array(
			'default'           => '1',
			'sanitize_callback' => 'milo_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_keyboard_nav',
		array(
			'label'       => __( 'Keyboard-accessible dropdowns', 'mk_framework' ),
			'description' => __( 'Open Adopt / Sanctuary (and other) submenus with Enter, Space, or Arrow Down; Escape closes.', 'mk_framework' ),
			'section'     => 'milo_header_ux',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'milo_focus_outline_color',
		array(
			'default'           => '#0d6703',
			'sanitize_callback' => 'milo_sanitize_hex_color',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_focus_outline_color',
		array(
			'label'   => __( 'Focus outline color', 'mk_framework' ),
			'section' => 'milo_header_ux',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'milo_responsive_maps',
		array(
			'default'           => '1',
			'sanitize_callback' => 'milo_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'milo_responsive_maps',
		array(
			'label'       => __( 'Responsive Google Maps embeds', 'mk_framework' ),
			'description' => __( 'Force map iframes (e.g. Our Sanctuary) to max-width 100% so they do not cause horizontal scroll on tablet/mobile.', 'mk_framework' ),
			'section'     => 'milo_header_ux',
			'type'        => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'milo_header_ux_customize_register' );

/**
 * Body classes for optional header UX features.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function milo_header_ux_body_class( $classes ) {
	if ( get_theme_mod( 'milo_nav_compact', '1' ) ) {
		$classes[] = 'milo-nav-compact';
	}
	if ( get_theme_mod( 'milo_keyboard_nav', '1' ) ) {
		$classes[] = 'milo-keyboard-nav';
	}
	if ( get_theme_mod( 'milo_responsive_maps', '1' ) ) {
		$classes[] = 'milo-responsive-maps';
	}
	return $classes;
}
add_filter( 'body_class', 'milo_header_ux_body_class' );

/**
 * Enqueue header layout / accessibility CSS and JS.
 *
 * @return void
 */
function milo_enqueue_header_ux_assets() {
	$css_relative = '/assets/css/milo-header-fixes.css';
	$css_path     = get_stylesheet_directory() . $css_relative;

	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'milo-header-fixes',
			get_stylesheet_directory_uri() . $css_relative,
			array( 'mk-style' ),
			(string) filemtime( $css_path )
		);

		$logo_max = milo_sanitize_logo_max_height( get_theme_mod( 'milo_mid_logo_max_height', 80 ) );
		$focus    = milo_sanitize_hex_color( get_theme_mod( 'milo_focus_outline_color', '#0d6703' ) );

		$inline = sprintf(
			':root{--milo-mid-logo-max-height:%dpx;--milo-focus-outline-color:%s;}',
			$logo_max,
			$focus
		);
		wp_add_inline_style( 'milo-header-fixes', $inline );
	}

	if ( ! get_theme_mod( 'milo_keyboard_nav', '1' ) && ! get_theme_mod( 'milo_responsive_maps', '1' ) ) {
		return;
	}

	$js_relative = '/assets/js/milo-header-a11y.js';
	$js_path     = get_stylesheet_directory() . $js_relative;

	if ( ! file_exists( $js_path ) ) {
		return;
	}

	wp_enqueue_script(
		'milo-header-a11y',
		get_stylesheet_directory_uri() . $js_relative,
		array(),
		(string) filemtime( $js_path ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'milo_enqueue_header_ux_assets', 30 );

/**
 * Enqueue site-wide UX / a11y CSS and JS (overflow, Shelterluv, FAQ, nav).
 *
 * @return void
 */
function milo_enqueue_ux_fix_assets() {
	$css_relative = '/assets/css/milo-ux-fixes.css';
	$css_path     = get_stylesheet_directory() . $css_relative;
	$js_relative  = '/assets/js/milo-ux-fixes.js';
	$js_path      = get_stylesheet_directory() . $js_relative;

	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'milo-ux-fixes',
			get_stylesheet_directory_uri() . $css_relative,
			array( 'milo-header-fixes' ),
			(string) filemtime( $css_path )
		);
	}

	if ( file_exists( $js_path ) ) {
		wp_enqueue_script(
			'milo-ux-fixes',
			get_stylesheet_directory_uri() . $js_relative,
			array(),
			(string) filemtime( $js_path ),
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'milo_enqueue_ux_fix_assets', 35 );

/**
 * Allow pinch-zoom (WCAG 1.4.4). Jupiter ships maximum-scale=1 / user-scalable=0.
 *
 * Rewrites the first viewport meta in the full HTML response.
 *
 * @return void
 */
function milo_buffer_accessible_viewport() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start( 'milo_rewrite_viewport_meta' );
}
add_action( 'template_redirect', 'milo_buffer_accessible_viewport', 0 );

/**
 * @param string $html Full response HTML.
 * @return string
 */
function milo_rewrite_viewport_meta( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$replaced = preg_replace(
		'/<meta[^>]+name=["\']viewport["\'][^>]*>/i',
		'<meta name="viewport" content="width=device-width, initial-scale=1" />',
		$html,
		1
	);
	return is_string( $replaced ) ? $replaced : $html;
}

/**
 * Keep Working Copy / API staging slugs out of front-end search.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function milo_exclude_staging_from_search( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}

	$slugs = array(
		'milo-dog-list-api',
		'milo-cat-list-api',
		'home-v2',
		'foster-application',
	);

	$exclude = get_posts(
		array(
			'post_type'              => 'any',
			'post_status'            => 'any',
			'name__in'               => $slugs,
			'fields'                 => 'ids',
			'posts_per_page'         => count( $slugs ),
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( empty( $exclude ) ) {
		return;
	}

	$existing = $query->get( 'post__not_in' );
	if ( ! is_array( $existing ) ) {
		$existing = array();
	}
	$query->set( 'post__not_in', array_values( array_unique( array_merge( $existing, $exclude ) ) ) );
}
add_action( 'pre_get_posts', 'milo_exclude_staging_from_search' );

/**
 * Soft safety: if Redirection plugin is inactive, send /careers/ → volunteer.
 *
 * @return void
 */
function milo_careers_fallback_redirect() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( ! is_page( 'careers' ) ) {
		return;
	}
	wp_safe_redirect( home_url( '/volunteer-program/' ), 301 );
	exit;
}
add_action( 'template_redirect', 'milo_careers_fallback_redirect', 1 );

/**
 * Soft safety: empty foster application slug → foster program.
 *
 * @return void
 */
function milo_foster_application_fallback_redirect() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( ! is_page( 'foster-application' ) ) {
		return;
	}
	wp_safe_redirect( home_url( '/dog-cat-foster-program/' ), 301 );
	exit;
}
add_action( 'template_redirect', 'milo_foster_application_fallback_redirect', 1 );

/**
 * Soft-drop jQuery Migrate without deregistering it.
 *
 * Full deregister broke WordPress script dependency resolution for anything
 * that depends on the `jquery` handle (Jupiter core MK bundle, Gravity Forms),
 * which left mobile nav, search overlay, contact form, and lazy images dead.
 * Removing migrate from jquery's deps keeps the intended light touch without
 * orphaning downstream scripts.
 *
 * @return void
 */
function milo_soft_drop_jquery_migrate() {
	if ( is_admin() ) {
		return;
	}
	$scripts = wp_scripts();
	if ( ! isset( $scripts->registered['jquery'] ) ) {
		return;
	}
	$scripts->registered['jquery']->deps = array_values(
		array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) )
	);
}
add_action( 'wp_enqueue_scripts', 'milo_soft_drop_jquery_migrate', 100 );

/**
 * Keep permalinks trailing-slashed when WordPress asks (internal link hygiene).
 *
 * @param string $string      URL path piece.
 * @param string $type_of_url Type.
 * @return string
 */
function milo_force_user_trailingslashit( $string, $type_of_url ) {
	unset( $type_of_url );
	return trailingslashit( $string );
}
add_filter( 'user_trailingslashit', 'milo_force_user_trailingslashit', 10, 2 );

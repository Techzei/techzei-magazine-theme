<?php
/**
 * Techzei Magazine Theme settings page and resolver.
 *
 * This module owns theme behaviour defaults only. Site Editor content,
 * template composition, Global Styles, menus, and plugin settings remain
 * outside this option.
 *
 * @package Techzei_TT5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'TECHZEI_TT5_SETTINGS_OPTION' ) ) {
	define( 'TECHZEI_TT5_SETTINGS_OPTION', 'techzei_tt5_settings' );
}

if ( ! defined( 'TECHZEI_TT5_SETTINGS_GROUP' ) ) {
	define( 'TECHZEI_TT5_SETTINGS_GROUP', 'techzei_tt5_settings_group' );
}

if ( ! defined( 'TECHZEI_TT5_SETTINGS_PAGE' ) ) {
	define( 'TECHZEI_TT5_SETTINGS_PAGE', 'techzei-magazine-settings' );
}

if ( ! defined( 'TECHZEI_TT5_SETTINGS_VERSION' ) ) {
	define( 'TECHZEI_TT5_SETTINGS_VERSION', 5 );
}

/** Validate identifiers without accepting markup or script fragments. */
function techzei_tt5_ads_setting_value( $key, $value ) {
	$value = trim( (string) $value );
	if ( 'publisher' === $key ) { return preg_match( '/^ca-pub-[0-9]{16}$/D', $value ) ? $value : ''; }
	if ( 'excluded_pages' === $key ) {
		return preg_match( '/^[0-9]+(?:\s*,\s*[0-9]+)*$/D', $value ) ? implode( ',', array_unique( array_map( 'absint', explode( ',', $value ) ) ) ) : '';
	}
	return preg_match( '/^[0-9]{1,20}$/D', $value ) ? $value : '';
}

/** Placement switches default on; the master switch and IDs still gate serving. */
function techzei_tt5_ads_placements() {
	return array( 'nav_banner', 'below_hero', 'home_sections', 'home_sidebar', 'home_feed', 'article_content', 'article_sidebar', 'archive_feed', 'below_article' );
}

/**
 * Return the category used by the fresh-install review default, if present.
 *
 * @return int
 */
function techzei_tt5_settings_default_review_category() {
	$term = get_category_by_slug( 'review' );

	return $term && ! is_wp_error( $term ) ? absint( $term->term_id ) : 0;
}

/**
 * Return the complete fresh-install settings value.
 *
 * This function is read-only. It deliberately does not call add_option(),
 * so a frontend request never creates or changes settings.
 *
 * @return array
 */
function techzei_tt5_settings_defaults() {
	return array(
		'version' => TECHZEI_TT5_SETTINGS_VERSION,
		'values'  => array(
			'ads' => array(
				'enabled' => false, 'placeholder' => false, 'hide_logged_in' => true,
				'publisher' => '', 'below_hero' => '', 'home_feed' => '', 'article_content' => '',
				'article_sidebar' => '', 'archive_feed' => '', 'below_article' => '', 'excluded_pages' => '',
				'nav_banner' => '', 'home_sections' => '', 'home_sidebar' => '',
			) + array_fill_keys( array_map( static function ( $key ) { return $key . '_enabled'; }, techzei_tt5_ads_placements() ), true ),
			'header'   => array(
				'sticky_desktop' => true,
				'sticky_mobile'  => true,
				'show_search'    => true,
				'show_topics'    => true,
				'logo_alignment' => 'left',
			),
			'homepage' => array(
				'show_featured_grid' => true,
				'feed_count'         => 8,
				'headline_mode'      => 'marquee',
				'headline_source'    => 'latest',
				'headline_category'  => 0,
				'headline_count'     => 4,
				'marquee_speed'      => 'slow',
			),
			'articles' => array(
				'default_layout'       => 'sidebar',
				'automatic_legacy'     => true,
				'show_reading_time'    => true,
				'reading_progress'     => true,
				'breadcrumbs'          => true,
				'toc'                  => true,
				'author_card'          => true,
				'share_links'          => true,
				'mobile_share_dock'    => true,
				'share_destinations'   => array( 'x', 'facebook', 'linkedin', 'whatsapp', 'reddit' ),
				'related_stories'      => true,
				'related_mode'         => 'automatic',
				'related_count'        => 3,
			),
			'sidebar'  => array(
				'sticky_modules' => true,
				'more_in_topic'  => true,
				'more_topic_count' => 4,
				'latest_stories' => true,
				'latest_count'   => 5,
				'newsletter_slot' => false,
				'reviews'        => true,
				'review_category' => techzei_tt5_settings_default_review_category(),
				'review_count'   => 4,
				'review_max_age' => 5,
				'follow_techzei' => true,
				'mobile_discovery' => true,
			),
		),
	);
}

/**
 * Return the raw stored values without writing defaults.
 *
 * @return array
 */
function techzei_tt5_settings_stored_values() {
	$stored = get_option( TECHZEI_TT5_SETTINGS_OPTION, array() );

	$version = isset( $stored['version'] ) ? absint( $stored['version'] ) : 0;
	// Earlier records use the same nested schema. Keep their recognised values
	// while the normalizer supplies defaults for fields introduced later.
	if ( ! is_array( $stored ) || $version < 1 || $version > TECHZEI_TT5_SETTINGS_VERSION ) {
		return array();
	}

	$values = isset( $stored['values'] ) && is_array( $stored['values'] ) ? $stored['values'] : array();

	// Existing sites with the former unmodified four-network default should
	// receive Reddit too. Preserve every custom selection, including an empty
	// list, and never write a setting from a frontend request. Saving the form
	// records version 5 so an editor can opt out of Reddit permanently.
	if ( $version < 4 && isset( $values['articles']['share_destinations'] ) && is_array( $values['articles']['share_destinations'] ) ) {
		$old_default = array( 'x', 'facebook', 'linkedin', 'whatsapp' );
		$selected    = $values['articles']['share_destinations'];
		if (
			count( $selected ) === count( $old_default )
			&& count( array_filter( $selected, 'is_scalar' ) ) === count( $old_default )
			&& ! array_diff( $old_default, $selected )
			&& ! array_diff( $selected, $old_default )
		) {
			$values['articles']['share_destinations'][] = 'reddit';
		}
	}

	return $values;
}

/**
 * Normalize stored values silently for safe frontend/editor consumption.
 *
 * The sanitize callback reports invalid submitted values. This separate
 * normalizer prevents a manually altered database option from producing an
 * invalid mode, count, or share URL in a frontend request.
 *
 * @param array $values Stored values.
 * @return array
 */
function techzei_tt5_settings_normalize_values( $values ) {
	$defaults = techzei_tt5_settings_defaults()['values'];
	$values   = is_array( $values ) ? $values : array();
	$output   = $defaults;

	foreach ( array_keys( $defaults ) as $group ) {
		if ( ! isset( $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
			$values[ $group ] = array();
		}
	}
	foreach ( array_merge( array( 'publisher', 'excluded_pages' ), techzei_tt5_ads_placements() ) as $key ) {
		if ( isset( $values['ads'][ $key ] ) && is_scalar( $values['ads'][ $key ] ) ) {
			$output['ads'][ $key ] = techzei_tt5_ads_setting_value( $key, (string) $values['ads'][ $key ] );
		}
	}

	$booleans = array(
		'ads' => array_merge( array( 'enabled', 'placeholder', 'hide_logged_in' ), array_map( static function ( $key ) { return $key . '_enabled'; }, techzei_tt5_ads_placements() ) ),
		'header'   => array( 'sticky_desktop', 'sticky_mobile', 'show_search', 'show_topics' ),
		'homepage' => array( 'show_featured_grid' ),
		'articles' => array( 'automatic_legacy', 'show_reading_time', 'reading_progress', 'breadcrumbs', 'toc', 'author_card', 'share_links', 'mobile_share_dock', 'related_stories' ),
		'sidebar'  => array( 'sticky_modules', 'more_in_topic', 'latest_stories', 'newsletter_slot', 'reviews', 'follow_techzei', 'mobile_discovery' ),
	);

	foreach ( $booleans as $group => $keys ) {
		foreach ( $keys as $key ) {
			if ( isset( $values[ $group ] ) && array_key_exists( $key, $values[ $group ] ) ) {
				$boolean = is_scalar( $values[ $group ][ $key ] ) ? filter_var( $values[ $group ][ $key ], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE ) : null;
				if ( null !== $boolean ) {
					$output[ $group ][ $key ] = $boolean;
				}
			}
		}
	}

	$enums = array(
		'header' => array(
			'logo_alignment' => array( 'left', 'center' ),
		),
		'homepage' => array(
			'headline_mode'   => array( 'hidden', 'static', 'marquee' ),
			'headline_source' => array( 'latest', 'category' ),
			'marquee_speed'   => array( 'slow', 'standard' ),
		),
		'articles' => array(
			'default_layout' => array( 'sidebar', 'no-sidebar' ),
			'related_mode'   => array( 'automatic', 'editorial-first' ),
		),
	);

	foreach ( $enums as $group => $fields ) {
		foreach ( $fields as $key => $allowed ) {
			if ( isset( $values[ $group ][ $key ] ) && is_scalar( $values[ $group ][ $key ] ) ) {
				$value = sanitize_key( (string) $values[ $group ][ $key ] );
				if ( in_array( $value, $allowed, true ) ) {
					$output[ $group ][ $key ] = $value;
				}
			}
		}
	}

	$bounded_integers = array(
		'homepage' => array(
			'feed_count'     => array( 4, 20 ),
			'headline_count' => array( 3, 8 ),
		),
		'articles' => array( 'related_count' => array( 2, 6 ) ),
		'sidebar'  => array(
			'more_topic_count' => array( 2, 6 ),
			'latest_count' => array( 3, 6 ),
			'review_count' => array( 2, 6 ),
			'review_max_age' => array( 1, 10 ),
		),
	);

	foreach ( $bounded_integers as $group => $fields ) {
		foreach ( $fields as $key => $range ) {
			if ( isset( $values[ $group ][ $key ] ) && is_scalar( $values[ $group ][ $key ] ) ) {
				$output[ $group ][ $key ] = min( $range[1], max( $range[0], absint( $values[ $group ][ $key ] ) ) );
			}
		}
	}

	if ( isset( $values['homepage']['headline_category'] ) && is_scalar( $values['homepage']['headline_category'] ) ) {
		$output['homepage']['headline_category'] = absint( $values['homepage']['headline_category'] );
	}

	if ( isset( $values['sidebar']['review_category'] ) && is_scalar( $values['sidebar']['review_category'] ) ) {
		$output['sidebar']['review_category'] = absint( $values['sidebar']['review_category'] );
	}

	if ( isset( $values['articles']['share_destinations'] ) && is_array( $values['articles']['share_destinations'] ) ) {
		$allowed = array( 'x', 'facebook', 'linkedin', 'whatsapp', 'reddit' );
		$chosen  = array();
		foreach ( $values['articles']['share_destinations'] as $destination ) {
			if ( is_scalar( $destination ) ) {
				$chosen[] = sanitize_key( (string) $destination );
			}
		}
		$output['articles']['share_destinations'] = array_values( array_intersect( $allowed, $chosen ) );
	}

	return $output;
}

/**
 * Return the normalized settings once per request.
 *
 * The cache is deliberately request-local. It avoids repeating option reads,
 * default resolution, and normalization while keeping an option update in a
 * later request authoritative.
 *
 * @return array
 */
function techzei_tt5_settings_resolved_values() {
	if ( isset( $GLOBALS['techzei_tt5_settings_resolved_cache'] ) && is_array( $GLOBALS['techzei_tt5_settings_resolved_cache'] ) ) {
		return $GLOBALS['techzei_tt5_settings_resolved_cache'];
	}

	$GLOBALS['techzei_tt5_settings_resolved_cache'] = techzei_tt5_settings_normalize_values( techzei_tt5_settings_stored_values() );

	return $GLOBALS['techzei_tt5_settings_resolved_cache'];
}

/**
 * Invalidate the request-local resolved settings cache.
 *
 * @return void
 */
function techzei_tt5_settings_invalidate_cache() {
	unset( $GLOBALS['techzei_tt5_settings_resolved_cache'] );
}
add_action( 'add_option_' . TECHZEI_TT5_SETTINGS_OPTION, 'techzei_tt5_settings_invalidate_cache' );
add_action( 'update_option_' . TECHZEI_TT5_SETTINGS_OPTION, 'techzei_tt5_settings_invalidate_cache' );
add_action( 'delete_option_' . TECHZEI_TT5_SETTINGS_OPTION, 'techzei_tt5_settings_invalidate_cache' );

/**
 * Resolve settings for frontend and editor consumers.
 *
 * Pass a group name to receive that group's values, or pass a dotted path
 * such as "homepage.feed_count" for one value. With no argument, the full
 * four-group resolved settings array is returned.
 *
 * @param string|null $path Optional group or dotted setting path.
 * @return mixed
 */
function techzei_tt5_get_settings( $path = null ) {
	$settings = techzei_tt5_settings_resolved_values();

	if ( null === $path || '' === $path ) {
		return $settings;
	}
	if ( ! is_scalar( $path ) ) {
		return null;
	}

	$parts = explode( '.', str_replace( '/', '.', (string) $path ) );
	$parts = array_map( 'sanitize_key', $parts );
	$value  = $settings;
	foreach ( $parts as $part ) {
		if ( ! is_array( $value ) || ! array_key_exists( $part, $value ) ) {
			return null;
		}
		$value = $value[ $part ];
	}

	return $value;
}

/**
 * Resolve one setting with an optional fallback.
 *
 * @param string     $group    Settings group.
 * @param string     $key      Setting key.
 * @param mixed|null $fallback Fallback when the setting does not exist.
 * @return mixed
 */
function techzei_tt5_get_setting( $group, $key, $fallback = null ) {
	$value = techzei_tt5_get_settings( sanitize_key( $group ) . '.' . sanitize_key( $key ) );

	return null === $value ? $fallback : $value;
}

/**
 * Whether a value was submitted in a nested settings group.
 *
 * @param array  $input Submitted settings.
 * @param string $group Group name.
 * @param string $key   Setting key.
 * @return bool
 */
function techzei_tt5_settings_has_input( $input, $group, $key ) {
	return isset( $input[ $group ] ) && is_array( $input[ $group ] ) && array_key_exists( $key, $input[ $group ] );
}

/**
 * Whether a settings field is disabled given a resolved settings value.
 *
 * Shared by the field renderer and the sanitize callback so both agree on
 * which fields a browser would have rendered as non-interactive. A disabled
 * checkbox or select is never submitted by the browser (its own hidden
 * fallback, where one exists, is not disabled and would otherwise force the
 * field back to its unchecked state on every save regardless of the stored
 * value), so the sanitize callback uses this to leave such a field's stored
 * value untouched instead of overwriting it from absent input.
 *
 * @param string $key      Setting key.
 * @param array  $settings Resolved settings to evaluate the dependency against.
 * @return bool
 */
function techzei_tt5_settings_field_disabled( $key, $settings ) {
	if ( 'headline_category' === $key ) {
		return 'category' !== $settings['homepage']['headline_source'];
	}
	if ( 'marquee_speed' === $key ) {
		return 'marquee' !== $settings['homepage']['headline_mode'];
	}
	if ( in_array( $key, array( 'share_destinations', 'mobile_share_dock' ), true ) ) {
		return ! $settings['articles']['share_links'];
	}
	if ( in_array( $key, array( 'related_count', 'related_mode' ), true ) ) {
		return ! $settings['articles']['related_stories'];
	}
	if ( 'more_topic_count' === $key ) {
		return ! $settings['sidebar']['more_in_topic'];
	}
	if ( 'latest_count' === $key ) {
		return ! $settings['sidebar']['latest_stories'];
	}
	if ( in_array( $key, array( 'review_category', 'review_count', 'review_max_age' ), true ) ) {
		return ! $settings['sidebar']['reviews'];
	}

	return false;
}

/**
 * Add a settings validation error.
 *
 * @param string $message Error message.
 * @return void
 */
function techzei_tt5_settings_error( $message ) {
	add_settings_error( TECHZEI_TT5_SETTINGS_OPTION, 'techzei_tt5_invalid', $message, 'error' );
}

/**
 * Sanitize and validate the one stored settings structure.
 *
 * @param mixed $input Submitted option value.
 * @return array
 */
function techzei_tt5_settings_sanitize( $input ) {
	techzei_tt5_settings_invalidate_cache();
	$defaults = techzei_tt5_settings_defaults();
	$current  = techzei_tt5_settings_normalize_values( techzei_tt5_settings_stored_values() );
	$input    = is_array( $input ) ? wp_unslash( $input ) : array();
	$output   = array( 'version' => TECHZEI_TT5_SETTINGS_VERSION, 'values' => $current );
	foreach ( array_merge( array( 'publisher', 'excluded_pages' ), techzei_tt5_ads_placements() ) as $key ) {
		if ( ! techzei_tt5_settings_has_input( $input, 'ads', $key ) ) { continue; }
		$raw = is_scalar( $input['ads'][ $key ] ) ? trim( (string) $input['ads'][ $key ] ) : '';
		$value = techzei_tt5_ads_setting_value( $key, $raw );
		if ( '' !== $raw && '' === $value ) {
			techzei_tt5_settings_error( __( 'Invalid ad identifier or excluded page IDs; the previous value was kept.', 'techzei-magazine-theme' ) );
			continue;
		}
		$output['values']['ads'][ $key ] = $value;
	}

	$boolean_fields = array(
		'ads' => array_merge( array( 'enabled', 'placeholder', 'hide_logged_in' ), array_map( static function ( $key ) { return $key . '_enabled'; }, techzei_tt5_ads_placements() ) ),
		'header'   => array( 'sticky_desktop', 'sticky_mobile', 'show_search', 'show_topics' ),
		'homepage' => array( 'show_featured_grid' ),
		'articles' => array( 'automatic_legacy', 'show_reading_time', 'reading_progress', 'breadcrumbs', 'toc', 'author_card', 'share_links', 'mobile_share_dock', 'related_stories' ),
		'sidebar'  => array( 'sticky_modules', 'more_in_topic', 'latest_stories', 'newsletter_slot', 'reviews', 'follow_techzei', 'mobile_discovery' ),
	);

	foreach ( $boolean_fields as $group => $keys ) {
		foreach ( $keys as $key ) {
			if ( ! isset( $input[ $group ] ) || ! is_array( $input[ $group ] ) ) {
				continue;
			}
			// A checkbox rendered disabled (its parent setting was off when this
			// form was loaded) is never submitted by the browser, but its always-on
			// hidden fallback still is. Without this guard that hidden `0` would
			// silently force the field false on every save, discarding whatever an
			// admin previously chose, even though they never touched the control.
			if ( techzei_tt5_settings_field_disabled( $key, $current ) ) {
				continue;
			}
			$output['values'][ $group ][ $key ] = ! empty( $input[ $group ][ $key ] );
		}
	}

	$enum_fields = array(
		'header' => array(
			'logo_alignment' => array( 'left', 'center' ),
		),
		'homepage' => array(
			'headline_mode'   => array( 'hidden', 'static', 'marquee' ),
			'headline_source' => array( 'latest', 'category' ),
			'marquee_speed'   => array( 'slow', 'standard' ),
		),
		'articles' => array(
			'default_layout' => array( 'sidebar', 'no-sidebar' ),
			'related_mode'   => array( 'automatic', 'editorial-first' ),
		),
	);

	foreach ( $enum_fields as $group => $fields ) {
		foreach ( $fields as $key => $allowed ) {
			if ( ! techzei_tt5_settings_has_input( $input, $group, $key ) ) {
				continue;
			}

			$value = is_scalar( $input[ $group ][ $key ] ) ? sanitize_key( (string) $input[ $group ][ $key ] ) : '';
			if ( ! in_array( $value, $allowed, true ) ) {
				techzei_tt5_settings_error(
					sprintf(
						/* translators: 1: setting label, 2: allowed values. */
						__( '%1$s was reset because it is not one of the allowed values: %2$s.', 'techzei-magazine-theme' ),
						ucwords( str_replace( '_', ' ', $key ) ),
						implode( ', ', $allowed )
					)
				);
				continue;
			}
			$output['values'][ $group ][ $key ] = $value;
		}
	}

	$integer_fields = array(
		'homepage' => array(
			'feed_count'     => array( 4, 20 ),
			'headline_count' => array( 3, 8 ),
		),
		'articles' => array( 'related_count' => array( 2, 6 ) ),
		'sidebar'  => array(
			'more_topic_count' => array( 2, 6 ),
			'latest_count' => array( 3, 6 ),
			'review_count' => array( 2, 6 ),
			'review_max_age' => array( 1, 10 ),
		),
	);

	foreach ( $integer_fields as $group => $fields ) {
		foreach ( $fields as $key => $range ) {
			if ( ! techzei_tt5_settings_has_input( $input, $group, $key ) ) {
				continue;
			}

			$raw = $input[ $group ][ $key ];
			if ( ! is_scalar( $raw ) || '' === (string) $raw || ! is_numeric( $raw ) ) {
				techzei_tt5_settings_error(
					sprintf(
						/* translators: %s: setting label. */
						__( '%s must be a number within the permitted range.', 'techzei-magazine-theme' ),
						ucwords( str_replace( '_', ' ', $key ) )
					)
				);
				continue;
			}

			$value = absint( $raw );
			if ( $value < $range[0] || $value > $range[1] ) {
				techzei_tt5_settings_error(
					sprintf(
						/* translators: 1: setting label, 2: minimum, 3: maximum. */
						__( '%1$s must be between %2$d and %3$d. The nearest allowed value was used.', 'techzei-magazine-theme' ),
						ucwords( str_replace( '_', ' ', $key ) ),
						$range[0],
						$range[1]
					)
				);
				$value = min( $range[1], max( $range[0], $value ) );
			}
			$output['values'][ $group ][ $key ] = $value;
		}
	}

	$category_fields = array(
		'homepage' => array( 'headline_category' => true ),
		'sidebar'  => array( 'review_category' => true ),
	);

	foreach ( $category_fields as $group => $fields ) {
		foreach ( $fields as $key => $allow_empty ) {
			if ( ! techzei_tt5_settings_has_input( $input, $group, $key ) ) {
				continue;
			}

			$value = is_scalar( $input[ $group ][ $key ] ) ? absint( $input[ $group ][ $key ] ) : 0;
			$term  = $value ? get_term( $value, 'category' ) : false;
			if ( $value && ( ! $term || is_wp_error( $term ) ) ) {
				techzei_tt5_settings_error(
					sprintf(
						/* translators: %s: setting label. */
						__( '%s must reference an existing WordPress category. Choose another category.', 'techzei-magazine-theme' ),
						ucwords( str_replace( '_', ' ', $key ) )
					)
				);
				$value = 0;
			}
			$output['values'][ $group ][ $key ] = $value;
		}
	}

	if ( 'category' === $output['values']['homepage']['headline_source'] && ! $output['values']['homepage']['headline_category'] ) {
		techzei_tt5_settings_error(
			__( 'Headline source is set to Selected category. Choose an existing category or switch the source back to Latest published posts; the strip will remain omitted until then.', 'techzei-magazine-theme' )
		);
	}

	// The destinations checkboxes are rendered disabled whenever share_links was
	// off when this form was loaded, so submitting the form in the same request
	// that turns share_links back on can never carry a real selection for them
	// (the browser never sent one). Only replace the stored destinations when
	// they were actually editable in the form that produced this submission.
	if ( isset( $input['articles'] ) && is_array( $input['articles'] ) && $output['values']['articles']['share_links']
		&& ! techzei_tt5_settings_field_disabled( 'share_destinations', $current ) ) {
		$allowed = array( 'x', 'facebook', 'linkedin', 'whatsapp', 'reddit' );
		$chosen = isset( $input['articles']['share_destinations'] ) && is_array( $input['articles']['share_destinations'] ) ? $input['articles']['share_destinations'] : array();
		$chosen = array_filter(
			array_map(
				static function ( $destination ) {
					return is_scalar( $destination ) ? sanitize_key( (string) $destination ) : '';
				},
				$chosen
			),
			static function ( $destination ) {
				return '' !== $destination;
			}
		);
		$output['values']['articles']['share_destinations'] = array_values( array_intersect( $allowed, $chosen ) );
	}

	return $output;
}

/**
 * Return existing categories for dependency-aware select fields.
 *
 * @return WP_Term[]
 */
function techzei_tt5_settings_categories() {
	$categories = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	return is_wp_error( $categories ) ? array() : $categories;
}

/**
 * Register the Settings API option and fields.
 *
 * @return void
 */
function techzei_tt5_settings_register() {
	register_setting(
		TECHZEI_TT5_SETTINGS_GROUP,
		TECHZEI_TT5_SETTINGS_OPTION,
		array(
			'type'              => 'array',
			'description'       => __( 'Techzei Magazine Theme behaviour settings.', 'techzei-magazine-theme' ),
			'sanitize_callback' => 'techzei_tt5_settings_sanitize',
			'default'           => techzei_tt5_settings_defaults(),
			'show_in_rest'      => false,
		)
	);

	add_settings_section(
		'techzei_ads',
		__( 'Advertising', 'techzei-magazine-theme' ),
		'techzei_tt5_settings_section',
		TECHZEI_TT5_SETTINGS_PAGE
	);
	add_settings_section(
		'techzei_header',
		__( 'Header', 'techzei-magazine-theme' ),
		'techzei_tt5_settings_section',
		TECHZEI_TT5_SETTINGS_PAGE
	);
	add_settings_section(
		'techzei_homepage',
		__( 'Homepage', 'techzei-magazine-theme' ),
		'techzei_tt5_settings_section',
		TECHZEI_TT5_SETTINGS_PAGE
	);
	add_settings_section(
		'techzei_articles',
		__( 'Articles', 'techzei-magazine-theme' ),
		'techzei_tt5_settings_section',
		TECHZEI_TT5_SETTINGS_PAGE
	);
	add_settings_section(
		'techzei_sidebar',
		__( 'Sidebar', 'techzei-magazine-theme' ),
		'techzei_tt5_settings_section',
		TECHZEI_TT5_SETTINGS_PAGE
	);

	$fields = array(
		'techzei_ads' => array(
			'enabled' => __( 'Enable AdSense', 'techzei-magazine-theme' ),
			'placeholder' => __( 'Placeholder mode', 'techzei-magazine-theme' ),
			'hide_logged_in' => __( 'Hide ads for logged-in users', 'techzei-magazine-theme' ),
			'publisher' => __( 'AdSense publisher ID', 'techzei-magazine-theme' ),
			'nav_banner' => __( 'Below navigation slot ID', 'techzei-magazine-theme' ),
			'below_hero' => __( 'Below hero slot ID', 'techzei-magazine-theme' ),
			'home_sections' => __( 'Between homepage sections slot ID', 'techzei-magazine-theme' ),
			'home_sidebar' => __( 'Homepage discovery sidebar slot ID', 'techzei-magazine-theme' ),
			'home_feed' => __( 'Homepage feed slot ID', 'techzei-magazine-theme' ),
			'article_content' => __( 'Article content slot ID', 'techzei-magazine-theme' ),
			'article_sidebar' => __( 'Article sidebar slot ID', 'techzei-magazine-theme' ),
			'archive_feed' => __( 'Archive feed slot ID', 'techzei-magazine-theme' ),
			'below_article' => __( 'Below article slot ID', 'techzei-magazine-theme' ),
			'excluded_pages' => __( 'Excluded page IDs', 'techzei-magazine-theme' ),
		),
		'techzei_header'   => array(
			'sticky_desktop' => __( 'Sticky header — desktop/tablet', 'techzei-magazine-theme' ),
			'sticky_mobile'  => __( 'Sticky header — mobile', 'techzei-magazine-theme' ),
			'show_search'    => __( 'Header search', 'techzei-magazine-theme' ),
			'show_topics'    => __( 'Topics navigation', 'techzei-magazine-theme' ),
			'logo_alignment' => __( 'Logo alignment', 'techzei-magazine-theme' ),
		),
		'techzei_homepage' => array(
			'show_featured_grid' => __( 'Featured stories grid', 'techzei-magazine-theme' ),
			'feed_count'         => __( 'Stories per feed page', 'techzei-magazine-theme' ),
			'headline_mode'      => __( 'Headline strip', 'techzei-magazine-theme' ),
			'headline_source'    => __( 'Headline source', 'techzei-magazine-theme' ),
			'headline_category'  => __( 'Headline category', 'techzei-magazine-theme' ),
			'headline_count'     => __( 'Headline count', 'techzei-magazine-theme' ),
			'marquee_speed'      => __( 'Marquee speed', 'techzei-magazine-theme' ),
		),
		'techzei_articles' => array(
			'default_layout'     => __( 'Default article layout', 'techzei-magazine-theme' ),
			'automatic_legacy'   => __( 'Automatic legacy styling', 'techzei-magazine-theme' ),
			'show_reading_time'  => __( 'Reading time', 'techzei-magazine-theme' ),
			'reading_progress'   => __( 'Article reading progress', 'techzei-magazine-theme' ),
			'breadcrumbs'        => __( 'Visible breadcrumbs', 'techzei-magazine-theme' ),
			'toc'                => __( 'Table of contents for How Tos and Explainers', 'techzei-magazine-theme' ),
			'author_card'        => __( 'Author profile card', 'techzei-magazine-theme' ),
			'share_links'        => __( 'Share links', 'techzei-magazine-theme' ),
			'mobile_share_dock'  => __( 'Mobile sticky share dock', 'techzei-magazine-theme' ),
			'share_destinations' => __( 'Share destinations', 'techzei-magazine-theme' ),
			'related_stories'    => __( 'Related stories', 'techzei-magazine-theme' ),
			'related_mode'       => __( 'Related story selection', 'techzei-magazine-theme' ),
			'related_count'      => __( 'Related story count', 'techzei-magazine-theme' ),
		),
		'techzei_sidebar' => array(
			'sticky_modules' => __( 'Enable selected sticky sidebar modules', 'techzei-magazine-theme' ),
			'more_in_topic'  => __( 'More in this topic', 'techzei-magazine-theme' ),
			'more_topic_count' => __( 'More in this topic count', 'techzei-magazine-theme' ),
			'latest_stories'   => __( 'Latest stories module', 'techzei-magazine-theme' ),
			'latest_count'     => __( 'Latest story count', 'techzei-magazine-theme' ),
			'newsletter_slot'  => __( 'Newsletter CTA slot', 'techzei-magazine-theme' ),
			'reviews'          => __( 'Reviews module', 'techzei-magazine-theme' ),
			'review_category'  => __( 'Review category', 'techzei-magazine-theme' ),
			'review_count'     => __( 'Review count', 'techzei-magazine-theme' ),
			'review_max_age'   => __( 'Review freshness cap (years)', 'techzei-magazine-theme' ),
			'follow_techzei'   => __( 'Follow Techzei module', 'techzei-magazine-theme' ),
			'mobile_discovery' => __( 'Discovery sidebar on mobile', 'techzei-magazine-theme' ),
		),
	);

	foreach ( techzei_tt5_ads_placements() as $placement ) {
		$fields['techzei_ads'][ $placement . '_enabled' ] = sprintf( __( 'Show placement: %s', 'techzei-magazine-theme' ), $fields['techzei_ads'][ $placement ] );
	}
	foreach ( $fields as $section => $section_fields ) {
		foreach ( $section_fields as $key => $label ) {
			add_settings_field(
				'techzei_' . $key,
				$label,
				'techzei_tt5_settings_field',
				TECHZEI_TT5_SETTINGS_PAGE,
				$section,
				array( 'group' => substr( $section, strlen( 'techzei_' ) ), 'key' => $key )
			);
		}
	}
}
add_action( 'admin_init', 'techzei_tt5_settings_register' );

/**
 * Keep the Settings API save capability aligned with the page capability.
 *
 * @return string
 */
function techzei_tt5_settings_capability() {
	return 'edit_theme_options';
}
add_filter( 'option_page_capability_' . TECHZEI_TT5_SETTINGS_GROUP, 'techzei_tt5_settings_capability' );

/** Add the settings page below Appearance. */
function techzei_tt5_settings_menu() {
	add_theme_page(
		__( 'Techzei Settings', 'techzei-magazine-theme' ),
		__( 'Techzei Settings', 'techzei-magazine-theme' ),
		'edit_theme_options',
		TECHZEI_TT5_SETTINGS_PAGE,
		'techzei_tt5_settings_page'
	);
}
add_action( 'admin_menu', 'techzei_tt5_settings_menu' );

/**
 * Render a section's explanatory copy.
 *
 * @param array $section Section arguments.
 * @return void
 */
function techzei_tt5_settings_section( $section ) {
	$copy = array(
		'techzei_header'   => __( 'Control header behaviour. The Site Editor still owns the logo, menus, and visual header composition.', 'techzei-magazine-theme' ),
		'techzei_homepage' => __( 'Control homepage modules and headline behaviour. Posts marked sticky in WordPress are editorial picks for “More to read” and do not replace the chronological feed. Archive, search, and WordPress Reading settings are not changed here.', 'techzei-magazine-theme' ),
		'techzei_articles' => __( 'Set defaults for recognised Techzei article components. An explicitly selected post template takes precedence.', 'techzei-magazine-theme' ),
		'techzei_sidebar'  => __( 'Control article-sidebar discovery modules. Disabled or empty modules do not create replacement content.', 'techzei-magazine-theme' ),
	);

	if ( isset( $copy[ $section['id'] ] ) ) {
		printf( '<p class="description">%s</p>', esc_html( $copy[ $section['id'] ] ) );
	}
}

/**
 * Return a nested option input name.
 *
 * @param string $group Group name.
 * @param string $key   Setting key.
 * @return string
 */
function techzei_tt5_settings_input_name( $group, $key ) {
	return TECHZEI_TT5_SETTINGS_OPTION . '[' . $group . '][' . $key . ']';
}

/**
 * Render one Settings API field.
 *
 * @param array $args Field arguments.
 * @return void
 */
function techzei_tt5_settings_field( $args ) {
	$group    = $args['group'];
	$key      = $args['key'];
	$settings = techzei_tt5_get_settings();
	$value    = isset( $settings[ $group ][ $key ] ) ? $settings[ $group ][ $key ] : null;
	$name     = techzei_tt5_settings_input_name( $group, $key );

	$descriptions = array(
		'sticky_modules'     => __( 'Selected sidebar groups can stick on desktop and tablet when you add the tz-sticky-sidebar-module class in Advanced settings. Content lists are not sticky by default, and all groups remain in normal flow on mobile.', 'techzei-magazine-theme' ),
		'sticky_desktop'     => __( 'Keep the outer header visible on desktop and tablet screens.', 'techzei-magazine-theme' ),
		'sticky_mobile'      => __( 'Keep the compact header visible below the mobile breakpoint.', 'techzei-magazine-theme' ),
		'show_search'        => __( 'Show the desktop search and mobile search toggle together.', 'techzei-magazine-theme' ),
		'show_topics'        => __( 'Show the secondary Topics navigation; it does not change the primary menu.', 'techzei-magazine-theme' ),
		'logo_alignment'     => __( 'Choose whether the configured Site Logo sits at the left or the visual center of the header. The search control remains on the right.', 'techzei-magazine-theme' ),
		'show_featured_grid' => __( 'Hide the complete lead-and-tile section; those posts return to the main feed.', 'techzei-magazine-theme' ),
		'feed_count'         => __( 'Homepage feed only. This does not change archive or search pagination.', 'techzei-magazine-theme' ),
		'headline_mode'      => __( 'Mobile and reduced-motion readers always receive a static, swipeable list.', 'techzei-magazine-theme' ),
		'headline_source'    => __( 'The label remains editable in the Site Editor and does not imply popularity tracking.', 'techzei-magazine-theme' ),
		'headline_category'  => __( 'Required when Selected category is active. An unavailable category omits the strip until corrected.', 'techzei-magazine-theme' ),
		'headline_count'     => __( 'Visual marquee copies do not count as additional headlines.', 'techzei-magazine-theme' ),
		'marquee_speed'      => __( 'Only applies to desktop marquee mode; readers retain a Pause control.', 'techzei-magazine-theme' ),
		'default_layout'     => __( 'An explicit post template selection wins over this site default.', 'techzei-magazine-theme' ),
		'automatic_legacy'   => __( 'Keeps the established shortcode/date treatment without disabling shortcode support.', 'techzei-magazine-theme' ),
		'show_reading_time'  => __( 'Controls the reading-time item in the article metadata row.', 'techzei-magazine-theme' ),
		'reading_progress'   => __( 'Adds a slim accent progress bar below the sticky header on single articles.', 'techzei-magazine-theme' ),
		'breadcrumbs'        => __( 'Uses Yoast breadcrumbs when Yoast SEO is active; otherwise Techzei provides a visible, non-schema fallback.', 'techzei-magazine-theme' ),
		'toc'                => __( 'Shown only on How To or Explainer posts with at least three H2 or H3 headings.', 'techzei-magazine-theme' ),
		'author_card'        => __( 'The title-area byline remains even when this card is hidden.', 'techzei-magazine-theme' ),
		'share_links'        => __( 'With no destinations selected, the complete share row is omitted.', 'techzei-magazine-theme' ),
		'mobile_share_dock'  => __( 'Keeps WhatsApp first on small-screen article share controls without changing the normal share row.', 'techzei-magazine-theme' ),
		'share_destinations' => __( 'Fixed display order: X, Facebook, LinkedIn, WhatsApp, Reddit. WhatsApp appears first in the mobile dock.', 'techzei-magazine-theme' ),
		'related_stories'    => __( 'Uses shared categories and excludes the current article.', 'techzei-magazine-theme' ),
		'related_mode'       => __( 'Automatic ranks by taxonomy relevance; Editorial-first lets an editorial integration provide an ordered set before automatic results.', 'techzei-magazine-theme' ),
		'related_count'      => __( 'A smaller result set is allowed; unrelated fallback stories are not inserted.', 'techzei-magazine-theme' ),
		'more_in_topic'      => __( 'Matches the primary WordPress category, excludes the current article, and prefers posts with featured images.', 'techzei-magazine-theme' ),
		'more_topic_count'   => __( 'Shown only when the topic module is enabled and related posts are available.', 'techzei-magazine-theme' ),
		'latest_stories'     => __( 'This affects article sidebars only.', 'techzei-magazine-theme' ),
		'latest_count'       => __( 'The current article is excluded.', 'techzei-magazine-theme' ),
		'newsletter_slot'    => __( 'Off by default. Add provider-specific content to the Newsletter CTA template part in the Site Editor only after choosing a provider.', 'techzei-magazine-theme' ),
		'reviews'            => __( 'If no valid review category exists, the module is omitted and a notice explains why.', 'techzei-magazine-theme' ),
		'review_category'    => __( 'Choose an existing category. The default matches the review slug when available.', 'techzei-magazine-theme' ),
		'review_count'       => __( 'A smaller result set is allowed.', 'techzei-magazine-theme' ),
		'review_max_age'     => __( 'Older reviews are not shown in the sidebar, which prevents stale product recommendations.', 'techzei-magazine-theme' ),
		'follow_techzei'     => __( 'Shows compact RSS, X, and YouTube links from the theme without a social SDK.', 'techzei-magazine-theme' ),
		'mobile_discovery'   => __( 'Controls the discovery sidebar on article layouts at mobile widths; it does not alter the Site Editor composition.', 'techzei-magazine-theme' ),
	);

	$disabled = techzei_tt5_settings_field_disabled( $key, $settings );

	if ( ( 'ads' === $group && ( in_array( $key, array( 'enabled', 'placeholder', 'hide_logged_in' ), true ) || ( '_enabled' === substr( $key, -8 ) && in_array( substr( $key, 0, -8 ), techzei_tt5_ads_placements(), true ) ) ) ) || in_array( $key, array( 'sticky_desktop', 'sticky_mobile', 'show_search', 'show_topics', 'show_featured_grid', 'automatic_legacy', 'show_reading_time', 'reading_progress', 'breadcrumbs', 'toc', 'author_card', 'share_links', 'mobile_share_dock', 'related_stories', 'sticky_modules', 'more_in_topic', 'latest_stories', 'newsletter_slot', 'reviews', 'follow_techzei', 'mobile_discovery' ), true ) ) {
		printf( '<input type="hidden" name="%1$s" value="0" />', esc_attr( $name ) );
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s%3$s /> %4$s</label>', esc_attr( $name ), checked( $value, true, false ), disabled( $disabled, true, false ), esc_html__( 'Enabled', 'techzei-magazine-theme' ) );
	} elseif ( 'ads' === $group ) {
		printf( '<input type="text" class="regular-text" name="%s" value="%s" />', esc_attr( $name ), esc_attr( $value ) );
	} elseif ( 'share_destinations' === $key ) {
		$choices = array(
			'x'        => 'X',
			'facebook' => 'Facebook',
			'linkedin' => 'LinkedIn',
			'whatsapp' => 'WhatsApp',
			'reddit'   => 'Reddit',
		);
		foreach ( $choices as $choice => $label ) {
			printf( '<label style="margin-right:1.25em"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s%4$s /> %5$s</label>', esc_attr( $name ), esc_attr( $choice ), checked( in_array( $choice, (array) $value, true ), true, false ), disabled( $disabled, true, false ), esc_html( $label ) );
		}
	} elseif ( in_array( $key, array( 'feed_count', 'headline_count', 'related_count', 'more_topic_count', 'latest_count', 'review_count', 'review_max_age' ), true ) ) {
		$ranges = array(
			'feed_count'     => array( 4, 20 ),
			'headline_count' => array( 3, 8 ),
			'related_count'  => array( 2, 6 ),
			'more_topic_count' => array( 2, 6 ),
			'latest_count'   => array( 3, 6 ),
			'review_count'   => array( 2, 6 ),
			'review_max_age' => array( 1, 10 ),
		);
		printf( '<input class="small-text" type="number" name="%1$s" value="%2$d" min="%3$d" max="%4$d" step="1"%5$s />', esc_attr( $name ), absint( $value ), $ranges[ $key ][0], $ranges[ $key ][1], disabled( $disabled, true, false ) );
	} elseif ( 'logo_alignment' === $key ) {
		techzei_tt5_settings_select( $name, $value, array( 'left' => __( 'Left', 'techzei-magazine-theme' ), 'center' => __( 'Center', 'techzei-magazine-theme' ) ), false );
	} elseif ( 'headline_mode' === $key ) {
		techzei_tt5_settings_select( $name, $value, array( 'hidden' => __( 'Hidden', 'techzei-magazine-theme' ), 'static' => __( 'Static list', 'techzei-magazine-theme' ), 'marquee' => __( 'Desktop marquee', 'techzei-magazine-theme' ) ), false );
	} elseif ( 'headline_source' === $key ) {
		techzei_tt5_settings_select( $name, $value, array( 'latest' => __( 'Latest published posts', 'techzei-magazine-theme' ), 'category' => __( 'Selected category', 'techzei-magazine-theme' ) ), false );
	} elseif ( 'marquee_speed' === $key ) {
		techzei_tt5_settings_select( $name, $value, array( 'slow' => __( 'Slow', 'techzei-magazine-theme' ), 'standard' => __( 'Standard', 'techzei-magazine-theme' ) ), $disabled );
	} elseif ( 'default_layout' === $key ) {
		techzei_tt5_settings_select( $name, $value, array( 'sidebar' => __( 'With sidebar', 'techzei-magazine-theme' ), 'no-sidebar' => __( 'Without sidebar', 'techzei-magazine-theme' ) ), false );
	} elseif ( 'related_mode' === $key ) {
		techzei_tt5_settings_select( $name, $value, array( 'automatic' => __( 'Automatic relevance', 'techzei-magazine-theme' ), 'editorial-first' => __( 'Editorial-first, then automatic', 'techzei-magazine-theme' ) ), $disabled );
	} elseif ( in_array( $key, array( 'headline_category', 'review_category' ), true ) ) {
		$categories = techzei_tt5_settings_categories();
		$options    = array( 0 => __( 'No category selected', 'techzei-magazine-theme' ) );
		foreach ( $categories as $category ) {
			$options[ absint( $category->term_id ) ] = $category->name;
		}
		techzei_tt5_settings_select( $name, absint( $value ), $options, $disabled );
	}

	if ( isset( $descriptions[ $key ] ) ) {
		printf( '<p class="description">%s</p>', esc_html( $descriptions[ $key ] ) );
	}
	if ( $disabled ) {
		printf( '<p class="description">%s</p>', esc_html__( 'This control is disabled because its parent setting is off or uses another mode.', 'techzei-magazine-theme' ) );
	}
}

/**
 * Render a select field.
 *
 * @param string $name     Input name.
 * @param mixed  $selected Selected value.
 * @param array  $options  Options.
 * @param bool   $disabled Whether the field is disabled.
 * @return void
 */
function techzei_tt5_settings_select( $name, $selected, $options, $disabled ) {
	printf( '<select name="%1$s"%2$s>', esc_attr( $name ), disabled( $disabled, true, false ) );
	foreach ( $options as $value => $label ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( (string) $selected, (string) $value, false ), esc_html( $label ) );
	}
	echo '</select>';
}

/**
 * Add a dependency warning for missing selected categories.
 *
 * @param array $settings Resolved settings.
 * @return void
 */
function techzei_tt5_settings_dependency_notices( $settings ) {
	if ( 'category' === $settings['homepage']['headline_source'] ) {
		$category = $settings['homepage']['headline_category'] ? get_term( $settings['homepage']['headline_category'], 'category' ) : false;
		if ( ! $category || is_wp_error( $category ) ) {
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html__( 'The headline strip is set to Selected category, but its category is missing or unavailable. Choose another category; the strip remains omitted until corrected.', 'techzei-magazine-theme' ) );
		}
	}

	if ( $settings['sidebar']['reviews'] ) {
		$category = $settings['sidebar']['review_category'] ? get_term( $settings['sidebar']['review_category'], 'category' ) : false;
		if ( ! $category || is_wp_error( $category ) ) {
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html__( 'The Reviews module is enabled, but no valid review category is selected. Choose a category to show the module; the theme will not substitute all posts.', 'techzei-magazine-theme' ) );
		}
	}
}

/**
 * Build a Site Editor URL without storing a site-specific value.
 *
 * @param string $path Site Editor path.
 * @return string
 */
function techzei_tt5_settings_site_editor_url( $path = '' ) {
	$url = admin_url( 'site-editor.php' );

	return $path ? add_query_arg( 'path', $path, $url ) : $url;
}

/** Render ownership shortcuts to native WordPress screens. */
function techzei_tt5_settings_shortcuts() {
	$links = array(
		array( __( 'Colours, fonts, widths, and spacing', 'techzei-magazine-theme' ), techzei_tt5_settings_site_editor_url( '/styles' ) ),
		array( __( 'Logo, site title, and tagline', 'techzei-magazine-theme' ), techzei_tt5_settings_site_editor_url() ),
		array( __( 'Primary, Topics, and footer navigation', 'techzei-magazine-theme' ), techzei_tt5_settings_site_editor_url( '/navigation' ) ),
		array( __( 'Templates and template parts', 'techzei-magazine-theme' ), techzei_tt5_settings_site_editor_url( '/wp_template' ) ),
		array( __( 'Footer copy, India mark, and builder credit', 'techzei-magazine-theme' ), techzei_tt5_settings_site_editor_url( '/wp_template_part/footer' ) ),
		array( __( 'Per-post article template', 'techzei-magazine-theme' ), admin_url( 'edit.php?post_type=post' ) ),
		array( __( 'Comments and moderation', 'techzei-magazine-theme' ), admin_url( 'options-discussion.php' ) ),
		array( __( 'Reading settings and archive page size', 'techzei-magazine-theme' ), admin_url( 'options-reading.php' ) ),
	);

	echo '<ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static list wrapper.
	foreach ( $links as $link ) {
		printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $link[1] ), esc_html( $link[0] ) );
	}
	echo '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static list wrapper.
	printf( '<p class="description">%s</p>', esc_html__( 'These shortcuts open WordPress-owned screens. Techzei Settings stores no duplicate logo, colour, menu, footer, SEO, comment, or template data.', 'techzei-magazine-theme' ) );
}

/**
 * Return saved Site Editor customizations for the active theme.
 *
 * Core marks database-backed block templates with a custom source. Only those
 * entries are shown here; theme-file templates are not mislabelled as saved
 * customizations.
 *
 * @param string $template_type Block template post type.
 * @return array|null Null when the core block-template API is unavailable.
 */
function techzei_tt5_settings_saved_customizations( $template_type ) {
	$template_types = array( 'wp_template', 'wp_template_part' );
	$template_type  = sanitize_key( $template_type );

	if ( ! in_array( $template_type, $template_types, true ) || ! function_exists( 'get_block_templates' ) ) {
		return null;
	}

	$templates = get_block_templates(
		array( 'theme' => get_stylesheet() ),
		$template_type
	);
	$customizations = array();

	if ( ! is_array( $templates ) ) {
		return $customizations;
	}

	foreach ( $templates as $template ) {
		if ( ! is_object( $template ) ) {
			continue;
		}

		$is_custom = ! empty( $template->is_custom )
			|| ( isset( $template->source ) && 'custom' === $template->source )
			|| ( isset( $template->origin ) && 'custom' === $template->origin );
		if ( ! $is_custom ) {
			continue;
		}

		$slug = isset( $template->slug ) ? sanitize_key( $template->slug ) : '';
		if ( '' === $slug ) {
			continue;
		}

		$customizations[] = $template;
	}

	return $customizations;
}

/**
 * Build an inspect link for a saved Site Editor template.
 *
 * @param string           $template_type Block template post type.
 * @param WP_Block_Template $template      Block template object.
 * @return string
 */
function techzei_tt5_settings_customization_url( $template_type, $template ) {
	$template_types = array( 'wp_template', 'wp_template_part' );
	$template_type  = sanitize_key( $template_type );
	$theme_slug     = isset( $template->theme ) ? sanitize_key( $template->theme ) : sanitize_key( get_stylesheet() );
	$template_slug  = isset( $template->slug ) ? sanitize_key( $template->slug ) : '';

	if ( ! in_array( $template_type, $template_types, true ) || '' === $theme_slug || '' === $template_slug ) {
		return techzei_tt5_settings_site_editor_url();
	}

	return techzei_tt5_settings_site_editor_url( '/' . $template_type . '/' . $theme_slug . '//' . $template_slug );
}

/** Render read-only theme and Site Editor customization diagnostics. */
function techzei_tt5_settings_diagnostics() {
	$theme  = wp_get_theme();
	$parent = $theme->parent();
	?>
	<p>
		<?php
		printf(
			/* translators: 1: active theme name, 2: theme version, 3: parent theme name, 4: parent version. */
			esc_html__( 'Active theme: %1$s %2$s · Parent: %3$s %4$s', 'techzei-magazine-theme' ),
			esc_html( $theme->get( 'Name' ) ),
			esc_html( $theme->get( 'Version' ) ),
			esc_html( $parent ? $parent->get( 'Name' ) : __( 'Not detected', 'techzei-magazine-theme' ) ),
			esc_html( $parent ? $parent->get( 'Version' ) : '—' )
		);
		?>
	</p>
	<p class="description"><?php echo esc_html__( 'The checks below are read-only. They inspect the active theme’s registered block templates and template parts; they never clear or rewrite Site Editor customizations.', 'techzei-magazine-theme' ); ?></p>
	<?php
	$types = array(
		'wp_template'      => __( 'Saved templates', 'techzei-magazine-theme' ),
		'wp_template_part' => __( 'Saved template parts', 'techzei-magazine-theme' ),
	);

	foreach ( $types as $type => $label ) {
		$customizations = techzei_tt5_settings_saved_customizations( $type );
		echo '<h3>' . esc_html( $label ) . '</h3>';

		if ( null === $customizations ) {
			printf( '<p class="description">%s</p>', esc_html__( 'The WordPress block-template inspection API is unavailable.', 'techzei-magazine-theme' ) );
			continue;
		}

		if ( empty( $customizations ) ) {
			printf( '<p class="description">%s</p>', esc_html__( 'No saved customizations detected for the active theme.', 'techzei-magazine-theme' ) );
			continue;
		}

		echo '<ul>';
		foreach ( $customizations as $template ) {
			$title = isset( $template->title ) && is_scalar( $template->title ) ? (string) $template->title : '';
			$slug  = isset( $template->slug ) ? sanitize_key( $template->slug ) : '';
			$title = '' !== trim( wp_strip_all_tags( $title ) ) ? wp_strip_all_tags( $title ) : $slug;
			printf(
				'<li>%1$s <a href="%2$s">%3$s</a></li>',
				esc_html( $title ),
				esc_url( techzei_tt5_settings_customization_url( $type, $template ) ),
				esc_html__( 'Inspect in Site Editor', 'techzei-magazine-theme' )
			);
		}
		echo '</ul>';
	}
}

/**
 * Render Appearance > Techzei Settings.
 *
 * @return void
 */
function techzei_tt5_settings_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage Techzei settings.', 'techzei-magazine-theme' ), 403 );
	}

	$settings = techzei_tt5_get_settings();
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'Techzei Settings', 'techzei-magazine-theme' ); ?></h1>
		<p><?php echo esc_html__( 'Theme behaviour defaults for Techzei Magazine Theme. Use the Site Editor for visual styles, branding, menus, footer content, and template composition.', 'techzei-magazine-theme' ); ?></p>
		<?php
		if ( isset( $_GET['settings-reset'] ) && '1' === $_GET['settings-reset'] ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html__( 'Techzei settings were restored to their defaults. Site Editor customisations and content were not changed.', 'techzei-magazine-theme' ) );
		}
		techzei_tt5_settings_dependency_notices( $settings );
		settings_errors( TECHZEI_TT5_SETTINGS_OPTION );
		?>
		<form action="options.php" method="post">
			<?php
			settings_fields( TECHZEI_TT5_SETTINGS_GROUP );
			do_settings_sections( TECHZEI_TT5_SETTINGS_PAGE );
			submit_button( __( 'Save changes', 'techzei-magazine-theme' ) );
			?>
		</form>

		<hr />
		<h2><?php echo esc_html__( 'WordPress editor ownership', 'techzei-magazine-theme' ); ?></h2>
		<?php techzei_tt5_settings_shortcuts(); ?>

		<hr />
		<h2><?php echo esc_html__( 'Restore Techzei defaults', 'techzei-magazine-theme' ); ?></h2>
		<p><?php echo esc_html__( 'This removes only the Techzei settings option. It does not reset templates, template parts, Global Styles, menus, posts, media, comments, Yoast, or any other plugin settings.', 'techzei-magazine-theme' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" onsubmit="return window.confirm('<?php echo esc_js( __( 'Restore only Techzei settings to their defaults?', 'techzei-magazine-theme' ) ); ?>');">
			<input type="hidden" name="action" value="techzei_tt5_restore_defaults" />
			<?php wp_nonce_field( 'techzei_tt5_restore_defaults' ); ?>
			<?php submit_button( __( 'Restore Techzei defaults', 'techzei-magazine-theme' ), 'secondary', 'submit', false ); ?>
		</form>

		<hr />
		<h2><?php echo esc_html__( 'Read-only diagnostics', 'techzei-magazine-theme' ); ?></h2>
		<?php techzei_tt5_settings_diagnostics(); ?>
		<p><a href="<?php echo esc_url( 'https://github.com/Techzei/techzei-magazine-theme' ); ?>"><?php echo esc_html__( 'Open theme documentation', 'techzei-magazine-theme' ); ?></a></p>
	</div>
	<?php
}

/**
 * Handle the scoped default reset action.
 *
 * @return void
 */
function techzei_tt5_restore_defaults() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to restore Techzei settings.', 'techzei-magazine-theme' ), 403 );
	}

	check_admin_referer( 'techzei_tt5_restore_defaults' );
	delete_option( TECHZEI_TT5_SETTINGS_OPTION );

	$url = add_query_arg(
		array(
			'page'            => TECHZEI_TT5_SETTINGS_PAGE,
			'settings-reset'  => '1',
		),
		admin_url( 'themes.php' )
	);
	wp_safe_redirect( $url );
	exit;
}
add_action( 'admin_post_techzei_tt5_restore_defaults', 'techzei_tt5_restore_defaults' );

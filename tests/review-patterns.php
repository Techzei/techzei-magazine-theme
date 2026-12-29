<?php
/**
 * Static guardrails for the editable review and buying-guide patterns.
 * Run with: php tests/review-patterns.php
 *
 * These check template structure, not editor-entered values or visual styling.
 *
 * @package Techzei_TT5
 */

$pattern_dir = dirname( __DIR__ ) . '/patterns/';
$failures    = array();
$patterns    = array();

foreach ( array( 'review-verdict.php', 'review-pros-cons.php', 'price-guide.php' ) as $file ) {
	$source = file_get_contents( $pattern_dir . $file );
	if ( false === $source ) {
		$failures[] = "Cannot read {$file}.";
		continue;
	}
	$patterns[ $file ] = $source;
	if ( preg_match( '~(?:\b\d+(?:\.\d+)?\s*)?/\s*5\b|\bout\s+of\s+5\b~i', $source ) ) {
		$failures[] = "{$file}: five-point scores are not allowed.";
	}
}

if ( isset( $patterns['review-verdict.php'] ) ) {
	$verdict = $patterns['review-verdict.php'];
	foreach ( array( 'tz-review-verdict-summary', 'tz-review-verdict-score', 'Buy it if:', 'Skip it if:' ) as $marker ) {
		if ( false === strpos( $verdict, $marker ) ) {
			$failures[] = "Verdict missing {$marker}.";
		}
	}
	if ( 1 !== preg_match_all( '~<p\b[^>]*class="[^"]*\btz-review-verdict-score\b[^\"]*"[^>]*>[\s\S]*?</p>~i', $verdict, $scores ) ||
		! preg_match( '~<span\b[^>]*>(?:(?!</span>)[\s\S])*?/\s*10\b\s*</span>~i', $scores[0][0] ) ||
		1 !== preg_match_all( '~/\s*10\b~', $verdict ) ) {
		$failures[] = 'Verdict must contain one score span with a /10 scale.';
	}
}

if ( isset( $patterns['review-pros-cons.php'] ) ) {
	$pros_cons = $patterns['review-pros-cons.php'];
	foreach ( array( 'tz-review-pros-cons', 'tz-review-pros', 'tz-review-cons' ) as $class ) {
		if ( ! preg_match( '~<div\b[^>]*class="[^"]*\b' . preg_quote( $class, '~' ) . '(?:\s|")[^>]*>~', $pros_cons ) ) {
			$failures[] = "Pros/cons pattern missing separate {$class} group.";
		}
	}
}

if ( isset( $patterns['price-guide.php'] ) ) {
	$price = $patterns['price-guide.php'];
	foreach ( array( 'Add product name', 'tz-price-guide-price', 'price', 'retailer', 'tz-price-guide-date', 'Price checked on:', 'tz-price-guide-disclosure', 'commission' ) as $marker ) {
		if ( false === stripos( $price, $marker ) ) {
			$failures[] = "Price guide missing {$marker}.";
		}
	}
	// Date and disclosure must be visible paragraph content, not just metadata.
	foreach ( array( 'tz-price-guide-date' => 'Price checked on:', 'tz-price-guide-disclosure' => 'commission' ) as $class => $label ) {
		if ( ! preg_match( '~<p\b[^>]*class="' . preg_quote( $class, '~' ) . '"[^>]*>(?:(?!</p>)[\s\S])*?' . preg_quote( $label, '~' ) . '(?:(?!</p>)[\s\S])*?</p>~i', $price ) ) {
			$failures[] = "Price guide must show {$label} in its own paragraph.";
		}
	}
}

if ( $failures ) {
	foreach ( $failures as $failure ) {
		fwrite( STDERR, "FAIL: {$failure}\n" );
	}
	exit( 1 );
}

fwrite( STDOUT, "Review pattern static checks passed.\n" );

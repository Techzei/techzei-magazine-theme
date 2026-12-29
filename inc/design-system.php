<?php
/** Register the reusable editorial card block. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function techzei_tt5_register_design_system() {
	register_block_type( get_theme_file_path( 'blocks/editorial-card' ) );
}
add_action( 'init', 'techzei_tt5_register_design_system' );

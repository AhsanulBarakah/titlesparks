<?php
/**
 * The fixed icon size a stage may store.
 *
 * A stage's own size is what every stage without a size table is drawn at, and
 * it reached the database through `sanitize_css_size()` alone — so `9999px` was
 * a valid icon, on the post and in the editor. The ceiling here is the one the
 * size bands already had (`MAX_SIZING_ICON`, 512), said in each unit the field
 * offers, and it has to leave two things alone: an empty size, which means "use
 * the library asset's size", and every size that already fit.
 *
 * Nothing is written: these are pure functions over the validator.
 *
 * @package Title_Sparks
 */

defined( 'ABSPATH' ) || exit;

use Title_Sparks\Security;

/**
 * Run the assertions.
 *
 * @return void
 */
function titlesparks_test_stage_size_cap() {
	$assert = static function ( $condition, $message ) {
		if ( ! $condition ) {
			throw new RuntimeException( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test assertion message.
		}
	};

	// Empty stays empty: it is how a stage inherits the asset's size, and a
	// default here would resize every stage that never chose one.
	$assert( '' === Security::stage_size( '' ), 'An empty stage size must stay empty.' );
	$assert( '' === Security::stage_size( null ), 'A missing stage size must stay empty.' );
	$assert( '' === Security::stage_size( 'not a size' ), 'A non-size must become empty.' );
	$assert( '' === Security::stage_size( '20px;color:red' ), 'An injection attempt must become empty.' );

	// Every size that already fit is untouched, decimals included.
	$assert( '24px' === Security::stage_size( '24px' ), 'A readable pixel size must be kept as typed.' );
	$assert( '512px' === Security::stage_size( '512px' ), 'The ceiling itself must be kept.' );
	$assert( '1.5em' === Security::stage_size( '1.5em' ), 'A decimal em size must be kept as typed.' );

	// Over the ceiling is capped, not dropped, and the unit is preserved.
	$assert( '512px' === Security::stage_size( '9999px' ), 'A pixel size past the ceiling must be capped at 512px.' );
	$assert( '32em' === Security::stage_size( '9999em' ), 'An em size past the ceiling must be capped at 32em.' );
	$assert( '32rem' === Security::stage_size( '64rem' ), 'A rem size past the ceiling must be capped at 32rem.' );
	$assert( '100%' === Security::stage_size( '250%' ), 'A percentage past the ceiling must be capped at 100%.' );
	$assert( '50vw' === Security::stage_size( '90vw' ), 'A viewport width past the ceiling must be capped at 50vw.' );
	$assert( '50vh' === Security::stage_size( '90vh' ), 'A viewport height past the ceiling must be capped at 50vh.' );

	// The stage validator is where a request actually lands.
	$stage = Security::stage( array( 'size' => '9999px' ) );
	$assert( '512px' === $stage['size'], 'Security::stage() must store the capped size.' );

	$stage = Security::stage( array() );
	$assert( '' === $stage['size'], 'Security::stage() must keep an unset size empty.' );

	// A valid size reaches the renderer exactly as it did before.
	$assert( '24px' === Security::icon_size( '24px', '20px' ), 'A stage size must still win over the asset size.' );
	$assert( '24px' === Security::icon_size( '', '24px' ), 'An empty stage size must still inherit the asset size.' );
	$assert( '20px' === Security::icon_size( '', '' ), 'A stage and asset with no size must still fall back to 20px.' );
	$assert( '512px' === Security::icon_size( '9999px', '20px' ), 'An oversized stage size must reach the renderer capped.' );
}

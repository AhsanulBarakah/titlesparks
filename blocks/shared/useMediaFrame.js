/**
 * Native WordPress media uploader hook.
 *
 * Wraps the core `wp.media` frame (the same modal the Media Library uses) so a
 * component can open it, let an administrator upload or choose one or more
 * images, and receive the chosen attachments. Nothing is uploaded to our own
 * endpoints: WordPress stores the file as an attachment, and we only persist a
 * reference to it, which keeps the plugin free of custom upload handling.
 *
 * `wp.media` arrives the way every other admin asset does: the settings screen
 * calls `wp_enqueue_media()`, so the scripts, the styles and the modal's
 * templates are part of the page before this ever runs. A screen that did not
 * enqueue them has no uploader to open, so `onError` is invoked instead of
 * throwing and the caller can say so.
 */

import { useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Read the core media factory.
 *
 * @return {Function|null} `wp.media`, or null when it is not loaded.
 */
export const getMedia = () =>
	( typeof window !== 'undefined' &&
		window.wp &&
		typeof window.wp.media === 'function' &&
		window.wp.media ) ||
	null;

/**
 * Pick a sensible preview URL from an attachment.
 *
 * @param {Object} attachment Attachment JSON.
 * @return {string} URL to draw the attachment with.
 */
const previewUrl = ( attachment ) => {
	if (
		attachment.sizes &&
		attachment.sizes.medium &&
		attachment.sizes.medium.url
	) {
		return attachment.sizes.medium.url;
	}

	return attachment.url || '';
};

/**
 * Open the media frame.
 *
 * @param {Object}   options
 * @param {Function} options.onSelect Receives an array of picked attachments.
 * @return {boolean} Whether the frame was opened.
 */
const openFrame = ( { onSelect } ) => {
	const media = getMedia();

	if ( ! media ) {
		return false;
	}

	const frame = media( {
		title: __( 'Add an icon or GIF', 'titlesparks' ),
		button: { text: __( 'Add to library', 'titlesparks' ) },
		library: { type: [ 'image' ] },
		multiple: true,
	} );

	frame.on( 'select', () => {
		const selection = frame.state().get( 'selection' );

		if ( ! selection ) {
			return;
		}

		const attachments = selection.toJSON().map( ( attachment ) => ( {
			id: attachment.id,
			url: attachment.url || '',
			preview: previewUrl( attachment ),
			label: attachment.title || attachment.filename || '',
			filename: attachment.filename || '',
			mime: attachment.mime || '',
			alt: attachment.alt || '',
		} ) );

		if ( attachments.length ) {
			onSelect( attachments );
		}
	} );

	frame.open();

	return true;
};

/**
 * Create a callback that opens the media modal.
 *
 * @param {Object}   options
 * @param {Function} options.onSelect Receives an array of picked attachments.
 * @param {Function} options.onError  Called when the modal is unavailable.
 * @return {Function} Open handler.
 */
export const useMediaFrame = ( { onSelect, onError } ) =>
	useCallback( () => {
		if ( openFrame( { onSelect } ) ) {
			return;
		}

		if ( typeof onError === 'function' ) {
			onError();
		}
	}, [ onSelect, onError ] );

export default useMediaFrame;

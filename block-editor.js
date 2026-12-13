/**
 * Botón "Duplicar" en el editor de bloques (panel de estado/visibilidad).
 * Reutiliza el modal de script.js: cualquier enlace .ao-duplicate-post-link lo abre.
 */
( function ( wp, config ) {
	var el = wp.element.createElement;
	var registerPlugin = wp.plugins.registerPlugin;
	var PluginPostStatusInfo = ( wp.editor && wp.editor.PluginPostStatusInfo ) || ( wp.editPost && wp.editPost.PluginPostStatusInfo );
	var useSelect = wp.data.useSelect;

	if ( ! PluginPostStatusInfo || ! config ) { return; }

	function DuplicateButton() {
		var postId = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostId();
		}, [] );
		if ( ! postId ) { return null; }

		var href = config.ajax_url +
			'?action=show_ao-duplicate-post_modal&id=' + encodeURIComponent( postId ) +
			'&nonce=' + encodeURIComponent( config.nonce );

		return el( PluginPostStatusInfo, { className: 'ao-duplicate-post-section' },
			el( 'a', {
				href: href,
				className: 'components-button is-secondary ao-duplicate-post-link'
			}, config.label )
		);
	}

	registerPlugin( 'ao-duplicate-post', { render: DuplicateButton } );
} )( window.wp, window.aoDuplicatePost );

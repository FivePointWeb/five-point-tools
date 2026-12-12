/* Five Point Tools: Site Info blocks (editor). No build step: plain JS using WordPress globals. */
( function ( wp, cfg ) {
	if ( ! wp || ! cfg ) {
		return;
	}
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	var byName = {};
	cfg.fields.forEach( function ( f ) {
		byName[ f.name ] = f;
	} );

	var variations = cfg.fields.map( function ( f, i ) {
		return {
			name: f.name,
			title: f.title,
			description: 'Shows the ' + f.title.toLowerCase() + ' from Five Point Tools → Site Info.',
			icon: f.icon,
			keywords: f.keywords,
			attributes: { field: f.name },
			scope: [ 'inserter', 'transform' ],
			isDefault: i === 0,
			isActive: [ 'field' ],
		};
	} );

	wp.blocks.registerBlockType( 'fpt/site-info', {
		apiVersion: 3,
		title: 'Site Info',
		description: 'Shows a value from Five Point Tools → Site Info. Edit the value there and every block updates.',
		category: 'five-point-tools',
		icon: 'id-alt',
		attributes: {
			field: { type: 'string', default: 'fp_phone' },
			n: { type: 'number', default: 1 },
			show: { type: 'string', default: 'number' },
		},
		supports: {
			html: false,
			align: false,
			color: { text: true, link: true, background: false },
			typography: { fontSize: true, lineHeight: true, textAlign: true },
			spacing: { margin: true, padding: false },
		},
		variations: variations,

		edit: function ( props ) {
			var field = props.attributes.field;
			var n = props.attributes.n || 1;
			var show = props.attributes.show || 'number';
			var statOptions = ( cfg.stats || [] ).map( function ( s ) {
				return { label: s.label, value: String( s.value ) };
			} );
			if ( ! statOptions.length ) {
				statOptions = [ { label: 'No stats yet. Add them in Site Info.', value: '1' } ];
			}
			var blockProps = be.useBlockProps();
			var options = cfg.fields.map( function ( f ) {
				return { label: f.title, value: f.name };
			} );

			return el(
				Fragment,
				null,
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: 'Site Info', initialOpen: true },
						el( c.SelectControl, {
							label: 'Show',
							value: field,
							options: options,
							onChange: function ( v ) {
								props.setAttributes( { field: v } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						'fp_stat' === field
							? el( c.SelectControl, {
									label: 'Which stat',
									value: String( n ),
									options: statOptions,
									onChange: function ( v ) {
										props.setAttributes( { n: parseInt( v, 10 ) || 1 } );
									},
									__nextHasNoMarginBottom: true,
							  } )
							: null,
						'fp_stat' === field
							? el( c.SelectControl, {
									label: 'Show',
									value: show,
									options: [
										{ label: 'Number', value: 'number' },
										{ label: 'Label', value: 'label' },
									],
									onChange: function ( v ) {
										props.setAttributes( { show: v } );
									},
									__nextHasNoMarginBottom: true,
							  } )
							: null,
						el(
							'p',
							{ style: { marginTop: '12px' } },
							'The value comes from Five Point Tools → Site Info, so it stays the same everywhere it is used.'
						),
						cfg.canEdit
							? el(
									c.ExternalLink,
									{ href: cfg.siteInfoUrl },
									'Edit Site Info'
							  )
							: null
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'fpt/site-info',
						attributes: { field: field, n: n, show: show },
						skipBlockSupportAttributes: true,
						EmptyResponsePlaceholder: function () {
							return el( 'span', { style: { opacity: 0.7 } }, ( byName[ field ] ? byName[ field ].title : 'Site Info' ) + ': nothing to show.' );
						},
					} )
				)
			);
		},

		save: function () {
			return null; // Rendered on the server so it always shows the current Site Info.
		},
	} );
} )( window.wp, window.fptBlocks );

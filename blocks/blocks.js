/* Accessible Restaurant Menus: block editor blocks. Plain JavaScript, rendered on the server. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var SSR = wp.serverSideRender;
	var be = wp.blockEditor;
	var c = wp.components;
	var data = window.armenusBlocks || { menus: [], newMenu: '' };
	var domain = 'accessible-restaurant-menus';

	// A location picker, shown only once Hours & details has more than one location.
	function locationControl( props, label, help, all ) {
		var locs = data.locations || [];
		if ( locs.length < 2 ) {
			return null;
		}
		if ( all ) {
			// Menu links: '' lists every menu, so the main location is named "main".
			locs = [ { value: '', label: __( 'All locations', domain ) } ].concat( locs.map( function ( l ) {
				return { value: l.value || 'main', label: l.label };
			} ) );
		}
		return el( c.SelectControl, {
			label: label,
			help: help,
			value: props.attributes.location,
			options: locs,
			onChange: function ( v ) { props.setAttributes( { location: v } ); }
		} );
	}

	function preview( name, attrs, empty ) {
		return el( SSR, {
			block: name,
			attributes: attrs,
			EmptyResponsePlaceholder: function () {
				return el( c.Placeholder, { label: empty } );
			}
		} );
	}

	wp.blocks.registerBlockType( 'armenus/menu', {
		apiVersion: 3,
		title: __( 'Restaurant menu', domain ),
		description: __( 'One menu: sections, dishes, prices and dietary tags.', domain ),
		icon: 'food',
		category: 'widgets',
		keywords: [ __( 'menu', domain ), __( 'food', domain ), __( 'restaurant', domain ) ],
		edit: function ( props ) {
			var a = props.attributes;
			var options = [ { value: '', label: __( 'Choose a menu', domain ) } ].concat( data.menus );
			var picker = el( c.SelectControl, {
				label: __( 'Menu', domain ),
				value: a.menu,
				options: options,
				onChange: function ( v ) { props.setAttributes( { menu: v } ); }
			} );
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Menu', domain ) },
						picker,
						el( c.SelectControl, {
							label: __( 'Section heading level', domain ),
							help: __( 'Pick the level below the page\'s own heading.', domain ),
							value: String( a.heading ),
							options: [ 2, 3, 4, 5 ].map( function ( n ) { return { value: String( n ), label: 'H' + n }; } ),
							onChange: function ( v ) { props.setAttributes( { heading: parseInt( v, 10 ) } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show the menu\'s name as a heading', domain ),
							checked: a.showTitle,
							onChange: function ( v ) { props.setAttributes( { showTitle: v } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show dish photos', domain ),
							checked: a.showImages,
							onChange: function ( v ) { props.setAttributes( { showImages: v } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show a "Print this menu" link', domain ),
							help: __( 'Opens a plain printable page with your hours and address.', domain ),
							checked: a.showPrint,
							onChange: function ( v ) { props.setAttributes( { showPrint: v } ); }
						} )
					)
				),
				a.menu
					? preview( 'armenus/menu', a, __( 'This menu has nothing to show yet.', domain ) )
					: el( c.Placeholder, { icon: 'food', label: __( 'Restaurant menu', domain ) },
						data.menus.length
							? picker
							: el( 'p', null, __( 'No menus yet. Add one under Menus in the admin sidebar.', domain ) ) )
			);
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'armenus/featured', {
		apiVersion: 3,
		title: __( 'Featured dishes', domain ),
		description: __( 'The dishes marked Featured on your menus, with their photos.', domain ),
		icon: 'star-filled',
		category: 'widgets',
		keywords: [ __( 'menu', domain ), __( 'food', domain ), __( 'specials', domain ) ],
		edit: function ( props ) {
			var a = props.attributes;
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Featured dishes', domain ) },
						el( c.SelectControl, {
							label: __( 'From', domain ),
							value: a.menu,
							options: [ { value: '', label: __( 'All menus', domain ) } ].concat( data.menus ),
							onChange: function ( v ) { props.setAttributes( { menu: v } ); }
						} ),
						el( c.RangeControl, {
							label: __( 'Most dishes to show', domain ),
							value: a.limit, min: 1, max: 24,
							onChange: function ( v ) { props.setAttributes( { limit: v || 6 } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show dish photos', domain ),
							checked: a.showImages,
							onChange: function ( v ) { props.setAttributes( { showImages: v } ); }
						} )
					)
				),
				preview( 'armenus/featured', a, __( 'No featured dishes yet: tick Featured on a dish in Menus.', domain ) )
			);
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'armenus/menu-links', {
		apiVersion: 3,
		title: __( 'Menu links', domain ),
		description: __( 'Links to every menu that has a page, with the current one marked.', domain ),
		icon: 'menu',
		category: 'widgets',
		edit: function ( props ) {
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Menu links', domain ) },
						el( c.TextControl, {
							label: __( 'Name for screen readers', domain ),
							help: __( 'Leave empty for "Menus".', domain ),
							value: props.attributes.label,
							onChange: function ( v ) { props.setAttributes( { label: v } ); }
						} ),
						locationControl( props, __( 'Location', domain ), __( 'List only one location\'s menus.', domain ), true )
					)
				),
				preview( 'armenus/menu-links', props.attributes, __( 'Menu links appear once menus are linked to their pages (the Menu page box on each menu).', domain ) )
			);
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'armenus/legend', {
		apiVersion: 3,
		title: __( 'Dietary legend', domain ),
		description: __( 'What the dietary tags on the menus mean.', domain ),
		icon: 'info-outline',
		category: 'widgets',
		edit: function () {
			return el( 'div', be.useBlockProps(), preview( 'armenus/legend', {}, __( 'Dietary legend', domain ) ) );
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'armenus/hours', {
		apiVersion: 3,
		title: __( 'Opening hours', domain ),
		description: __( 'The hours from Menus › Hours & details.', domain ),
		icon: 'clock',
		category: 'widgets',
		edit: function ( props ) {
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Opening hours', domain ) },
						el( c.ToggleControl, {
							label: __( 'Show the note under the hours', domain ),
							checked: props.attributes.showNote,
							onChange: function ( v ) { props.setAttributes( { showNote: v } ); }
						} ),
						locationControl( props, __( 'Location', domain ) )
					)
				),
				preview( 'armenus/hours', props.attributes, __( 'Add the hours under Menus › Hours & details.', domain ) )
			);
		},
		save: function () { return null; }
	} );
}( window.wp ) );

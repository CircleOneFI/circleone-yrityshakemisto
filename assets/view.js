/**
 * Makes the server's HTML of the directory interactive: tabs, the service
 * tree, and search, sorting, column choice and paging of the table. Every
 * block on the page is handled on its own.
 */
( function () {
	'use strict';

	const collator = new Intl.Collator( document.documentElement.lang || 'fi', {
		numeric: true,
		sensitivity: 'base',
	} );
	let lastId = 0;

	function make( tag, attributes = {}, text = '' ) {
		const element = document.createElement( tag );
		Object.entries( attributes ).forEach( ( [ name, value ] ) => element.setAttribute( name, value ) );
		element.textContent = text;
		return element;
	}

	function withId( element ) {
		element.id = element.id || `yrityshakemisto-osa-${ ++lastId }`;
		return element.id;
	}

	/** Changes a live region only when its text changes, so nothing is read twice. */
	function say( element, text ) {
		if ( element.textContent !== text ) {
			element.textContent = text;
		}
	}

	function amount( strings, count ) {
		return count === 1 ? strings.one : strings.many.replace( '%d', count );
	}

	/* ------------------------------------------------------------ tabs */

	function addTabs( root, strings ) {
		const panels = [ ...root.querySelectorAll( ':scope > [data-panel]' ) ];
		if ( panels.length < 2 ) {
			return;
		}
		const list = make( 'div', { role: 'tablist', class: 'yrityshakemisto__tabs', 'aria-label': strings.tabs } );
		const tabs = panels.map( ( panel ) => {
			const tab = make( 'button', { type: 'button', role: 'tab', 'aria-controls': withId( panel ) }, panel.querySelector( 'h2' ).textContent );
			panel.setAttribute( 'role', 'tabpanel' );
			panel.setAttribute( 'aria-labelledby', withId( tab ) );
			list.append( tab );
			return tab;
		} );

		function select( index ) {
			tabs.forEach( ( tab, i ) => {
				tab.setAttribute( 'aria-selected', String( i === index ) );
				tab.tabIndex = i === index ? 0 : -1;
				panels[ i ].hidden = i !== index;
			} );
		}

		tabs.forEach( ( tab, index ) => {
			tab.addEventListener( 'click', () => select( index ) );
			tab.addEventListener( 'keydown', ( event ) => {
				const to = {
					ArrowRight: ( index + 1 ) % tabs.length,
					ArrowLeft: ( index - 1 + tabs.length ) % tabs.length,
					Home: 0,
					End: tabs.length - 1,
				}[ event.key ];
				if ( to !== undefined ) {
					event.preventDefault();
					select( to );
					tabs[ to ].focus();
				}
			} );
		} );
		root.prepend( list );
		select( 0 );
	}

	/* ------------------------------------------------------------ service search */

	function addServiceSearch( panel, strings ) {
		const tree = panel.querySelector( '.yrityshakemisto__tree' );
		if ( ! tree ) {
			return;
		}
		const items = [ ...tree.querySelectorAll( 'li' ) ];
		const cards = [ ...panel.querySelectorAll( '[data-services]' ) ].map( ( card ) => ( {
			card,
			services: card.dataset.services.split( ' ' ),
		} ) );
		const title = panel.querySelector( '[data-listing-title]' );
		const status = panel.querySelector( '[data-listing-status]' );
		const nameOf = ( item ) => item.querySelector( '.yrityshakemisto__service' ).textContent;
		const parentOf = ( item ) => item.parentElement.closest( 'li' );
		const select = make( 'select', { class: 'yrityshakemisto__select', 'aria-labelledby': tree.getAttribute( 'aria-labelledby' ) } );
		select.append( make( 'option', { value: '' }, strings.choose ) );

		function show( id ) {
			const chosen = items.find( ( item ) => item.dataset.service === id );
			let count = 0;
			cards.forEach( ( { card, services } ) => {
				card.hidden = ! chosen || ! services.includes( id );
				count += card.hidden ? 0 : 1;
			} );
			items.forEach( ( item ) => item.setAttribute( 'aria-selected', String( item === chosen ) ) );
			select.value = chosen ? id : '';
			title.hidden = ! chosen;
			title.textContent = chosen ? nameOf( chosen ) : '';
			say( status, chosen ? amount( strings, count ) : strings.chooseHelp );
		}

		function expand( item, open ) {
			if ( item.hasAttribute( 'aria-expanded' ) ) {
				item.setAttribute( 'aria-expanded', String( open ) );
			}
		}
		const isOpen = ( item ) => item.getAttribute( 'aria-expanded' ) === 'true';

		function focus( item ) {
			if ( item ) {
				items.forEach( ( other ) => ( other.tabIndex = other === item ? 0 : -1 ) );
				item.focus();
			}
		}

		function choose( item ) {
			expand( item, item.getAttribute( 'aria-selected' ) !== 'true' || ! isOpen( item ) );
			show( item.dataset.service );
			focus( item );
		}

		tree.setAttribute( 'role', 'tree' );
		tree.querySelectorAll( 'ul' ).forEach( ( group ) => group.setAttribute( 'role', 'group' ) );
		items.forEach( ( item, index ) => {
			let depth = 0;
			for ( let parent = parentOf( item ); parent; parent = parentOf( parent ) ) {
				depth++;
			}
			item.setAttribute( 'role', 'treeitem' );
			item.setAttribute( 'aria-labelledby', withId( item.querySelector( '.yrityshakemisto__service' ) ) );
			item.tabIndex = index === 0 ? 0 : -1;
			if ( item.querySelector( 'ul' ) ) {
				item.setAttribute( 'aria-expanded', 'false' );
			}
			select.append( make( 'option', { value: item.dataset.service }, '\u00a0\u00a0'.repeat( depth ) + nameOf( item ) ) );
		} );

		tree.addEventListener( 'click', ( event ) => {
			const label = event.target.closest( '.yrityshakemisto__service' );
			if ( label ) {
				choose( label.parentElement );
			}
		} );
		tree.addEventListener( 'keydown', ( event ) => {
			if ( event.altKey || event.ctrlKey || event.metaKey ) {
				return;
			}
			const item = event.target.closest( 'li' );
			const reachable = items.filter( ( other ) => {
				for ( let parent = parentOf( other ); parent; parent = parentOf( parent ) ) {
					if ( ! isOpen( parent ) ) {
						return false;
					}
				}
				return true;
			} );
			const at = reachable.indexOf( item );
			const act = {
				ArrowDown: () => focus( reachable[ at + 1 ] ),
				ArrowUp: () => focus( reachable[ at - 1 ] ),
				Home: () => focus( reachable[ 0 ] ),
				End: () => focus( reachable[ reachable.length - 1 ] ),
				ArrowRight: () => ( isOpen( item ) ? focus( item.querySelector( 'li' ) ) : expand( item, true ) ),
				ArrowLeft: () => ( isOpen( item ) ? expand( item, false ) : focus( parentOf( item ) ) ),
				Enter: () => choose( item ),
				' ': () => choose( item ),
			}[ event.key ];
			if ( act ) {
				event.preventDefault();
				act();
			}
		} );
		select.addEventListener( 'change', () => show( select.value ) );

		tree.before( select );
		show( '' );
	}

	/* ------------------------------------------------------------ company search */

	function addCompanySearch( panel, strings ) {
		const body = panel.querySelector( 'tbody' );
		const table = panel.querySelector( '[data-table]' );
		const noResults = panel.querySelector( '[data-no-results]' );
		const status = panel.querySelector( '[data-status]' );
		const pagination = panel.querySelector( '[data-pagination]' );
		const pageSize = panel.querySelector( '[data-page-size]' );
		const moves = [ ...pagination.querySelectorAll( '[data-move]' ) ];
		const headers = [ ...panel.querySelectorAll( 'thead th' ) ];
		const normalize = ( text ) => text.toLocaleLowerCase( 'fi' ).replace( /\s+/g, ' ' ).trim();
		const visibleText = ( cell ) => {
			const copy = cell.cloneNode( true );
			copy.querySelectorAll( '.yrityshakemisto__hidden' ).forEach( ( note ) => note.remove() );
			return copy.textContent.trim();
		};
		const searched = headers.flatMap( ( header, index ) => ( 'searched' in header.dataset ? [ index ] : [] ) );
		let rows = [ ...body.rows ].map( ( row ) => ( {
			row,
			text: normalize( searched.map( ( index ) => visibleText( row.cells[ index ] ) ).join( '\n' ) ),
		} ) );
		let query = '';
		let page = 1;
		let sorting = '';

		function update() {
			const size = Number( pageSize.value );
			const found = rows.filter( ( { text } ) => text.includes( query ) );
			const pages = Math.max( 1, Math.ceil( found.length / size ) );
			page = Math.min( Math.max( 1, page ), pages );
			const shown = new Set( found.slice( ( page - 1 ) * size, page * size ) );
			rows.forEach( ( entry ) => ( entry.row.hidden = ! shown.has( entry ) ) );

			table.hidden = found.length === 0;
			noResults.hidden = found.length > 0;
			pagination.hidden = found.length <= Number( pageSize.options[ 0 ].value );
			moves.forEach( ( button ) => {
				const back = [ 'first', 'previous' ].includes( button.dataset.move );
				button.setAttribute( 'aria-disabled', String( back ? page === 1 : page === pages ) );
			} );
			const parts = [ amount( strings, found.length ) ];
			if ( pages > 1 ) {
				parts.push( strings.page.replace( '%1$d', page ).replace( '%2$d', pages ) );
			}
			if ( sorting && found.length ) {
				parts.push( sorting );
			}
			say( status, parts.join( '. ' ) );
		}

		function sortBy( header, index ) {
			const direction = header.getAttribute( 'aria-sort' ) === 'ascending' ? 'descending' : 'ascending';
			const isNumber = header.dataset.sortable === 'number';
			const sign = direction === 'ascending' ? 1 : -1;
			headers.forEach( ( other ) => other.removeAttribute( 'aria-sort' ) );
			header.setAttribute( 'aria-sort', direction );
			sorting = strings[ direction ].replace( '%s', header.textContent );
			rows = rows
				.map( ( entry ) => {
					const cell = entry.row.cells[ index ];
					return { entry, key: isNumber ? cell.dataset.value ?? '' : visibleText( cell ) };
				} )
				.sort( ( a, b ) => {
					if ( a.key === '' || b.key === '' ) {
						return ( a.key === '' ) - ( b.key === '' ); // empty values last in both directions
					}
					return sign * ( isNumber ? a.key - b.key : collator.compare( a.key, b.key ) );
				} )
				.map( ( { entry } ) => entry );
			body.append( ...rows.map( ( { row } ) => row ) );
			page = 1;
			update();
		}

		headers.forEach( ( header, index ) => {
			if ( ! header.dataset.sortable ) {
				return;
			}
			const button = make( 'button', { type: 'button', class: 'yrityshakemisto__sort' }, header.textContent );
			button.addEventListener( 'click', () => sortBy( header, index ) );
			header.replaceChildren( button );
		} );

		let wait;
		panel.querySelector( '[data-search]' ).addEventListener( 'input', ( event ) => {
			clearTimeout( wait );
			wait = setTimeout( () => {
				query = normalize( event.target.value );
				page = 1;
				update();
			}, 250 );
		} );

		panel.querySelector( '[data-columns]' ).addEventListener( 'change', ( event ) => {
			const index = headers.findIndex( ( header ) => header.dataset.column === event.target.value );
			headers[ index ].hidden = ! event.target.checked;
			rows.forEach( ( { row } ) => ( row.cells[ index ].hidden = ! event.target.checked ) );
		} );

		pageSize.addEventListener( 'change', () => {
			page = 1;
			update();
		} );
		moves.forEach( ( button ) =>
			button.addEventListener( 'click', () => {
				if ( button.getAttribute( 'aria-disabled' ) === 'true' ) {
					return;
				}
				page = { first: 1, previous: page - 1, next: page + 1, last: Infinity }[ button.dataset.move ];
				update();
				if ( table.getBoundingClientRect().top < 0 ) {
					panel.scrollIntoView();
				}
			} )
		);

		// A browser may restore the choices of the visitor when they come back to the page.
		panel.querySelectorAll( '[data-columns] input' ).forEach( ( input ) => ( input.checked = input.defaultChecked ) );
		panel.querySelector( '[data-search]' ).value = '';
		panel.querySelector( '[data-controls]' ).hidden = false;
		update();
	}

	/* ------------------------------------------------------------ start */

	document.querySelectorAll( '[data-yrityshakemisto]' ).forEach( ( root ) => {
		const strings = JSON.parse( root.dataset.yrityshakemisto );
		root.querySelectorAll( ':scope > [data-panel]' ).forEach( ( panel ) => {
			( panel.dataset.panel === 'services' ? addServiceSearch : addCompanySearch )( panel, strings );
		} );
		addTabs( root, strings );
		root.classList.add( 'is-interactive' );
	} );
} )();

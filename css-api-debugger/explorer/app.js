( () => {
	'use strict';

	const Inspector = CssApiInspector;
	const root = document.getElementById( 'css-api-debugger' );

	/** @type {( id: string ) => any} */
	const $ = ( id ) => root.querySelector( '#' + id );
	const source = $( 'source' );
	const frame = $( 'preview' );
	const examples = [
		[
			'Identifier boundaries',
			'attribute',
			'--mark: -§;\ncolor: #463aca;\nmargin: 12px 12px;',
		],
		[
			'Color & shorthand',
			'attribute',
			String.raw`color: tomato;
\63 olor: #463aca;
margin: 12px 12px 12px 12px;
padding: 14px 20px;
font: 600 24px/1.4 system-ui;
background: #ebeaff;
border-radius: 10px;`,
		],
		[ 'Ignored value', 'attribute', 'color: red;\ncolor: bogus;' ],
		[ 'Missing variable', 'attribute', 'color: red;\ncolor: var(--missing);' ],
		[ 'Error recovery', 'attribute', 'color: red;\n} color: blue;' ],
		[
			'Priority & duplicates',
			'attribute',
			'color: rebeccapurple !important;\ncolor: red;\ncolor: navy !important;',
		],
		[
			'Escapes & comments',
			'attribute',
			String.raw`/* A hexadecimal escape */
\63 olor: \74 eal;
font-family: "Open  Sans", sans-serif;
--label: "one; two";`,
		],
		[
			'Unicode & dimensions',
			'attribute',
			'/* 🎨 */\n--色: #2452be;\ncolor: var(--色);\nmargin: -0.25rem 3%;',
		],
		[ 'Unclosed string', 'attribute', 'color: teal;\nfont-family: "Open Sans' ],
		[
			'Nested rules',
			'sheet',
			'body { color: navy; }\n.card {\n  padding: 1rem;\n  background: lavender;\n  @media (min-width: 420px) {\n    color: purple;\n  }\n}',
		],
		[
			'Cascade layers',
			'sheet',
			'@layer base, theme;\n@layer theme { .card { color: indigo } }\n@layer base { #sample { color: red } }',
		],
		[
			'Single style rule',
			'rule',
			'.card {\n  font-size: 1.4em;\n  color: hsl(210 90% 36%);\n}',
		],
		[
			'Relative lengths',
			'value',
			'clamp(1rem, 3vw + 4px, 2rem)',
			'font-size',
		],
		[
			'Color mixing',
			'value',
			'color-mix(in oklab, blue 70%, hotpink)',
			'color',
		],
		[
			'Forgiving selector list',
			'selector',
			':is(.card, :not-a-pseudo-class)',
		],
	];
	let parsed,
		native,
		probes,
		componentView = false,
		resolvedView = false;
	let timer,
		ready = false;
	const sampleDocument = `<!doctype html><html lang="en"><head>
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'">
<style>body{color:teal;font:18px system-ui;margin:12px}</style>
<style id="rules"></style></head><body><div class="card" id="sample">The quick brown fox</div></body></html>`;

	function node( tag, text, cls ) {
		const el = document.createElement( tag );
		if ( text !== undefined ) el.textContent = text;
		if ( cls ) el.className = cls;
		return el;
	}
	function tell( text ) {
		$( 'notice' ).textContent = text;
		clearTimeout( timer );
		timer = setTimeout( () => ( $( 'notice' ).textContent = '' ), 2600 );
	}
	function category( type ) {
		if ( [ 'ident', 'at-keyword' ].includes( type ) ) return 'ident';
		if ( [ 'hash', 'string', 'url' ].includes( type ) ) return 'value';
		if ( [ 'number', 'dimension', 'percentage' ].includes( type ) )
			return 'num';
		if ( type === 'function' ) return 'func';
		if ( type.startsWith( 'bad-' ) ) return 'warning';
		return 'muted';
	}
	function visible( raw ) {
		return raw
			.replace( / /g, '·' )
			.replace( /\t/g, '→' )
			.replace( /\n/g, '↵' )
			.replace( /\0/g, '␀' );
	}
	function decoded( row ) {
		if ( ! row.data ) return '';
		const { value, unit, type } = row.data;
		if ( 'flag' in row.data )
			return [
				value == null ? null : JSON.stringify( value ),
				unit,
				row.data.flag,
			]
				.filter( Boolean )
				.join( ' ' );
		return [
			typeof value === 'string' ? JSON.stringify( value ) : value,
			unit,
			type,
		]
			.filter( ( x ) => x != null )
			.join( ' ' );
	}
	function synchronize() {
		$( 'paint' ).scrollTop = source.scrollTop;
		$( 'paint' ).scrollLeft = source.scrollLeft;
	}
	function editorRows() {
		return wpRows.length &&
			! wp.truncated &&
			wpRows.at( -1 ).end === source.value.length
			? wpRows
			: parsed.rows;
	}
	function paint() {
		const mismatches = new Set( changed.flatMap( ( g ) => g.left ) );
		const parts = editorRows().map( ( row ) => {
			const span = node( 'span', row.raw, category( row.type ) );
			span.range = row;
			if ( mismatches.has( row ) ) span.classList.add( 'mismatch' );
			return span;
		} );
		$( 'paint' ).replaceChildren( ...parts, '\n' );
		synchronize();
	}
	function highlight( range ) {
		const intersects = ( r ) =>
			range && r && range.start < r.end && range.end > r.start;
		for ( const span of $( 'paint' ).children )
			span.classList.toggle( 'on', Boolean( intersects( span.range ) ) );
		for ( const tr of /** @type {NodeListOf<any>} */ (
			root.querySelectorAll( 'tbody tr' )
		) )
			tr.classList.toggle( 'active', Boolean( intersects( tr.range ) ) );
		const info = $( 'info' );
		const detail = range
			? [ range.type, visible( range.raw || '' ), decoded( range ) ]
					.filter( Boolean )
					.join( '  ·  ' )
			: '';
		info.textContent = detail || 'Select a token to locate it in the source.';
		if ( range?.raw ) {
			const chars = Array.from( range.raw ).slice( 0, 36 );
			const points = chars.map(
				( c ) =>
					'U+' +
					c.codePointAt( 0 ).toString( 16 ).toUpperCase().padStart( 4, '0' ),
			);
			info.textContent +=
				'  ·  ' + points.join( ' ' ) + ( range.raw.length > 36 ? ' …' : '' );
		}
		info.title = info.textContent;
	}
	function caret() {
		if ( ! parsed ) return;
		const pos = source.selectionStart;
		const lines = source.value.slice( 0, pos ).split( '\n' );
		$( 'position' ).textContent =
			'Byte ' +
			new TextEncoder().encode( source.value.slice( 0, pos ) ).length +
			' · Line ' +
			lines.length +
			' · Column ' +
			( lines.at( -1 ).length + 1 );
		if ( source !== document.activeElement ) return highlight( null );
		const range =
			source.selectionEnd > pos
				? {
						start: pos,
						end: source.selectionEnd,
						raw: source.value.slice( pos, source.selectionEnd ),
					}
				: editorRows().find( ( r ) => r.start <= pos && r.end > pos );
		highlight( range );
		for ( const panel of [ $( 'wp-results' ), $( 'syntax' ) ] ) {
			const tr = panel.querySelector( '.active' );
			if (
				tr &&
				( tr.offsetTop < panel.scrollTop + 32 ||
					tr.offsetTop + tr.offsetHeight >
						panel.scrollTop + panel.clientHeight )
			)
				panel.scrollTop = tr.offsetTop - 52;
		}
	}
	function link( tr, range ) {
		tr.tabIndex = 0;
		tr.range = range;
		tr.onmouseenter = tr.onfocus = () => highlight( range );
		tr.onmouseleave = tr.onblur = () => caret();
		tr.onclick = () => {
			source.focus( { preventScroll: true } );
			source.setSelectionRange( range.start, range.end );
			const lines = source.value.slice( 0, range.start ).split( '\n' );
			source.scrollTop = Math.max( 0, ( lines.length - 3 ) * 22 );
			source.scrollLeft = Math.max(
				0,
				( lines.at( -1 ).length - 12 ) *
					parseFloat( getComputedStyle( source ).fontSize ) *
					0.602,
			);
			synchronize();
			highlight( range );
		};
		tr.onkeydown = ( e ) => {
			if ( [ 'Enter', ' ' ].includes( e.key ) ) {
				e.preventDefault();
				tr.click();
			}
		};
	}
	function table( id, labels, items, render ) {
		const panel = $( id );
		if ( ! items.length ) {
			panel.replaceChildren( node( 'p', 'No entries in this view.' ) );
			return;
		}
		const table = node( 'table' ),
			head = table.createTHead().insertRow(),
			body = table.createTBody();
		for ( const label of labels ) head.append( node( 'th', label ) );
		table.className = 'widefat striped';
		const limit = 1500;
		for ( const item of items.slice( 0, limit ) )
			render( body.insertRow(), item );
		panel.replaceChildren( table );
		if ( items.length > limit )
			panel.append( node( 'p', 'Showing the first ' + limit + ' rows.' ) );
	}
	let wp = null,
		wpRows = [],
		wpTimer,
		wpGeneration = 0,
		wpPending = false;
	let declarations = false,
		groups = [],
		issue = '',
		current = -1;
	let changed = [],
		offsets;

	function formatToken( token ) {
		return token ? token.type + ' ' + JSON.stringify( token.raw ) : '(end)';
	}

	function declarationText( result ) {
		if ( ! result || result.error || result.truncated ) return null;
		return result.declarations.map( ( d ) => d.serialized ).join( ' ' );
	}

	function wpText() {
		return declarations && $( 'mode' ).value === 'attribute'
			? declarationText( wp )
			: wp?.serialized;
	}

	function tokenCell( tokens, split ) {
		const cell = node( 'td' );
		if ( ! tokens.length ) cell.textContent = '(missing)';
		for ( const token of tokens ) {
			const line = node( 'div' );
			const data = token.data || {};
			line.append( node( 'span', token.label, category( token.type ) ) );
			if ( split ) line.append( ' ' + JSON.stringify( token.raw ) );
			if ( data.value != null && ! split ) {
				const numeric = [ 'number', 'dimension', 'percentage' ].includes(
					token.type,
				);
				const value =
					typeof data.value === 'string' && ! numeric
						? JSON.stringify( data.value )
						: String( data.value );
				line.append( ' ' + value );
			}
			const flag = 'flag' in data ? data.flag : data.type;
			const meta = [
				data.unit,
				flag,
				data.complete === false && 'incomplete',
			].filter( Boolean );
			if ( meta.length )
				line.append( node( 'span', ' · ' + meta.join( ' · ' ), 'meta' ) );
			cell.append( line );
		}
		return cell;
	}

	function wpView() {
		const attribute = $( 'mode' ).value === 'attribute';
		const showDeclarations = attribute && declarations;
		const text = wpText();
		$( 'wp-kind' ).textContent = showDeclarations
			? 'declarations'
			: 'token serialization';
		$( 'wp-output' ).textContent =
			text === '' ? 'Empty serialization' : ( text ?? '' );
		$( 'wp-use' ).disabled = text == null || text === source.value;
		$( 'wp-copy' ).disabled = text == null;
		$( 'wp-declarations' ).hidden = ! attribute;
		$( 'wp-declarations' ).setAttribute(
			'aria-pressed',
			String( showDeclarations ),
		);
		$( 'wp-tokens' ).setAttribute(
			'aria-pressed',
			String( ! showDeclarations ),
		);
		$( 'wp-spaces' ).parentElement.hidden = showDeclarations;
		$( 'differences' ).parentElement.hidden = showDeclarations;
		$( 'navigate' ).hidden = showDeclarations || ! changed.length;
		$( 'wp-results' ).classList.toggle( 'tokens', ! showDeclarations );
		if ( ! wp || ! parsed || wp.truncated || parsed.rows.length > 1500 ) {
			$( 'wp-results' ).replaceChildren();
			return;
		}
		if ( showDeclarations ) {
			const boundaries = offsets.indices;
			table(
				'wp-results',
				[ 'Property', 'Value', 'Important', 'Serialized declaration' ],
				wp.declarations,
				( tr, r ) => {
					tr.append(
						node( 'td', r.name, 'ident' ),
						node( 'td', r.value ),
						node( 'td', r.important ? 'Yes' : 'No' ),
						node( 'td', r.serialized ),
					);
					const start = boundaries.get( r.valueStart ),
						end = boundaries.get( r.valueEnd );
					if ( start != null && end != null ) {
						link( tr, {
							start,
							end,
							raw: source.value.slice( start, end ),
							type: r.name,
						} );
					}
				},
			);
			return;
		}
		const items = groups.filter(
			( g ) =>
				g.changes.length ||
				( ! $( 'differences' ).checked &&
					( $( 'wp-spaces' ).checked || g.left[ 0 ]?.type !== 'whitespace' ) ),
		);
		table(
			'wp-results',
			[ 'Bytes', 'Source', 'WordPress', 'CSSTools 3.0.4', 'Difference' ],
			items,
			( tr, g ) => {
				const split = g.changes.includes( 'Boundary' );
				tr.classList.toggle( 'different', g.changes.length > 0 );
				tr.append(
					node( 'td', g.byteStart + '–' + g.byteEnd ),
					node( 'td', visible( g.raw ) ),
					tokenCell( g.left, split ),
					tokenCell( g.right, split ),
					node( 'td', g.changes.join( ', ' ) ),
				);
				link( tr, g );
			},
		);
	}

	function navigate( step ) {
		current =
			current < 0 && step < 0
				? changed.length - 1
				: ( current + step + changed.length ) % changed.length;
		const row = $( 'wp-results' ).querySelectorAll( 'tr.different' )[ current ];
		if ( ! row ) return;
		row.scrollIntoView( { block: 'center' } );
		row.click();
	}

	function wpRender( message = '' ) {
		groups = [];
		changed = [];
		current = -1;
		const status = $( 'wp-status' );
		const errors = [ message, issue, wp?.error ];
		const reference = parsed?.rows;
		const truncated = wp?.truncated || reference?.length > 1500;
		if ( truncated )
			errors.push(
				'More than 1,500 tokens. Shorten the input to compare the full streams.',
			);
		const unavailable = truncated || ! wp || ! reference || issue;
		status.className = 'notice inline notice-info';
		status.textContent = wpPending
			? 'Comparing tokens…'
			: 'Comparison unavailable.';
		if ( ! unavailable ) {
			try {
				groups = CssTokenComparison.align(
					source.value,
					wpRows,
					reference,
					offsets.bytes,
				);
				changed = groups.filter( ( g ) => g.changes.length );
				if (
					wpRows.map( ( r ) => r.raw ).join( '' ) !== source.value ||
					reference.map( ( r ) => r.raw ).join( '' ) !== source.value
				) {
					errors.push( 'A tokenizer did not return the full input.' );
				} else {
					const counts =
						'WordPress ' + wpRows.length + ' · CSSTools ' + reference.length;
					if ( changed.length ) {
						const first = changed[ 0 ];
						status.className = 'notice inline notice-warning';
						status.textContent =
							changed.length +
							( changed.length === 1 ? ' difference' : ' differences' ) +
							' · First at byte ' +
							first.byteStart +
							' (' +
							first.changes.join( ', ' ).toLowerCase() +
							') · ' +
							counts;
					} else {
						status.className = 'notice inline notice-success';
						status.textContent = wpRows.length
							? 'Tokens match · ' + counts
							: 'No tokens.';
					}
				}
			} catch ( error ) {
				errors.push( error.message );
			}
		}
		$( 'wp-source' ).textContent = wp?.source ?? '';
		$( 'wp-errors' ).textContent = errors.filter( Boolean ).join( ' ' );
		wpView();
	}

	function wpInspect( tooLong ) {
		const generation = ++wpGeneration;
		clearTimeout( wpTimer );
		wp = null;
		wpRows = [];
		wpPending = ! tooLong;
		wpRender(
			tooLong ? 'Limit the source and property name to 32 KiB each.' : '',
		);
		if ( tooLong ) return;
		const css = source.value,
			mode = $( 'mode' ).value;
		const property = mode === 'value' ? $( 'property' ).value.trim() : '';
		wpTimer = setTimeout( async () => {
			try {
				const data = await window.wp.apiFetch( {
					path: '/css-api-debugger/v1/inspect',
					method: 'POST',
					data: { css, mode, property },
				} );
				if ( generation !== wpGeneration ) return;
				offsets = Inspector.offsetsFor( css );
				wpRows = Inspector.wordpressRows( css, data.tokens, offsets.indices );
				wp = data;
				wpPending = false;
				wpRender();
			} catch ( error ) {
				if ( generation !== wpGeneration ) return;
				wpPending = false;
				wp = null;
				wpRows = [];
				wpRender( 'WordPress inspection failed. ' + error.message );
			}
			if ( parsed ) {
				paint();
				caret();
				compare();
			}
		}, 180 );
	}

	function syntaxView() {
		if ( ! parsed ) return;
		const items = ( componentView ? parsed.components : parsed.rows ).filter(
			( r ) => $( 'spaces' ).checked || r.type !== 'whitespace',
		);
		$( 'tokens' ).setAttribute( 'aria-pressed', String( ! componentView ) );
		$( 'components' ).setAttribute( 'aria-pressed', String( componentView ) );
		table(
			'syntax',
			[ 'Span', 'Type', 'Source', 'Decoded' ],
			items,
			( tr, r ) => {
				tr.append(
					node( 'td', r.start + '–' + r.end ),
					node( 'td', r.type, category( r.type ) ),
					node(
						'td',
						visible( r.raw ) + ( r.raw.length < r.end - r.start ? '…' : '' ),
					),
					node( 'td', decoded( r ) ),
				);
				tr.style.setProperty(
					'--depth',
					Math.min( 5, r.depth || 0 ) * 7 + 'px',
				);
				link( tr, r );
			},
		);
		$( 'errors' ).textContent = parsed.errors
			.slice( 0, 3 )
			.map( ( e ) => e.start + ' · ' + e.message )
			.join( ' ' );
	}
	function browserView() {
		if ( ! parsed ) return;
		const mode = $( 'mode' ).value;
		const attribute = mode === 'attribute';
		const onlyResolved = mode === 'value';
		const resolved = onlyResolved || ( resolvedView && mode !== 'selector' );
		$( 'first' ).hidden = onlyResolved;
		$( 'second' ).hidden = mode === 'selector';
		$( 'first' ).textContent = attribute ? 'Declarations' : 'Rules';
		$( 'first' ).setAttribute( 'aria-pressed', String( ! resolved ) );
		$( 'second' ).setAttribute( 'aria-pressed', String( resolved ) );
		if ( resolved ) {
			$( 'explain' ).textContent =
				attribute || onlyResolved
					? 'Declared and resolved values on #sample'
					: 'Last declaration per name in source order · resolved on #sample';
			table(
				'results',
				[ 'Property', 'Declared', 'Resolved' ],
				native.resolved,
				( tr, r ) => {
					const cell = node( 'td', r.computed || '—' );
					if (
						r.name.endsWith( 'color' ) &&
						CSS.supports( 'color', r.computed )
					) {
						const chip = node( 'span', '', 'swatch' );
						chip.style.backgroundColor = r.computed;
						cell.prepend( chip );
					}
					tr.append( node( 'td', r.name ), node( 'td', r.value || '—' ), cell );
				},
			);
		} else if ( attribute ) {
			$( 'explain' ).textContent =
				'Each declaration tested separately against element.style';
			table(
				'results',
				[ 'Source', 'Serialized in isolation' ],
				probes,
				( tr, r ) => {
					tr.append(
						node( 'td', r.raw ),
						node( 'td', r.output || 'Ignored', r.output ? '' : 'warning' ),
					);
					link( tr, r );
				},
			);
		} else {
			$( 'explain' ).textContent =
				'CSSRule objects in document order, including nested rules';
			table( 'results', [ 'Rule type', 'cssText' ], native.rules, ( tr, r ) => {
				tr.append(
					node( 'td', '  '.repeat( Math.min( 5, r.depth ) ) + r.type ),
					node( 'td', r.css ),
				);
			} );
		}
	}
	// CSSOM has no source offsets. Show all candidates sharing a longhand, including overrides.
	function serialize() {
		const out = $( 'output' );
		out.textContent =
			native.output || ( native.error ? '' : 'Empty serialization' );
		out.classList.toggle( 'empty', ! native.output );
		if ( ! native.output || $( 'mode' ).value !== 'attribute' ) return;
		const segments = Inspector.syntax( native.output ).candidates;
		let end = 0;
		const byName = new Map();
		for ( const r of probes )
			for ( const name of r.names ) {
				if ( ! byName.has( name ) ) byName.set( name, new Set() );
				byName.get( name ).add( r );
			}
		out.replaceChildren();
		for ( const part of Inspector.probe( frame.contentDocument, segments ) ) {
			const span = node( 'span', part.raw );
			out.append( native.output.slice( end, part.start ), span );
			end = part.end;
			const related = new Set(
				part.names.flatMap( ( name ) => [ ...( byName.get( name ) || [] ) ] ),
			);
			if ( ! related.size ) continue;
			span.className = 'linked';
			span.title = 'Highlight all declarations sharing a longhand';
			span.onmouseenter = () => {
				highlight( null );
				for ( const tr of $( 'results' ).querySelectorAll( 'tr' ) )
					tr.classList.toggle( 'active', related.has( tr.range ) );
				for ( const token of $( 'paint' ).children ) {
					token.classList.toggle(
						'on',
						[ ...related ].some(
							( r ) => r.start <= token.range.start && r.end >= token.range.end,
						),
					);
				}
				$( 'info' ).textContent =
					'Same longhand · ' +
					[ ...related ].map( ( r ) => r.raw ).join( ' · ' );
			};
			span.onmouseleave = caret;
		}
		out.append( native.output.slice( end ) );
	}
	let pinned;
	function snapshot() {
		const doc = frame.contentDocument;
		const style = doc.defaultView.getComputedStyle(
			doc.querySelector( '#sample' ),
		);
		const values = new Map(
			[ ...style ].map( ( name ) => [ name, style.getPropertyValue( name ) ] ),
		);
		const context =
			$( 'mode' ).selectedOptions[ 0 ].textContent +
			( $( 'mode' ).value === 'value'
				? ' · ' + $( 'property' ).value.trim()
				: '' );
		return {
			context,
			attribute: $( 'mode' ).value === 'attribute',
			css: source.value,
			tokens: parsed.rows,
			wp,
			output: native.output,
			error: native.error,
			values,
		};
	}

	function compare() {
		$( 'pin' ).disabled = ! pinned && ( ! parsed || wpPending || ! ready );
		$( 'pin' ).textContent = pinned ? 'Unpin' : 'Pin results';
		$( 'comparison' ).hidden = ! pinned;
		if ( ! pinned ) return;
		if ( ! parsed || wpPending || ! ready ) {
			$( 'summary' ).textContent = wpPending
				? 'Comparing…'
				: 'Current results unavailable';
			$( 'changes' ).replaceChildren();
			return;
		}
		const now = snapshot();
		const rows = [
			[ 'Context', pinned.context, now.context ],
			[ 'Source', pinned.css, now.css ],
			[
				'WordPress serialization',
				pinned.wp?.serialized ?? '(unavailable)',
				now.wp?.serialized ?? '(unavailable)',
			],
			[ 'Browser serialization', pinned.output, now.output ],
		];
		if ( pinned.attribute || now.attribute ) {
			rows.push( [
				'WordPress declarations',
				...[ pinned, now ].map( ( s ) =>
					s.attribute
						? ( declarationText( s.wp ) ?? '(unavailable)' )
						: '(other context)',
				),
			] );
		}
		if ( pinned.error || now.error )
			rows.push( [ 'Error', pinned.error, now.error ] );
		if ( now.wp?.error || pinned.wp?.error )
			rows.push( [ 'WordPress error', pinned.wp?.error, now.wp?.error ] );
		function compareTokens( name, before, after ) {
			const index = Inspector.firstDifference( before, after );
			if ( index < 0 ) return 'tokens match';
			rows.push( [
				'First ' + name + ' difference · token ' + ( index + 1 ),
				formatToken( before[ index ] ),
				formatToken( after[ index ] ),
			] );
			return 'tokens differ';
		}
		const tokenStatus =
			now.wp && pinned.wp && ! now.wp.truncated && ! pinned.wp.truncated
				? compareTokens( 'WordPress', pinned.wp.tokens, now.wp.tokens )
				: 'tokens unavailable';
		compareTokens( 'CSSTools', pinned.tokens, now.tokens );
		let count = 0;
		for ( const name of new Set( [
			...pinned.values.keys(),
			...now.values.keys(),
		] ) ) {
			const a = pinned.values.get( name ),
				b = now.values.get( name );
			if ( a !== b ) {
				count++;
				rows.push( [ name, a, b ] );
			}
		}
		const serialization =
			pinned.error || now.error
				? 'CSSOM error'
				: pinned.output === now.output
					? 'Same CSSOM serialization'
					: 'CSSOM serialization differs';
		const wpComparison =
			now.wp?.serialized == null || pinned.wp?.serialized == null
				? 'WordPress unavailable'
				: now.wp.serialized === pinned.wp.serialized
					? 'Same WordPress serialization'
					: 'WordPress serialization differs';
		$( 'summary' ).textContent =
			wpComparison +
			' · ' +
			tokenStatus +
			' · ' +
			serialization +
			' · ' +
			count +
			( count === 1 ? ' resolved change' : ' resolved changes' );
		table(
			'changes',
			[ 'Comparison', 'Pinned', 'Current' ],
			rows,
			( tr, [ label, a, b ] ) => {
				const show = ( value ) =>
					value === undefined ? '(unlisted)' : value === '' ? '(empty)' : value;
				tr.append(
					node( 'td', label ),
					node( 'td', show( a ) ),
					node( 'td', show( b ) ),
				);
				tr.classList.toggle( 'different', a !== b );
			},
		);
	}
	$( 'pin' ).onclick = () => {
		pinned = pinned ? null : snapshot();
		$( 'comparison' ).open = !! pinned;
		compare();
	};

	function inspect() {
		try {
			inspectBrowser();
		} catch ( error ) {
			native = { output: '', error: error.message };
			$( 'output' ).textContent = '';
			$( 'results' ).replaceChildren();
			$( 'status' ).textContent = 'Browser inspection failed. ' + error.message;
			$( 'use' ).disabled = $( 'copy' ).disabled = true;
		}
	}
	function inspectBrowser() {
		const mode = $( 'mode' ).value;
		const doc = frame.contentDocument;
		native = Inspector.inspect(
			doc,
			mode,
			source.value,
			$( 'property' ).value.trim(),
		);
		probes =
			mode === 'attribute' ? Inspector.probe( doc, parsed.candidates ) : [];
		serialize();
		$( 'status' ).textContent = [ native.error, native.message, native.typed ]
			.filter( Boolean )
			.join( ' · ' );
		$( 'status' ).classList.toggle( 'warning', !! native.error );
		$( 'use' ).disabled = ! native.output || native.output === source.value;
		$( 'copy' ).disabled = ! native.output;
		browserView();
		compare();
	}
	function update() {
		parsed = null;
		issue = '';
		$( 'field' ).hidden = $( 'mode' ).value !== 'value';
		const tooLong =
			new TextEncoder().encode( source.value ).length > 32768 ||
			( $( 'mode' ).value === 'value' &&
				new TextEncoder().encode( $( 'property' ).value ).length > 32768 );
		wpInspect( tooLong );
		try {
			if ( tooLong ) throw new Error( 'Use up to 32 KiB.' );
			parsed = Inspector.syntax( source.value );
			paint();
			syntaxView();
			caret();
		} catch ( e ) {
			parsed = null;
			if ( ! tooLong ) {
				issue = 'Cannot inspect this input. ' + e.message;
				wpRender();
			}
			$( 'errors' ).textContent = '';
			$( 'paint' ).textContent = source.value;
			$( 'info' ).textContent = $( 'position' ).textContent = '';
			synchronize();
			if ( ready ) Inspector.reset( frame.contentDocument );
			compare();
			$( 'output' ).textContent = '';
			$( 'results' ).replaceChildren();
			$( 'syntax' ).replaceChildren();
			$( 'status' ).textContent = 'Cannot inspect this input. ' + e.message;
			$( 'use' ).disabled = $( 'copy' ).disabled = true;
		}
		if ( parsed && ready ) inspect();
	}
	function loadExample( i ) {
		const [ , mode, css, property ] = examples[ i ];
		$( 'mode' ).value = mode;
		source.value = css;
		source.setSelectionRange( 0, 0 );
		$( 'property' ).value = property || 'color';
		$( 'example' ).value = i;
		update();
	}
	function restore() {
		const p = new URLSearchParams( window.location.hash.slice( 1 ) );
		if ( ! p.has( 'css' ) ) return loadExample( 0 );
		$( 'mode' ).value = p.get( 'mode' );
		if ( ! $( 'mode' ).value ) $( 'mode' ).value = 'attribute';
		$( 'property' ).value = p.get( 'property' ) || 'color';
		$( 'example' ).value = '';
		source.value = p.get( 'css' );
		source.setSelectionRange( 0, 0 );
		update();
	}
	async function copy( text, message ) {
		try {
			await navigator.clipboard.writeText( text );
			tell( message );
		} catch {
			window.prompt( 'Copy the text below', text );
		}
	}
	$( 'share' ).onclick = () => {
		const p = new URLSearchParams( {
			mode: $( 'mode' ).value,
			css: source.value,
		} );
		if ( $( 'mode' ).value === 'value' )
			p.set( 'property', $( 'property' ).value );
		const url = new URL( window.location.href );
		url.hash = p.toString();
		try {
			window.history.replaceState( window.history.state, '', url.href );
		} catch {
			window.location.hash = url.hash;
		}
		copy( url.href, 'Link copied' );
	};
	$( 'copy' ).onclick = () => copy( native.output, 'Serialization copied' );
	$( 'clear' ).onclick = () => {
		source.value = '';
		source.focus();
		edit();
	};
	function use( text ) {
		source.focus();
		source.select();
		if ( ! document.execCommand( 'insertText', false, text ) ) {
			source.value = text;
			edit();
		}
	}
	$( 'use' ).onclick = () => use( native.output );
	$( 'wp-use' ).onclick = () => use( wpText() );
	$( 'wp-copy' ).onclick = () =>
		copy( wpText(), 'WordPress serialization copied' );
	$( 'wp-tokens' ).onclick = () => {
		declarations = false;
		wpView();
	};
	$( 'wp-declarations' ).onclick = () => {
		declarations = true;
		wpView();
	};
	$( 'wp-spaces' ).onchange = $( 'differences' ).onchange = wpView;
	$( 'next' ).onclick = () => navigate( 1 );
	$( 'previous' ).onclick = () => navigate( -1 );
	function edit() {
		$( 'example' ).value = '';
		update();
	}
	source.oninput = $( 'property' ).oninput = $( 'mode' ).onchange = edit;
	source.onscroll = synchronize;
	source.onselect = source.onkeyup = source.onclick = source.onfocus = caret;
	$( 'tokens' ).onclick = () => {
		componentView = false;
		syntaxView();
	};
	$( 'components' ).onclick = () => {
		componentView = true;
		syntaxView();
	};
	$( 'spaces' ).onchange = syntaxView;
	$( 'first' ).onclick = () => {
		resolvedView = false;
		browserView();
	};
	$( 'second' ).onclick = () => {
		resolvedView = true;
		browserView();
	};
	examples.forEach( ( [ name ], i ) => {
		$( 'example' ).add( new Option( name, String( i ) ) );
	} );
	$( 'example' ).onchange = () => loadExample( $( 'example' ).value );
	window.addEventListener( 'hashchange', restore );
	frame.onload = () => {
		if ( ! frame.contentDocument?.querySelector( '#sample' ) ) return;
		ready = true;
		if ( parsed ) inspect();
	};
	restore();
	frame.srcdoc = sampleDocument;
	new ResizeObserver( () => {
		if ( ready && parsed ) inspect();
	} ).observe( frame );
} )();

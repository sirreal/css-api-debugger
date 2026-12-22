'use strict';

// biome-ignore lint/correctness/noUnusedVariables: Global read by app.js.
const CssTokenComparison = ( () => {
	const numeric = new Set( [ 'number', 'percentage', 'dimension' ] );

	function differences( left, right ) {
		if ( ! left.length ) return [ 'Missing in WordPress' ];
		if ( ! right.length ) return [ 'Missing in CSSTools' ];
		const a = left[ 0 ],
			b = right[ 0 ];
		if (
			left.length !== 1 ||
			right.length !== 1 ||
			a.start !== b.start ||
			a.end !== b.end
		) {
			return [ 'Boundary' ];
		}
		if ( a.type !== b.type ) return [ 'Type' ];
		const changes = [];
		if ( a.raw !== b.raw ) changes.push( 'Spelling' );
		const wp = a.data,
			ref = b.data || {};
		// WordPress preserves number spelling. CSSTools returns a JavaScript number.
		const value =
			numeric.has( a.type ) && wp.value != null ? Number( wp.value ) : wp.value;
		if (
			a.type !== 'comment' &&
			! Object.is( value ?? null, ref.value ?? null )
		)
			changes.push( 'Value' );
		if ( ( wp.unit ?? null ) !== ( ref.unit ?? null ) ) changes.push( 'Unit' );
		if ( ( wp.flag ?? null ) !== ( ref.type ?? null ) ) changes.push( 'Flag' );
		return changes;
	}

	// Tokens that overlap belong to the same row until the two streams agree on a boundary.
	function align(
		css,
		wordpress,
		reference,
		bytes = CssApiInspector.offsetsFor( css ).bytes,
	) {
		const groups = [];
		let i = 0,
			j = 0;
		while ( i < wordpress.length || j < reference.length ) {
			const start = Math.min(
				wordpress[ i ]?.start ?? Infinity,
				reference[ j ]?.start ?? Infinity,
			);
			const left = [],
				right = [];
			let end = start;
			do {
				const fromWP =
					( wordpress[ i ]?.start ?? Infinity ) <=
					( reference[ j ]?.start ?? Infinity );
				const token = fromWP ? wordpress[ i++ ] : reference[ j++ ];
				if (
					! bytes.has( token.start ) ||
					! bytes.has( token.end ) ||
					token.end <= token.start
				) {
					throw new Error(
						'Invalid token range. Cannot compare the two streams.',
					);
				}
				( fromWP ? left : right ).push( token );
				end = Math.max( end, token.end );
			} while ( wordpress[ i ]?.start < end || reference[ j ]?.start < end );
			groups.push( {
				start,
				end,
				byteStart: bytes.get( start ),
				byteEnd: bytes.get( end ),
				raw: css.slice( start, end ),
				left,
				right,
				changes: differences( left, right ),
			} );
		}
		return groups;
	}
	return { align };
} )();

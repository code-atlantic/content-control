// Index results in display precedence order, retaining the first matching ID.
export function indexOptionsById< T extends { id: number | string } >(
	suggestions: T[] | null | undefined,
	prefill: T[] | null | undefined
): Map< string, T > {
	const lookup = new Map< string, T >();
	for ( const option of [ ...( suggestions || [] ), ...( prefill || [] ) ] ) {
		const id = option.id.toString();
		if ( ! lookup.has( id ) ) {
			lookup.set( id, option );
		}
	}
	return lookup;
}

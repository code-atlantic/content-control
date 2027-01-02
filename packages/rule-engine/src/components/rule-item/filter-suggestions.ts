export const filterSuggestions = < T extends { label: string } >(
	suggestions: T[],
	queryTerms: string[]
): T[] =>
	suggestions.filter( ( suggestion ) =>
		queryTerms.every( ( term ) =>
			suggestion.label
				.trim()
				.toLowerCase()
				.includes( term.trim().toLowerCase() )
		)
	);

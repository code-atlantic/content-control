import './finder.scss';

import classNames from 'classnames';
import { clamp } from 'lodash';

import { noop } from '@content-control/utils';
import {
	Button,
	KeyboardShortcuts,
	Popover,
	TextControl,
} from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import {
	forwardRef,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { arrowDown, arrowUp } from '@wordpress/icons';

import { useOptions, useRules } from '../../contexts';
/** Temporary WP Imports */
import TextHighlight from './highlight';
import { filterSuggestions } from './filter-suggestions';
import { defaultForamatRuleText } from '../../utils';

import type { EngineRuleType, RuleItem } from '../../types';

const { adminUrl } = contentControlRuleEngine;
const SEARCH_BATCH_SIZE = 10;

type Props = { onSelect: ( ruleItem: Partial< RuleItem > ) => void };

type Suggestion = {
	id: string;
	label: string;
	notOperand: boolean;
};
type State = {
	queryText: string;
	isFocused: boolean;
	selectedSuggestion: number;
	popoverOpen: boolean;
};

const Finder = (
	{ onSelect = noop }: Props,
	ref: React.MutableRefObject< Element | null >
) => {
	const minQueryLength = 1;
	const wrapperRef = useRef< Element | null >( null );
	const inputRef = useRef< HTMLInputElement >( null );
	const id = useInstanceId( Finder );
	const selectedRef = useRef< HTMLDivElement | null >( null );
	const { getRules } = useRules();

	const [ visibleCount, setVisibleCount ] = useState( SEARCH_BATCH_SIZE );
	const [ state, setState ] = useState< State >( {
		queryText: '',
		isFocused: false,
		selectedSuggestion: -1,
		popoverOpen: false,
	} );

	const { queryText, isFocused, selectedSuggestion, popoverOpen } = state;

	const setSelectedSuggestion = ( i: number ) =>
		setState( {
			...state,
			selectedSuggestion: i,
		} );

	const selectRule = ( i: number ) => {
		onSelect( {
			name: suggestions[ i ].id,
			notOperand: suggestions[ i ].notOperand,
		} );
	};

	const queryTerms = queryText.split( ' ' );

	const { formatRuleText = defaultForamatRuleText } = useOptions();
	const rulesToOptions = ( rules: EngineRuleType[] ) => {
		return rules.reduce< Suggestion[] >( ( options, rule ) => {
			const { name, verbs = [ '', '' ] } = rule;

			if ( Array.isArray( verbs ) && verbs.length ) {
				[ 0, 1 ].forEach( ( i ) => {
					options.push( {
						id: name,
						label: formatRuleText( rule, { notOperand: !! i } ),
						notOperand: !! i,
					} );
				} );
			} else {
				options.push( {
					id: name,
					label: formatRuleText( rule, { notOperand: false } ),
					notOperand: false,
				} );
				options.push( {
					id: name,
					label: formatRuleText( rule, { notOperand: true } ),
					notOperand: true,
				} );
			}

			return options;
		}, [] );
	};

	const ruleOptions = rulesToOptions( getRules() );
	const suggestions = useMemo(
		() => filterSuggestions( ruleOptions, queryTerms ),
		[ ruleOptions, queryTerms ]
	);

	const visibleSuggestions = queryText.trim()
		? suggestions.slice( 0, visibleCount )
		: suggestions;
	const hasMore = visibleSuggestions.length < suggestions.length;
	const showMoreIndex = visibleSuggestions.length;
	const upsellIndex = showMoreIndex + ( hasMore ? 1 : 0 );
	const showMore = () =>
		setVisibleCount( ( count ) => count + SEARCH_BATCH_SIZE );
	const maxSelectionIndex = upsellIndex;

	// Check if selectedSuggestion is higher than list length.
	// If it is higher, set it to 0 as they have new query results.
	// This prevents an extra state change.
	const currentIndex =
		selectedSuggestion > upsellIndex ? 0 : selectedSuggestion;

	const viewUpsell = () =>
		window.open(
			`${ adminUrl }/options-general.php?page=content-control-settings&view=settings&tab=license-and-updates`,
			'_blank'
		);

	/**
	 * Focus the input when this component is rendered.
	 */
	useEffect( () => {
		if ( inputRef.current ) {
			inputRef.current.focus();
		}
	}, [] );

	/**
	 * Ensure selected suggestion is visible in a scrollable list.
	 */
	useEffect( () => {
		setTimeout( () => {
			if ( selectedRef.current ) {
				selectedRef.current.scrollIntoView();
			}
		}, 25 );
	}, [ selectedSuggestion, popoverOpen ] );

	const keyboardShortcuts = {
		up: () =>
			setState( {
				...state,
				// W3 Aria says to open the popover if query text is empty on up keypress.
				popoverOpen:
					queryText.length === 0 && ! popoverOpen
						? true
						: popoverOpen,
				// When at the top, skip to the last rule that isn't the upsell.
				selectedSuggestion: clamp(
					currentIndex - 1 >= 0 ? currentIndex - 1 : upsellIndex,
					0,
					maxSelectionIndex
				),
			} ),
		down: () => {
			setState( {
				...state,
				// W3 Aria says to open the popover if query text is empty on up keypress.
				popoverOpen:
					queryText.length === 0 && ! popoverOpen
						? true
						: popoverOpen,
				// When at the top, skip to the last rule that isn't the upsell.
				selectedSuggestion: clamp(
					currentIndex + 1 <= maxSelectionIndex
						? currentIndex + 1
						: 0,
					0,
					maxSelectionIndex
				),
			} );
		},
		// Show popover.
		'alt+down': () =>
			setState( {
				...state,
				popoverOpen: true,
			} ),
		// If selected suggestion, choose it, otherwise close popover.
		enter: () => {
			if ( selectedSuggestion === -1 ) {
				if ( queryText.length === 0 || ! suggestions.length ) {
					return setState( {
						...state,
						popoverOpen: false,
					} );
				}
				selectRule( 0 );
				return;
			}
			if ( hasMore && currentIndex === showMoreIndex ) {
				showMore();
			} else if ( currentIndex !== upsellIndex ) {
				selectRule( currentIndex );
			} else {
				viewUpsell();
			}
		},
		// Close the popover.
		escape: ( event: KeyboardEvent ) => {
			event.preventDefault();
			event.stopPropagation();
			setState( {
				...state,
				selectedSuggestion: -1,
				popoverOpen: false,
			} );
		},
	};

	return (
		<KeyboardShortcuts shortcuts={ keyboardShortcuts }>
			<div
				id={ `cc-rule-engine-search-${ id }` }
				className={ classNames( [
					'cc-rule-engine-search',
					isFocused && 'is-focused',
				] ) }
				ref={ ( _ref ) => {
					wrapperRef.current = _ref;
					if ( ref ) {
						ref.current = _ref;
					}
				} }
				onFocus={ () =>
					setState( {
						...state,
						isFocused: true,
						popoverOpen: queryText.length >= minQueryLength,
					} )
				}
				onBlur={ () =>
					setState( {
						...state,
						isFocused: false,
						popoverOpen: false,
					} )
				}
			>
				<div className="cc-rule-engine-search__input">
					<TextControl
						value={ queryText ?? '' }
						onChange={ ( text ) => {
							setVisibleCount( SEARCH_BATCH_SIZE );
							setState( {
								...state,
								queryText: text,
								selectedSuggestion: -1,
								popoverOpen: text.length >= minQueryLength,
							} );
						} }
						placeholder={ __(
							'Search for a rule',
							'content-control'
						) }
						ref={ inputRef }
						onClick={ () =>
							setState( {
								...state,
								popoverOpen: ! popoverOpen,
							} )
						}
						autoComplete="off"
						aria-autocomplete="list"
						aria-expanded={ popoverOpen }
						aria-controls={ `${ id }-listbox` }
						aria-activedescendant={ `sug-${ currentIndex }` }
					/>

					<Button
						icon={ popoverOpen ? arrowUp : arrowDown }
						tabIndex={ -1 }
						aria-controls={ `${ id }-listbox` }
						aria-expanded={ popoverOpen }
						onClick={ () =>
							setState( {
								...state,
								popoverOpen: ! popoverOpen,
							} )
						}
						label={ __( 'Rules', 'content-control' ) }
					/>
				</div>

				{ popoverOpen && (
					<Popover
						focusOnMount={ false }
						onClose={ () => setSelectedSuggestion( -1 ) }
						position="bottom right"
						anchor={ wrapperRef.current }
						className="cc-rule-engine-search__suggestions-popover"
					>
						<div
							className="cc-rule-engine-search__suggestions"
							id={ `${ id }-listbox` }
							role="listbox"
						>
							{ suggestions.length ? (
								visibleSuggestions.map( ( suggestion, i ) => (
									<div
										key={ i }
										id={ `sug-${ i }` }
										className={ classNames( [
											'cc-rule-engine-search__suggestion',
											i === currentIndex && 'is-selected',
										] ) }
										ref={
											i === currentIndex
												? selectedRef
												: undefined
										}
										onFocus={ () => {
											setSelectedSuggestion( i );
										} }
										onMouseDown={ () => {
											selectRule( i );
										} }
										role="option"
										tabIndex={ i }
										aria-selected={ i === currentIndex }
									>
										<TextHighlight
											text={ suggestion.label }
											highlight={ queryTerms }
										/>
									</div>
								) )
							) : (
								<div>
									{ __(
										'No results found',
										'content-control'
									) }
								</div>
							) }

							{ hasMore && (
								<div
									id={ `sug-${ showMoreIndex }` }
									className={ classNames(
										'cc-rule-engine-search__suggestion',
										{
											'is-selected':
												showMoreIndex === currentIndex,
										}
									) }
									ref={
										showMoreIndex === currentIndex
											? selectedRef
											: undefined
									}
									onFocus={ () =>
										setSelectedSuggestion( showMoreIndex )
									}
									onMouseDown={ ( event ) => {
										event.preventDefault();
										showMore();
									} }
									role="option"
									tabIndex={ showMoreIndex }
									aria-selected={
										showMoreIndex === currentIndex
									}
								>
									{ __(
										'Show more results',
										'content-control'
									) }
								</div>
							) }

							<div
								id={ `sug-${ upsellIndex }` }
								className={ classNames( [
									'cc-rule-engine-search__suggestion',
									'is-upsell',
									upsellIndex === currentIndex &&
										'is-selected',
								] ) }
								ref={
									upsellIndex === currentIndex
										? selectedRef
										: undefined
								}
								onFocus={ () => {
									setSelectedSuggestion( upsellIndex );
								} }
								onMouseDown={ () => {
									viewUpsell();
								} }
								role="option"
								tabIndex={ upsellIndex }
								aria-selected={ upsellIndex === currentIndex }
							>
								<strong>
									{ __(
										'Need more rules types?',
										'content-control'
									) }
								</strong>
							</div>
						</div>
					</Popover>
				) }
			</div>
		</KeyboardShortcuts>
	);
};

// @ts-ignore
const componentWithForward = forwardRef( Finder ) as typeof Finder;
export default componentWithForward;

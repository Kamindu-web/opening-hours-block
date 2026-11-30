const contains =
	( timestamp ) =>
	( { from, until } ) =>
		timestamp >= from && ( until === null || timestamp < until );

/**
 * Pick the status and weekday that apply at a given moment.
 *
 * The label is empty once the rendered data has run out, so a page that stayed
 * in a cache too long shows no status instead of a wrong one.
 *
 * @param {Object} data      Segments, days and validUntil from render.php.
 * @param {number} timestamp Unix time in seconds.
 * @return {{label: string, isOpen: boolean, today: string|null}} Current state.
 */
export function getViewState( data, timestamp ) {
	const { segments, days, validUntil } = data;
	const isInside = contains( timestamp );
	const segment =
		timestamp < validUntil ? segments.find( isInside ) : undefined;

	return {
		label: segment?.label ?? '',
		isOpen: segment?.open ?? false,
		today: days.find( isInside )?.day ?? null,
	};
}

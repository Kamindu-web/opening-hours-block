export const DAYS = [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ];
export const DEFAULT_RANGE = { open: '09:00', close: '17:00' };

export function getRanges( hours, day ) {
	return Array.isArray( hours?.[ day ] ) ? hours[ day ] : [];
}

export function setRanges( hours, day, ranges ) {
	return { ...hours, [ day ]: ranges };
}

export function updateRange( hours, day, index, changes ) {
	const ranges = getRanges( hours, day ).map( ( range, i ) =>
		i === index ? { ...range, ...changes } : range
	);
	return setRanges( hours, day, ranges );
}

export function addRange( hours, day ) {
	const ranges = [ ...getRanges( hours, day ), { ...DEFAULT_RANGE } ];
	return setRanges( hours, day, ranges );
}

export function removeRange( hours, day, index ) {
	const ranges = getRanges( hours, day ).filter( ( _, i ) => i !== index );
	return setRanges( hours, day, ranges );
}

export function copyToWeekdays( hours, source ) {
	const next = { ...hours };
	DAYS.slice( 0, 5 ).forEach( ( day ) => {
		next[ day ] = getRanges( hours, source ).map( ( range ) => ( {
			...range,
		} ) );
	} );
	return next;
}

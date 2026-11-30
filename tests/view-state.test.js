import { describe, expect, it } from 'vitest';
import { getViewState } from '../src/view-state';

const data = {
	segments: [
		{ from: 100, until: 200, open: true, label: 'Open' },
		{ from: 200, until: 400, open: false, label: 'Closed' },
	],
	days: [
		{ from: 0, until: 150, day: 'mon' },
		{ from: 150, until: 400, day: 'tue' },
	],
	validUntil: 300,
};

describe( 'getViewState', () => {
	it( 'switches exactly at the boundary', () => {
		expect( getViewState( data, 199.9 ).isOpen ).toBe( true );
		expect( getViewState( data, 200 ) ).toEqual( {
			label: 'Closed',
			isOpen: false,
			today: 'tue',
		} );
	} );

	it( 'shows nothing once the cached data is too old', () => {
		expect( getViewState( data, 300 ).label ).toBe( '' );
		expect( getViewState( data, 500 ).today ).toBeNull();
	} );

	it( 'supports a status that never changes', () => {
		const always = {
			...data,
			segments: [ { from: 100, until: null, open: true, label: '24h' } ],
		};
		expect( getViewState( always, 299 ).label ).toBe( '24h' );
	} );
} );

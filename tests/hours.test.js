import { describe, expect, it } from 'vitest';
import {
	addRange,
	copyToWeekdays,
	getRanges,
	removeRange,
	updateRange,
} from '../src/hours';

const hours = {
	mon: [
		{ open: '08:00', close: '12:00' },
		{ open: '13:00', close: '18:00' },
	],
	sat: [],
};

describe( 'hours', () => {
	it( 'treats a missing day as closed', () => {
		expect( getRanges( hours, 'sun' ) ).toEqual( [] );
		expect( getRanges( undefined, 'sun' ) ).toEqual( [] );
	} );

	it( 'updates one range without mutating the original', () => {
		const next = updateRange( hours, 'mon', 1, { close: '20:00' } );
		expect( next.mon[ 1 ] ).toEqual( { open: '13:00', close: '20:00' } );
		expect( next.mon[ 0 ] ).toBe( hours.mon[ 0 ] );
		expect( hours.mon[ 1 ].close ).toBe( '18:00' );
	} );

	it( 'adds and removes ranges', () => {
		expect( addRange( hours, 'sat' ).sat ).toHaveLength( 1 );
		expect( removeRange( hours, 'mon', 0 ).mon ).toEqual( [
			{ open: '13:00', close: '18:00' },
		] );
	} );

	it( 'copies a day to weekdays only, as separate objects', () => {
		const next = copyToWeekdays( hours, 'mon' );
		expect( next.fri ).toEqual( hours.mon );
		expect( next.fri[ 0 ] ).not.toBe( next.thu[ 0 ] );
		expect( next.sat ).toEqual( [] );
	} );
} );

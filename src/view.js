import { getContext, store } from '@wordpress/interactivity';
import { getViewState } from './view-state';

store( 'kamindu/opening-hours', {
	callbacks: {
		start() {
			const context = getContext();

			const tick = () => {
				const { label, isOpen, today } = getViewState(
					context,
					Date.now() / 1000
				);

				context.label = label;
				context.isOpen = isOpen;
				Object.keys( context.current ).forEach( ( day ) => {
					context.current[ day ] = day === today ? 'date' : null;
				} );
			};

			tick();
			const timer = setInterval( tick, 15000 );

			return () => clearInterval( timer );
		},
	},
} );

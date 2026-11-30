import { __, sprintf } from '@wordpress/i18n';
import {
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { closeSmall, copy, plus } from '@wordpress/icons';
import { getSettings, gmdateI18n } from '@wordpress/date';
import {
	DAYS,
	addRange,
	copyToWeekdays,
	getRanges,
	removeRange,
	updateRange,
} from './hours';
import './editor.scss';

const DAY_LABELS = {
	mon: __( 'Monday', 'opening-hours-block' ),
	tue: __( 'Tuesday', 'opening-hours-block' ),
	wed: __( 'Wednesday', 'opening-hours-block' ),
	thu: __( 'Thursday', 'opening-hours-block' ),
	fri: __( 'Friday', 'opening-hours-block' ),
	sat: __( 'Saturday', 'opening-hours-block' ),
	sun: __( 'Sunday', 'opening-hours-block' ),
};

function formatTime( time ) {
	return gmdateI18n( getSettings().formats.time, `2000-01-01T${ time }:00Z` );
}

function TimeInput( { label, value, onChange } ) {
	return (
		<input
			type="time"
			value={ value }
			aria-label={ label }
			onChange={ ( { target } ) => {
				// An incomplete time is an empty string; keep the last valid one.
				if ( target.value ) {
					onChange( target.value );
				}
			} }
		/>
	);
}

function DayEditor( { day, hours, onChange } ) {
	const label = DAY_LABELS[ day ];

	return (
		<>
			{ getRanges( hours, day ).map( ( { open, close }, index ) => (
				<div className="kd-hours__range" key={ index }>
					<TimeInput
						label={ sprintf(
							/* translators: %s: day of the week. */
							__( '%s opening time', 'opening-hours-block' ),
							label
						) }
						value={ open }
						onChange={ ( value ) =>
							onChange(
								updateRange( hours, day, index, {
									open: value,
								} )
							)
						}
					/>
					<span aria-hidden="true">–</span>
					<TimeInput
						label={ sprintf(
							/* translators: %s: day of the week. */
							__( '%s closing time', 'opening-hours-block' ),
							label
						) }
						value={ close }
						onChange={ ( value ) =>
							onChange(
								updateRange( hours, day, index, {
									close: value,
								} )
							)
						}
					/>
					<Button
						icon={ closeSmall }
						size="small"
						label={ sprintf(
							/* translators: %s: day of the week. */
							__( 'Remove %s hours', 'opening-hours-block' ),
							label
						) }
						onClick={ () =>
							onChange( removeRange( hours, day, index ) )
						}
					/>
				</div>
			) ) }
			<Button
				icon={ plus }
				size="small"
				label={ sprintf(
					/* translators: %s: day of the week. */
					__( 'Add %s hours', 'opening-hours-block' ),
					label
				) }
				onClick={ () => onChange( addRange( hours, day ) ) }
			/>
		</>
	);
}

function DayPreview( { ranges } ) {
	if ( ! ranges.length ) {
		return __( 'Closed', 'opening-hours-block' );
	}

	return ranges.map( ( { open, close }, index ) => (
		<span className="kd-hours__time" key={ index }>
			{ open === close
				? __( 'Open 24 hours', 'opening-hours-block' )
				: `${ formatTime( open ) } – ${ formatTime( close ) }` }
		</span>
	) );
}

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { hours, showStatus } = attributes;
	const blockProps = useBlockProps( { className: 'kd-hours' } );
	const setHours = ( next ) => setAttributes( { hours: next } );

	return (
		<>
			<BlockControls>
				<ToolbarGroup>
					<ToolbarButton
						icon={ copy }
						label={ __(
							'Copy Monday to weekdays',
							'opening-hours-block'
						) }
						onClick={ () =>
							setHours( copyToWeekdays( hours, 'mon' ) )
						}
					/>
				</ToolbarGroup>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'opening-hours-block' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show open/closed status',
							'opening-hours-block'
						) }
						help={ __(
							'Uses the time zone from Settings → General.',
							'opening-hours-block'
						) }
						checked={ showStatus }
						onChange={ ( value ) =>
							setAttributes( { showStatus: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ showStatus && (
					<p className="kd-hours__status">
						{ __(
							'Live status appears here on the site',
							'opening-hours-block'
						) }
					</p>
				) }
				<dl className="kd-hours__list">
					{ DAYS.map( ( day ) => (
						<div className="kd-hours__row" key={ day }>
							<dt>{ DAY_LABELS[ day ] }</dt>
							<dd>
								{ isSelected ? (
									<DayEditor
										day={ day }
										hours={ hours }
										onChange={ setHours }
									/>
								) : (
									<DayPreview
										ranges={ getRanges( hours, day ) }
									/>
								) }
							</dd>
						</div>
					) ) }
				</dl>
			</div>
		</>
	);
}

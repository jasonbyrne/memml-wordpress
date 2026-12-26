import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	ExternalLink,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';

import calendarMetadata from '../blocks/calendar/block.json';
import eventsMetadata from '../blocks/events/block.json';
import volunteersMetadata from '../blocks/volunteers/block.json';
import committeesMetadata from '../blocks/committees/block.json';
import fundraisingMetadata from '../blocks/fundraising/block.json';
import sponsorsMetadata from '../blocks/sponsors/block.json';

const editorConfig = window.memmlEditor || {};

const LayoutControl = ( { value, onChange } ) => (
	<SelectControl
		label={ __( 'Initially selected view', 'memml' ) }
		value={ value }
		options={ [
			{ label: __( 'Use site setting', 'memml' ), value: '' },
			{ label: __( 'List', 'memml' ), value: 'list' },
			{ label: __( 'Month', 'memml' ), value: 'month' },
		] }
		onChange={ onChange }
	/>
);

const PhoneViewControl = ( { value, onChange } ) => (
	<SelectControl
		label={ __( 'Month view on phones', 'memml' ) }
		help={ __(
			"On phones, Month view shows a compact grid with each day's items listed beneath it. Switch to List opens this calendar in List view on narrow screens instead; visitors can still choose Month.",
			'memml'
		) }
		value={ value }
		options={ [
			{ label: __( 'Use site setting', 'memml' ), value: '' },
			{ label: __( 'Switch to List', 'memml' ), value: 'list' },
			{ label: __( 'Keep Month', 'memml' ), value: 'month' },
		] }
		onChange={ onChange }
	/>
);

const ListStyleControl = ( { value, onChange } ) => (
	<SelectControl
		label={ __( 'List style', 'memml' ) }
		help={ __(
			'Cards arrange items in a grid; rows stack compact full-width items.',
			'memml'
		) }
		value={ value }
		options={ [
			{ label: __( 'Use site setting', 'memml' ), value: '' },
			{ label: __( 'Cards', 'memml' ), value: 'grid' },
			{ label: __( 'Compact rows', 'memml' ), value: 'rows' },
		] }
		onChange={ onChange }
	/>
);

const SubscribeControl = ( { value, onChange } ) => (
	<SelectControl
		label={ __( 'Subscription row', 'memml' ) }
		help={ __(
			'Google Calendar, Apple / Outlook, and RSS subscription links above the calendar.',
			'memml'
		) }
		value={ value }
		options={ [
			{ label: __( 'Use site setting', 'memml' ), value: '' },
			{ label: __( 'Show', 'memml' ), value: 'yes' },
			{ label: __( 'Hide', 'memml' ), value: 'no' },
		] }
		onChange={ onChange }
	/>
);

const VisitorControl = ( { label, help, value, onChange } ) => (
	<SelectControl
		label={ label }
		help={ help }
		value={ value }
		options={ [
			{ label: __( 'Use site setting', 'memml' ), value: '' },
			{ label: __( 'Show', 'memml' ), value: 'yes' },
			{ label: __( 'Hide', 'memml' ), value: 'no' },
		] }
		onChange={ onChange }
	/>
);

const getContentFields = ( kind ) => {
	const fields = [
		{ attribute: 'showImages', label: __( 'Images', 'memml' ) },
		{
			attribute: 'showDescriptions',
			label: __( 'Descriptions', 'memml' ),
		},
		{
			attribute: 'showItemCount',
			label: __( 'Item count above lists', 'memml' ),
		},
		{
			attribute: 'showDetails',
			label: __( 'Clickable details dialog', 'memml' ),
		},
		{
			attribute: 'showVenueCost',
			label: __( 'Venue, location, and cost', 'memml' ),
		},
	];

	if ( 'events' !== kind ) {
		fields.push( {
			attribute: 'showVolunteerAvailability',
			label: __( 'Volunteer availability', 'memml' ),
		} );
	}

	if ( 'volunteers' !== kind ) {
		fields.push( {
			attribute: 'showCancelledEvents',
			label: __( 'Cancelled events', 'memml' ),
		} );
	}

	return fields;
};

const getActionFields = ( kind ) => {
	const fields = [];

	if ( 'volunteers' !== kind ) {
		fields.push(
			{
				attribute: 'showRsvp',
				label: __( 'RSVP actions', 'memml' ),
			},
			{
				attribute: 'showRegistration',
				label: __( 'Registration actions', 'memml' ),
			},
			{
				attribute: 'showOnline',
				label: __( 'Join online actions', 'memml' ),
			},
			{
				attribute: 'showAddToCalendar',
				label: __( 'Add-to-calendar actions', 'memml' ),
			}
		);
	}

	fields.push( {
		attribute: 'showVolunteerSignup',
		label: __( 'Volunteer signup actions', 'memml' ),
	} );

	if ( 'volunteers' !== kind ) {
		fields.push( {
			attribute: 'showEventPage',
			label: __( 'View event page links', 'memml' ),
		} );
	}

	return fields;
};

const VisibilityPanel = ( { attributes, setAttributes, fields, title } ) => (
	<PanelBody title={ title }>
		{ fields.map( ( field ) => (
			<VisitorControl
				key={ field.attribute }
				label={ field.label }
				value={ attributes[ field.attribute ] }
				onChange={ ( value ) =>
					setAttributes( { [ field.attribute ]: value } )
				}
			/>
		) ) }
	</PanelBody>
);

const EMPTY_TEXT_ATTRIBUTES = {
	emptyMessage: '',
	emptyLinkUrl: '',
	emptyLinkLabel: '',
};

/**
 * Chooses what visitors see when the calendar has nothing upcoming.
 *
 * The message and link fields appear only for "Show a message"; choosing
 * anything else clears them so a hidden value never applies later.
 *
 * @param {Object}   props               Component props.
 * @param {Object}   props.attributes    Current block attributes.
 * @param {Function} props.setAttributes Block attribute setter.
 * @param {boolean}  props.isCombined    Whether the block shows both feeds.
 * @return {Element} Empty calendar panel.
 */
const EmptyStatePanel = ( { attributes, setAttributes, isCombined } ) => (
	<PanelBody title={ __( 'When nothing is upcoming', 'memml' ) }>
		<SelectControl
			label={ __( 'Empty calendar', 'memml' ) }
			help={
				isCombined
					? __(
							'Applies to Events and Volunteer Opportunities. A hidden feed leaves the switcher; the calendar disappears only when both are hidden. If Memml cannot be reached, visitors see a short unavailable note instead.',
							'memml'
					  )
					: __(
							'Hiding shows visitors nothing until something is upcoming. If Memml cannot be reached, visitors see a short unavailable note instead.',
							'memml'
					  )
			}
			value={ attributes.emptyState }
			options={ [
				{ label: __( 'Use site setting', 'memml' ), value: '' },
				{
					label: __( 'Show the standard message', 'memml' ),
					value: 'standard',
				},
				{ label: __( 'Show a message', 'memml' ), value: 'custom' },
				{ label: __( 'Hide the calendar', 'memml' ), value: 'hide' },
			] }
			onChange={ ( emptyState ) =>
				setAttributes(
					'custom' === emptyState
						? { emptyState }
						: { emptyState, ...EMPTY_TEXT_ATTRIBUTES }
				)
			}
		/>
		{ 'custom' === attributes.emptyState && (
			<>
				<TextControl
					label={ __( 'Message', 'memml' ) }
					help={ __(
						'Leave blank to use the site message, or the standard wording when there is none.',
						'memml'
					) }
					value={ attributes.emptyMessage }
					onChange={ ( emptyMessage ) =>
						setAttributes( { emptyMessage } )
					}
				/>
				<TextControl
					label={ __( 'Link address (optional)', 'memml' ) }
					help={ __(
						'A web address, an email address, or a page on this site such as /get-involved. Leave blank to use the site link.',
						'memml'
					) }
					value={ attributes.emptyLinkUrl }
					onChange={ ( emptyLinkUrl ) =>
						setAttributes( { emptyLinkUrl } )
					}
				/>
				<TextControl
					label={ __( 'Link text', 'memml' ) }
					placeholder={ __( 'Learn more', 'memml' ) }
					value={ attributes.emptyLinkLabel }
					onChange={ ( emptyLinkLabel ) =>
						setAttributes( { emptyLinkLabel } )
					}
				/>
			</>
		) }
	</PanelBody>
);

const PeriodControl = ( { value, onChange } ) => (
	<SelectControl
		label={ __( 'Initially selected list filter', 'memml' ) }
		value={ value }
		options={ [
			{ label: __( 'Use site setting', 'memml' ), value: '' },
			{ label: __( 'Upcoming', 'memml' ), value: 'upcoming' },
			{ label: __( 'Past', 'memml' ), value: 'past' },
		] }
		onChange={ onChange }
	/>
);

const LimitControl = ( { value, onChange } ) => {
	const usesSiteSetting = value < 0;

	return (
		<>
			<SelectControl
				label={ __( 'Maximum items in list view', 'memml' ) }
				value={ usesSiteSetting ? 'site' : 'custom' }
				options={ [
					{ label: __( 'Use site setting', 'memml' ), value: 'site' },
					{
						label: __( 'Set for this block', 'memml' ),
						value: 'custom',
					},
				] }
				onChange={ ( mode ) => onChange( mode === 'site' ? -1 : 0 ) }
			/>
			{ ! usesSiteSetting && (
				<RangeControl
					label={ __( 'Item limit', 'memml' ) }
					help={ __(
						'0 shows every item. Month view always shows every item.',
						'memml'
					) }
					value={ value }
					min={ 0 }
					max={ 50 }
					onChange={ ( limit ) => onChange( limit || 0 ) }
				/>
			) }
		</>
	);
};

const UrlKeyControl = ( { value, onChange } ) => (
	<TextControl
		label={ __( 'Share-link identifier', 'memml' ) }
		help={ __(
			'Optional. Use a short, unique identifier when a page contains more than one Memml calendar.',
			'memml'
		) }
		value={ value }
		onChange={ ( urlKey ) =>
			onChange( urlKey.toLowerCase().replace( /[^a-z0-9_-]/g, '' ) )
		}
	/>
);

/**
 * Sends the editor to the settings screen when no organization key is saved.
 *
 * @param {Object} props       Component props.
 * @param {string} props.icon  Placeholder icon.
 * @param {string} props.label Placeholder label.
 * @return {Element} Actionable setup placeholder.
 */
const SetupPlaceholder = ( { icon, label } ) => (
	<Placeholder
		icon={ icon }
		label={ label }
		instructions={ __(
			'No Memml organization key is saved yet, so this block will not display anything on the page.',
			'memml'
		) }
	>
		<ExternalLink href={ editorConfig.settingsUrl || '' }>
			{ __( 'Open Memml Calendar settings', 'memml' ) }
		</ExternalLink>
	</Placeholder>
);

/**
 * Shows the real front-end markup, using the same renderer visitors get.
 *
 * The preview is wrapped in Disabled so its links cannot navigate the editor
 * away from the post.
 *
 * @param {Object} props            Component props.
 * @param {string} props.name       Registered block name.
 * @param {Object} props.attributes Current block attributes.
 * @param {string} props.icon       Placeholder icon.
 * @param {string} props.label      Placeholder label.
 * @return {Element} Server-rendered preview or a setup placeholder.
 */
const CalendarPreview = ( { name, attributes, icon, label } ) => {
	if ( ! editorConfig.isConfigured ) {
		return <SetupPlaceholder icon={ icon } label={ label } />;
	}

	return (
		<Disabled>
			<ServerSideRender
				block={ name }
				attributes={ attributes }
				LoadingResponsePlaceholder={ () => (
					<Placeholder icon={ icon } label={ label }>
						<Spinner />
					</Placeholder>
				) }
				EmptyResponsePlaceholder={ () => (
					<Placeholder
						icon={ icon }
						label={ label }
						instructions={ __(
							'Memml returned nothing to display for these settings.',
							'memml'
						) }
					/>
				) }
				ErrorResponsePlaceholder={ () => (
					<Placeholder
						icon={ icon }
						label={ label }
						instructions={ __(
							'This preview could not be loaded. The calendar may still work on the published page.',
							'memml'
						) }
					/>
				) }
			/>
		</Disabled>
	);
};

const createFeedEdit = ( metadata, icon, label ) =>
	function FeedEdit( { attributes, setAttributes } ) {
		const kind = 'memml/events' === metadata.name ? 'events' : 'volunteers';

		return (
			<>
				<InspectorControls>
					<PanelBody title={ __( 'Calendar settings', 'memml' ) }>
						<LayoutControl
							value={ attributes.view }
							onChange={ ( view ) => setAttributes( { view } ) }
						/>
						<PhoneViewControl
							value={ attributes.phoneView }
							onChange={ ( phoneView ) =>
								setAttributes( { phoneView } )
							}
						/>
						<ListStyleControl
							value={ attributes.listStyle }
							onChange={ ( listStyle ) =>
								setAttributes( { listStyle } )
							}
						/>
						<PeriodControl
							value={ attributes.period }
							onChange={ ( period ) =>
								setAttributes( { period } )
							}
						/>
						<LimitControl
							value={ attributes.limit }
							onChange={ ( limit ) => setAttributes( { limit } ) }
						/>
						<UrlKeyControl
							value={ attributes.urlKey }
							onChange={ ( urlKey ) =>
								setAttributes( { urlKey } )
							}
						/>
					</PanelBody>
					<PanelBody title={ __( 'Visitor controls', 'memml' ) }>
						<VisitorControl
							label={ __( 'List/Month switcher', 'memml' ) }
							help={ __(
								'When hidden, the initially selected view stays fixed.',
								'memml'
							) }
							value={ attributes.layoutSwitcher }
							onChange={ ( layoutSwitcher ) =>
								setAttributes( { layoutSwitcher } )
							}
						/>
						<VisitorControl
							label={ __( 'Upcoming/Past switcher', 'memml' ) }
							help={ __(
								'When hidden, the initially selected list filter stays fixed.',
								'memml'
							) }
							value={ attributes.periodSwitcher }
							onChange={ ( periodSwitcher ) =>
								setAttributes( { periodSwitcher } )
							}
						/>
						<SubscribeControl
							value={ attributes.subscribe }
							onChange={ ( subscribe ) =>
								setAttributes( { subscribe } )
							}
						/>
					</PanelBody>
					<VisibilityPanel
						attributes={ attributes }
						setAttributes={ setAttributes }
						fields={ getContentFields( kind ) }
						title={ __( 'Content', 'memml' ) }
					/>
					<VisibilityPanel
						attributes={ attributes }
						setAttributes={ setAttributes }
						fields={ getActionFields( kind ) }
						title={ __( 'Actions', 'memml' ) }
					/>
					<EmptyStatePanel
						attributes={ attributes }
						setAttributes={ setAttributes }
						isCombined={ false }
					/>
				</InspectorControls>
				<div { ...useBlockProps() }>
					<CalendarPreview
						name={ metadata.name }
						attributes={ attributes }
						icon={ icon }
						label={ label }
					/>
				</div>
			</>
		);
	};

const CalendarEdit = ( { attributes, setAttributes } ) => (
	<>
		<InspectorControls>
			<PanelBody title={ __( 'Calendar settings', 'memml' ) }>
				<SelectControl
					label={ __( 'Initially selected calendar', 'memml' ) }
					value={ attributes.calendar }
					options={ [
						{ label: __( 'Use site setting', 'memml' ), value: '' },
						{ label: __( 'Events', 'memml' ), value: 'events' },
						{
							label: __( 'Volunteer Opportunities', 'memml' ),
							value: 'volunteers',
						},
					] }
					onChange={ ( calendar ) => setAttributes( { calendar } ) }
				/>
				<LayoutControl
					value={ attributes.view }
					onChange={ ( view ) => setAttributes( { view } ) }
				/>
				<PhoneViewControl
					value={ attributes.phoneView }
					onChange={ ( phoneView ) => setAttributes( { phoneView } ) }
				/>
				<ListStyleControl
					value={ attributes.listStyle }
					onChange={ ( listStyle ) => setAttributes( { listStyle } ) }
				/>
				<PeriodControl
					value={ attributes.period }
					onChange={ ( period ) => setAttributes( { period } ) }
				/>
				<LimitControl
					value={ attributes.limit }
					onChange={ ( limit ) => setAttributes( { limit } ) }
				/>
				<UrlKeyControl
					value={ attributes.urlKey }
					onChange={ ( urlKey ) => setAttributes( { urlKey } ) }
				/>
			</PanelBody>
			<PanelBody title={ __( 'Visitor controls', 'memml' ) }>
				<VisitorControl
					label={ __( 'Events/Volunteer switcher', 'memml' ) }
					help={ __(
						'When hidden, the initially selected calendar stays fixed.',
						'memml'
					) }
					value={ attributes.calendarSwitcher }
					onChange={ ( calendarSwitcher ) =>
						setAttributes( { calendarSwitcher } )
					}
				/>
				<VisitorControl
					label={ __( 'List/Month switcher', 'memml' ) }
					help={ __(
						'When hidden, the initially selected view stays fixed.',
						'memml'
					) }
					value={ attributes.layoutSwitcher }
					onChange={ ( layoutSwitcher ) =>
						setAttributes( { layoutSwitcher } )
					}
				/>
				<VisitorControl
					label={ __( 'Upcoming/Past switcher', 'memml' ) }
					help={ __(
						'When hidden, the initially selected list filter stays fixed.',
						'memml'
					) }
					value={ attributes.periodSwitcher }
					onChange={ ( periodSwitcher ) =>
						setAttributes( { periodSwitcher } )
					}
				/>
				<SubscribeControl
					value={ attributes.subscribe }
					onChange={ ( subscribe ) => setAttributes( { subscribe } ) }
				/>
			</PanelBody>
			<VisibilityPanel
				attributes={ attributes }
				setAttributes={ setAttributes }
				fields={ getContentFields( 'calendar' ) }
				title={ __( 'Content', 'memml' ) }
			/>
			<VisibilityPanel
				attributes={ attributes }
				setAttributes={ setAttributes }
				fields={ getActionFields( 'calendar' ) }
				title={ __( 'Actions', 'memml' ) }
			/>
			<EmptyStatePanel
				attributes={ attributes }
				setAttributes={ setAttributes }
				isCombined
			/>
		</InspectorControls>
		<div { ...useBlockProps() }>
			<CalendarPreview
				name={ calendarMetadata.name }
				attributes={ attributes }
				icon="calendar"
				label={ __( 'Memml Calendar', 'memml' ) }
			/>
		</div>
	</>
);

registerBlockType( calendarMetadata.name, {
	edit: CalendarEdit,
	save: () => null,
} );

registerBlockType( eventsMetadata.name, {
	edit: createFeedEdit(
		eventsMetadata,
		'calendar-alt',
		__( 'Memml Events', 'memml' )
	),
	save: () => null,
} );

registerBlockType( volunteersMetadata.name, {
	edit: createFeedEdit(
		volunteersMetadata,
		'groups',
		__( 'Memml Volunteers', 'memml' )
	),
	save: () => null,
} );

const CommitteesEdit = ( { attributes, setAttributes } ) => (
	<>
		<InspectorControls>
			<PanelBody title={ __( 'Committee settings', 'memml' ) }>
				<VisitorControl
					label={ __( 'Charter', 'memml' ) }
					help={ __(
						'The short description of the committee, when available.',
						'memml'
					) }
					value={ attributes.showCharter }
					onChange={ ( showCharter ) =>
						setAttributes( { showCharter } )
					}
				/>
				<VisitorControl
					label={ __( 'Vacant seats', 'memml' ) }
					help={ __(
						'When hidden, seats with no current holder are left off the roster.',
						'memml'
					) }
					value={ attributes.showVacantSeats }
					onChange={ ( showVacantSeats ) =>
						setAttributes( { showVacantSeats } )
					}
				/>
			</PanelBody>
		</InspectorControls>
		<div { ...useBlockProps() }>
			<CalendarPreview
				name={ committeesMetadata.name }
				attributes={ attributes }
				icon="groups"
				label={ __( 'Memml Committees', 'memml' ) }
			/>
		</div>
	</>
);

registerBlockType( committeesMetadata.name, {
	edit: CommitteesEdit,
	save: () => null,
} );

/**
 * Loads the projects Memml shares with the website.
 *
 * @return {Object} Projects, or null while loading, and the load error.
 */
const useProjects = () => {
	const [ state, setState ] = useState( { projects: null, error: '' } );

	useEffect( () => {
		let isCurrent = true;
		const update = ( next ) => isCurrent && setState( next );

		if ( editorConfig.isConfigured ) {
			apiFetch( { path: '/memml/v1/projects' } ).then(
				( projects ) => update( { projects, error: '' } ),
				( error ) =>
					update( {
						projects: [],
						error:
							error?.message ||
							__( 'Memml could not be reached.', 'memml' ),
					} )
			);
		}

		return () => {
			isCurrent = false;
		};
	}, [] );

	return state;
};

/**
 * Chooses which project the block shows. It is the block's only setting.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Selected project id.
 * @param {Function} props.onChange Selection setter.
 * @param {?Array}   props.projects Projects this block can show, or null while loading.
 * @param {string}   props.error    Why the projects could not be loaded.
 * @param {string}   props.help     Where a missing project is turned on in Memml.
 * @return {Element} Project control.
 */
const ProjectControl = ( { value, onChange, projects, error, help } ) => {
	const options = ( projects || [] ).map( ( project ) => ( {
		label: project.name,
		value: project.id,
	} ) );

	if ( value && ! options.some( ( option ) => option.value === value ) ) {
		options.unshift( {
			label: projects
				? __( 'Current project (not shared right now)', 'memml' )
				: __( 'Current project', 'memml' ),
			value,
		} );
	}

	options.unshift( {
		label: projects
			? __( 'Choose a project', 'memml' )
			: __( 'Loading projects…', 'memml' ),
		value: '',
	} );

	return (
		<SelectControl
			label={ __( 'Project', 'memml' ) }
			help={ error || help }
			value={ value }
			options={ options }
			onChange={ onChange }
		/>
	);
};

const createProjectEdit = ( metadata, content, icon, label, help ) =>
	function ProjectEdit( { attributes, setAttributes } ) {
		const { projects, error } = useProjects();
		const control = (
			<ProjectControl
				value={ attributes.project }
				onChange={ ( project ) => setAttributes( { project } ) }
				projects={
					projects &&
					projects.filter( ( project ) => project[ content ] )
				}
				error={ error }
				help={ help }
			/>
		);

		return (
			<>
				<InspectorControls>
					<PanelBody title={ __( 'Project', 'memml' ) }>
						{ control }
					</PanelBody>
				</InspectorControls>
				<div { ...useBlockProps() }>
					{ editorConfig.isConfigured && ! attributes.project ? (
						<Placeholder icon={ icon } label={ label }>
							{ control }
						</Placeholder>
					) : (
						<CalendarPreview
							name={ metadata.name }
							attributes={ attributes }
							icon={ icon }
							label={ label }
						/>
					) }
				</div>
			</>
		);
	};

registerBlockType( fundraisingMetadata.name, {
	edit: createProjectEdit(
		fundraisingMetadata,
		'fundraising',
		'chart-bar',
		__( 'Memml Fundraising', 'memml' ),
		__(
			'A project is listed once “Show this on our website” is on in its Memml settings. Changes in Memml take up to fifteen minutes.',
			'memml'
		)
	),
	save: () => null,
} );

registerBlockType( sponsorsMetadata.name, {
	edit: createProjectEdit(
		sponsorsMetadata,
		'sponsors',
		'awards',
		__( 'Memml Sponsors', 'memml' ),
		__(
			'A project is listed once it has a sponsor marked Paid in Memml, or “List our donors” is on in its settings. Changes in Memml take up to fifteen minutes.',
			'memml'
		)
	),
	save: () => null,
} );

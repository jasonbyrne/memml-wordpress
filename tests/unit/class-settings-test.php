<?php
/**
 * Settings unit tests.
 *
 * @package Memml
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Tests display-default migration and sanitization.
 */
final class Memml_Settings_Test extends TestCase {

	/**
	 * Saved option returned by the WordPress stub.
	 *
	 * @var array
	 */
	private $saved_options;

	/**
	 * Sets up Brain Monkey and shared WordPress functions.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->saved_options = array(
			'organization_key' => 'river-city-neighbors',
			'base_url'         => Memml_Feed_Client::DEFAULT_BASE_URL,
		);

		Functions\when( 'get_option' )->alias(
			function ( $name, $default_value = false ) {
				return Memml_Settings::OPTION_NAME === $name ? $this->saved_options : $default_value;
			}
		);
		Functions\when( 'wp_parse_args' )->alias(
			static function ( $args, $defaults ) {
				return array_merge( $defaults, (array) $args );
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return trim( (string) $value );
			}
		);
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'is_user_logged_in' )->justReturn( false );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( '__' )->returnArg();
		Functions\when( 'number_format_i18n' )->alias( 'strval' );
		Functions\when( '_n' )->alias(
			static function ( $single, $plural, $number ) {
				return 1 === (int) $number ? $single : $plural;
			}
		);
		Functions\when( 'untrailingslashit' )->alias(
			static function ( $value ) {
				return rtrim( (string) $value, '/' );
			}
		);
	}

	/**
	 * Tears down Brain Monkey.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Older saved options gain the new display defaults without a migration.
	 *
	 * @return void
	 */
	public function test_legacy_options_receive_complete_display_defaults() {
		$options = Memml_Settings::get_options();

		$this->assertSame( 'events', $options['default_calendar'] );
		$this->assertSame( 'list', $options['default_view'] );
		$this->assertSame( 'list', $options['phone_view'], 'Phones open Month calendars in List view by default.' );
		$this->assertSame( 'upcoming', $options['default_period'] );
		$this->assertSame( 'grid', $options['default_list_style'] );
		$this->assertSame( 0, $options['default_limit'] );
		$this->assertTrue( $options['calendar_switcher'] );
		$this->assertTrue( $options['layout_switcher'] );
		$this->assertTrue( $options['period_switcher'] );
		$this->assertTrue( $options['subscribe_links'] );

		foreach ( Memml_Renderer::VISIBILITY_PREFERENCES as $option_name => $attributes ) {
			unset( $attributes );
			$this->assertTrue( $options[ $option_name ], $option_name . ' should preserve existing output for legacy settings.' );
		}
	}

	/**
	 * Every display preference accepts and preserves its documented value.
	 *
	 * @return void
	 */
	public function test_sanitize_accepts_complete_display_defaults() {
		$settings = new Memml_Settings();
		$result   = $settings->sanitize(
			array(
				'organization_key'            => 'river-city-neighbors',
				'base_url'                    => Memml_Feed_Client::DEFAULT_BASE_URL,
				'default_calendar'            => 'volunteers',
				'default_view'                => 'month',
				'phone_view'                  => 'month',
				'default_period'              => 'past',
				'default_list_style'          => 'rows',
				'default_limit'               => '12',
				'calendar_switcher'           => '1',
				'layout_switcher'             => '1',
				'period_switcher'             => '1',
				'subscribe_links'             => '1',
				'show_images'                 => '1',
				'show_descriptions'           => '1',
				'show_item_count'             => '1',
				'show_details'                => '1',
				'show_venue_cost'             => '1',
				'show_volunteer_availability' => '1',
				'show_cancelled_events'       => '1',
				'show_rsvp'                   => '1',
				'show_registration'           => '1',
				'show_online'                 => '1',
				'show_volunteer_signup'       => '1',
				'show_add_to_calendar'        => '1',
				'show_event_page'             => '1',
			)
		);

		$this->assertSame( 'volunteers', $result['default_calendar'] );
		$this->assertSame( 'month', $result['default_view'] );
		$this->assertSame( 'month', $result['phone_view'] );
		$this->assertSame( 'past', $result['default_period'] );
		$this->assertSame( 'rows', $result['default_list_style'] );
		$this->assertSame( 12, $result['default_limit'] );
		$this->assertTrue( $result['calendar_switcher'] );
		$this->assertTrue( $result['layout_switcher'] );
		$this->assertTrue( $result['period_switcher'] );
		$this->assertTrue( $result['subscribe_links'] );

		foreach ( Memml_Renderer::VISIBILITY_PREFERENCES as $option_name => $attributes ) {
			unset( $attributes );
			$this->assertTrue( $result[ $option_name ] );
		}
	}

	/**
	 * Invalid values fall back to safe defaults and limits cannot be negative.
	 *
	 * @return void
	 */
	public function test_sanitize_rejects_invalid_display_defaults() {
		$settings = new Memml_Settings();
		$result   = $settings->sanitize(
			array(
				'organization_key'   => 'river-city-neighbors',
				'base_url'           => Memml_Feed_Client::DEFAULT_BASE_URL,
				'default_calendar'   => 'other',
				'default_view'       => 'agenda',
				'phone_view'         => 'agenda',
				'default_period'     => 'today',
				'default_list_style' => 'table',
				'default_limit'      => '-4',
			)
		);

		$this->assertSame( 'events', $result['default_calendar'] );
		$this->assertSame( 'list', $result['default_view'] );
		$this->assertSame( 'list', $result['phone_view'] );
		$this->assertSame( 'upcoming', $result['default_period'] );
		$this->assertSame( 'grid', $result['default_list_style'] );
		$this->assertSame( 0, $result['default_limit'] );
		$this->assertFalse( $result['calendar_switcher'] );
		$this->assertFalse( $result['layout_switcher'] );
		$this->assertFalse( $result['period_switcher'] );
		$this->assertFalse( $result['subscribe_links'] );

		foreach ( Memml_Renderer::VISIBILITY_PREFERENCES as $option_name => $attributes ) {
			unset( $attributes );
			$this->assertFalse( $result[ $option_name ] );
		}
	}

	/**
	 * The reset sections together cover every preference, and only those.
	 *
	 * @return void
	 */
	public function test_section_defaults_cover_every_preference() {
		$sections = Memml_Settings::get_section_defaults();
		$combined = array();

		foreach ( $sections as $defaults ) {
			$combined = array_merge( $combined, $defaults );
		}

		$saved = Memml_Settings::get_options();
		unset( $saved['organization_key'], $saved['base_url'], $saved['editors_can_manage'] );

		// The accent checkbox is a form-only field alongside the stored color.
		unset( $combined['accent_custom'] );

		$this->assertSame( array( 'display', 'content', 'empty', 'appearance' ), array_keys( $sections ) );
		$this->assertEqualsCanonicalizing( array_keys( $saved ), array_keys( $combined ) );
		$this->assertEqualsCanonicalizing( array_keys( Memml_Settings::sanitize_preferences( array() ) ), array_keys( $combined ) );
		$this->assertSame( 'grid', $sections['appearance']['default_list_style'] );
		$this->assertSame( 'light', $sections['appearance']['appearance_palette'] );
		$this->assertFalse( $sections['appearance']['accent_custom'] );
		$this->assertSame( Memml_Settings::DEFAULT_ACCENT, $sections['appearance']['accent_color'] );
		$this->assertSame( 'list', $sections['display']['default_view'] );
		$this->assertSame( 'list', $sections['display']['phone_view'] );
		$this->assertTrue( $sections['content']['show_event_page'] );
		$this->assertSame( 'standard', $sections['empty']['empty_events_mode'] );
		$this->assertSame( 'standard', $sections['empty']['empty_volunteers_mode'] );
		$this->assertSame( '', $sections['empty']['empty_volunteers_message'] );
	}

	/**
	 * Empty-calendar choices default to the standard message and reject junk.
	 *
	 * @return void
	 */
	public function test_sanitize_empty_states_per_feed() {
		$defaults = Memml_Settings::sanitize_preferences( array() );

		foreach ( Memml_Settings::EMPTY_STATE_FEEDS as $feed ) {
			$this->assertSame( 'standard', $defaults[ 'empty_' . $feed . '_mode' ] );
			$this->assertSame( '', $defaults[ 'empty_' . $feed . '_message' ] );
			$this->assertSame( '', $defaults[ 'empty_' . $feed . '_link_url' ] );
			$this->assertSame( '', $defaults[ 'empty_' . $feed . '_link_label' ] );
		}

		$result = Memml_Settings::sanitize_preferences(
			array(
				'empty_events_mode'           => 'custom',
				'empty_events_message'        => '  Our next events are being planned.  ',
				'empty_events_link_url'       => 'example.org/newsletter',
				'empty_events_link_label'     => str_repeat( 'a', 120 ),
				'empty_volunteers_mode'       => 'disappear',
				'empty_volunteers_message'    => array( 'not', 'text' ),
				'empty_volunteers_link_url'   => 'javascript:alert(1)',
				'empty_volunteers_link_label' => 'Sign up',
			)
		);

		$this->assertSame( 'custom', $result['empty_events_mode'] );
		$this->assertSame( 'Our next events are being planned.', $result['empty_events_message'] );
		$this->assertSame( 'https://example.org/newsletter', $result['empty_events_link_url'] );
		$this->assertSame( Memml_Settings::EMPTY_LINK_LABEL_MAX_LENGTH, strlen( $result['empty_events_link_label'] ) );
		$this->assertSame( 'standard', $result['empty_volunteers_mode'] );
		$this->assertSame( '', $result['empty_volunteers_message'] );
		$this->assertSame( '', $result['empty_volunteers_link_url'] );
		$this->assertSame( 'Sign up', $result['empty_volunteers_link_label'] );

		$hidden = Memml_Settings::sanitize_preferences( array( 'empty_volunteers_mode' => 'hide' ) );
		$this->assertSame( 'hide', $hidden['empty_volunteers_mode'] );
		$this->assertSame( 'standard', $hidden['empty_events_mode'] );

		$long = Memml_Settings::sanitize_empty_text( str_repeat( 'b', 900 ), Memml_Settings::EMPTY_MESSAGE_MAX_LENGTH );
		$this->assertSame( Memml_Settings::EMPTY_MESSAGE_MAX_LENGTH, strlen( $long ) );
	}

	/**
	 * Link addresses accept web addresses and paths on this site only.
	 *
	 * @return void
	 */
	public function test_empty_state_link_addresses() {
		$this->assertSame( 'https://example.org/join', Memml_Settings::sanitize_link_url( 'https://example.org/join' ) );
		$this->assertSame( 'http://example.org', Memml_Settings::sanitize_link_url( ' http://example.org ' ) );
		$this->assertSame( 'https://example.org/join', Memml_Settings::sanitize_link_url( 'example.org/join' ) );
		$this->assertSame( '/get-involved', Memml_Settings::sanitize_link_url( '/get-involved' ) );
		$this->assertSame( '', Memml_Settings::sanitize_link_url( '//elsewhere.example' ) );
		$this->assertSame( '', Memml_Settings::sanitize_link_url( 'javascript:alert(1)' ) );
		$this->assertSame( 'mailto:info@example.org', Memml_Settings::sanitize_link_url( 'mailto:info@example.org' ) );
		$this->assertSame( 'mailto:info@example.org', Memml_Settings::sanitize_link_url( 'info@example.org' ) );
		$this->assertSame( '', Memml_Settings::sanitize_link_url( 'mailto:' ) );
		$this->assertSame( '', Memml_Settings::sanitize_link_url( 'ftp://example.org/file' ) );
		$this->assertSame( '', Memml_Settings::sanitize_link_url( 'https://' ) );
		$this->assertSame( '', Memml_Settings::sanitize_link_url( '' ) );
		$this->assertSame( '', Memml_Settings::sanitize_link_url( array( 'https://example.org' ) ) );
	}

	/**
	 * Saved settings keep their option names and connection values.
	 *
	 * @return void
	 */
	public function test_sanitize_keeps_saved_option_shape() {
		$settings = new Memml_Settings();
		$result   = $settings->sanitize(
			array(
				'organization_key' => 'river-city-neighbors',
				'base_url'         => Memml_Feed_Client::DEFAULT_BASE_URL,
			)
		);

		$this->assertSame( 'river-city-neighbors', $result['organization_key'] );
		$this->assertSame( Memml_Feed_Client::DEFAULT_BASE_URL, $result['base_url'] );
		$this->assertEqualsCanonicalizing( array_keys( Memml_Settings::get_options() ), array_keys( $result ) );
	}

	/**
	 * Preview values replace preferences but never the saved connection.
	 *
	 * @return void
	 */
	public function test_preview_options_use_form_preferences_and_saved_connection() {
		$this->saved_options['show_images'] = true;

		$preview = Memml_Settings::get_preview_options(
			array(
				'organization_key'   => 'someone-else',
				'base_url'           => 'https://example.test',
				'default_view'       => 'month',
				'default_list_style' => 'rows',
				'default_limit'      => '3',
				'layout_switcher'    => '1',
			)
		);

		$this->assertSame( 'river-city-neighbors', $preview['organization_key'] );
		$this->assertSame( Memml_Feed_Client::DEFAULT_BASE_URL, $preview['base_url'] );
		$this->assertSame( 'month', $preview['default_view'] );
		$this->assertSame( 'rows', $preview['default_list_style'] );
		$this->assertSame( 3, $preview['default_limit'] );
		$this->assertTrue( $preview['layout_switcher'] );
		$this->assertFalse( $preview['period_switcher'], 'An unchecked box in the form previews as off.' );
		$this->assertFalse( $preview['show_images'] );
	}

	/**
	 * Without form values the preview uses the saved settings unchanged.
	 *
	 * @return void
	 */
	public function test_preview_options_default_to_saved_settings() {
		$this->saved_options['default_view'] = 'month';
		$this->saved_options['show_images']  = false;

		$this->assertSame( Memml_Settings::get_options(), Memml_Settings::get_preview_options( null ) );
		$this->assertSame( Memml_Settings::get_options(), Memml_Settings::get_preview_options( 'month' ) );
	}

	/**
	 * Only the three calendar blocks can be previewed.
	 *
	 * @return void
	 */
	public function test_preview_calendar_is_allow_listed() {
		$this->assertSame( 'events', Memml_Settings::get_preview_calendar( 'events' ) );
		$this->assertSame( 'volunteers', Memml_Settings::get_preview_calendar( 'volunteers' ) );
		$this->assertSame( 'calendar', Memml_Settings::get_preview_calendar( 'calendar' ) );
		$this->assertSame( 'calendar', Memml_Settings::get_preview_calendar( 'committees' ) );
		$this->assertSame( 'calendar', Memml_Settings::get_preview_calendar( array( 'events' ) ) );
	}

	/**
	 * Older saved options keep the current appearance.
	 *
	 * @return void
	 */
	public function test_legacy_options_keep_current_appearance() {
		$options = Memml_Settings::get_options();

		$this->assertSame( '', $options['accent_color'] );
		$this->assertSame( 'light', $options['appearance_palette'] );
		$this->assertSame( 'comfortable', $options['appearance_spacing'] );
		$this->assertSame( 'rounded', $options['appearance_corners'] );
		$this->assertSame( 'wide', $options['image_size'] );
	}

	/**
	 * Appearance presets accept their documented values and reject others.
	 *
	 * @return void
	 */
	public function test_sanitize_appearance_presets() {
		$valid = Memml_Settings::sanitize_preferences(
			array(
				'appearance_palette' => 'theme',
				'appearance_spacing' => 'compact',
				'appearance_corners' => 'square',
				'image_size'         => 'compact',
			)
		);

		$this->assertSame( 'theme', $valid['appearance_palette'] );
		$this->assertSame( 'compact', $valid['appearance_spacing'] );
		$this->assertSame( 'square', $valid['appearance_corners'] );
		$this->assertSame( 'compact', $valid['image_size'] );

		$invalid = Memml_Settings::sanitize_preferences(
			array(
				'appearance_palette' => 'dark',
				'appearance_spacing' => array( 'compact' ),
				'appearance_corners' => 'pill',
				'image_size'         => 'hidden',
			)
		);

		$this->assertSame( 'light', $invalid['appearance_palette'] );
		$this->assertSame( 'comfortable', $invalid['appearance_spacing'] );
		$this->assertSame( 'rounded', $invalid['appearance_corners'] );
		$this->assertSame( 'wide', $invalid['image_size'] );
	}

	/**
	 * A custom accent needs the checkbox and a six-digit hex color.
	 *
	 * @return void
	 */
	public function test_sanitize_accent_color_requires_opt_in_and_hex() {
		$accent = static function ( $input ) {
			return Memml_Settings::sanitize_preferences( $input )['accent_color'];
		};

		$this->assertSame(
			'#b91c1c',
			$accent(
				array(
					'accent_custom' => '1',
					'accent_color'  => '#B91C1C',
				)
			)
		);
		$this->assertSame( '', $accent( array( 'accent_color' => '#b91c1c' ) ) );
		$this->assertSame(
			'',
			$accent(
				array(
					'accent_custom' => '1',
					'accent_color'  => 'red',
				)
			)
		);
		$this->assertSame(
			'',
			$accent(
				array(
					'accent_custom' => '1',
					'accent_color'  => '#abc',
				)
			)
		);
		$this->assertSame(
			'',
			$accent(
				array(
					'accent_custom' => '1',
					'accent_color'  => '#b91c1c;}body{',
				)
			)
		);
	}

	/**
	 * Committees and projects are listed only once a page has shown them.
	 *
	 * @return void
	 */
	public function test_feed_statuses_list_optional_feeds_once_loaded() {
		$optional_loaded = false;

		Functions\when( 'get_transient' )->alias(
			static function ( $key ) use ( &$optional_loaded ) {
				$optional = array(
					'memml_feed_' . md5( 'https://memml.com/api/public/v1/river-city-neighbors/committees.json' ),
					'memml_feed_' . md5( 'https://memml.com/api/public/v1/river-city-neighbors/projects.json' ),
				);

				if ( in_array( $key, $optional, true ) && ! $optional_loaded ) {
					return false;
				}

				return array(
					'data'       => array( 'organization' => array( 'name' => 'River City Neighbors' ) ),
					'fetched_at' => time(),
					'expires_at' => time() + 600,
				);
			}
		);

		$client = new Memml_Feed_Client();

		self::assertSame( array( 'events', 'volunteers' ), array_keys( Memml_Settings::get_feed_statuses( $client, 'river-city-neighbors' ) ) );

		$optional_loaded = true;

		self::assertSame( array( 'events', 'volunteers', 'committees', 'projects' ), array_keys( Memml_Settings::get_feed_statuses( $client, 'river-city-neighbors' ) ) );
	}

	/**
	 * Refresh all covers the listed feeds; a single refresh covers known feeds only.
	 *
	 * @return void
	 */
	public function test_refresh_feeds_requested() {
		$statuses = array(
			'events'     => array(),
			'volunteers' => array(),
		);

		self::assertSame( array( 'events', 'volunteers' ), Memml_Settings::get_refresh_feeds( 'all', $statuses ) );
		self::assertSame( array( 'volunteers' ), Memml_Settings::get_refresh_feeds( 'volunteers', $statuses ) );
		self::assertSame( array( 'committees' ), Memml_Settings::get_refresh_feeds( 'committees', $statuses ) );
		self::assertSame( array(), Memml_Settings::get_refresh_feeds( 'sponsors', $statuses ) );
	}

	/**
	 * Every status has a plain-language label and summary without cache jargon.
	 *
	 * @return void
	 */
	public function test_feed_status_descriptions_use_plain_language() {
		Functions\when( '__' )->returnArg();
		Functions\when( 'human_time_diff' )->justReturn( '5 mins' );

		$labels = array();

		foreach ( array( 'fresh', 'cached', 'stale', 'error', 'not_loaded' ) as $state ) {
			$description = Memml_Settings::describe_feed_status(
				array(
					'state'      => $state,
					'fetched_at' => 'not_loaded' === $state ? 0 : 1800000000 - 300,
				),
				1800000000
			);

			self::assertNotSame( '', $description['label'] );
			self::assertStringNotContainsStringIgnoringCase( 'cache', $description['label'] . $description['summary'] );
			$labels[] = $description['label'];
		}

		self::assertCount( 5, array_unique( $labels ) );
		self::assertStringContainsString(
			'5 mins ago',
			Memml_Settings::describe_feed_status(
				array(
					'state'      => 'stale',
					'fetched_at' => 1,
				),
				1800000000
			)['summary']
		);
	}

	/**
	 * Administrators always manage the calendar; Editors only when an administrator allows it.
	 *
	 * @return void
	 */
	public function test_capability_granted_to_administrators_and_opted_in_editors() {
		$capability    = array( Memml_Settings::CAPABILITY );
		$administrator = (object) array( 'roles' => array( 'administrator' ) );
		$editor        = (object) array( 'roles' => array( 'editor' ) );
		$author        = (object) array( 'roles' => array( 'author' ) );
		$admin_caps    = array( 'manage_options' => true );
		$editor_caps   = array( 'edit_others_posts' => true );

		$this->assertTrue( Memml_Settings::grant_capability( $admin_caps, $capability, array(), $administrator )[ Memml_Settings::CAPABILITY ] );
		$this->assertArrayNotHasKey( Memml_Settings::CAPABILITY, Memml_Settings::grant_capability( $editor_caps, $capability, array(), $editor ) );
		$this->assertFalse( Memml_Settings::get_options()['editors_can_manage'], 'Editors are not managers by default.' );

		$this->saved_options['editors_can_manage'] = true;

		$this->assertTrue( Memml_Settings::grant_capability( $editor_caps, $capability, array(), $editor )[ Memml_Settings::CAPABILITY ] );
		$this->assertArrayNotHasKey( Memml_Settings::CAPABILITY, Memml_Settings::grant_capability( array(), $capability, array(), $author ) );

		// An explicit denial, such as one set with a role editor plugin, wins.
		$denied = Memml_Settings::grant_capability( array( Memml_Settings::CAPABILITY => false ) + $editor_caps, $capability, array(), $editor );
		$this->assertFalse( $denied[ Memml_Settings::CAPABILITY ] );

		// Other capability checks are untouched.
		$this->assertSame( $admin_caps, Memml_Settings::grant_capability( $admin_caps, array( 'edit_posts' ), array(), $administrator ) );
		$this->assertSame( Memml_Settings::CAPABILITY, Memml_Settings::get_capability() );
	}

	/**
	 * Calendar managers who are not administrators cannot change the connection.
	 *
	 * @return void
	 */
	public function test_managers_keep_the_saved_connection() {
		$this->saved_options['editors_can_manage'] = true;
		$input                                     = array(
			'organization_key'   => 'another-organization',
			'base_url'           => 'https://staging.memml.example',
			'editors_can_manage' => '',
			'default_view'       => 'month',
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		$result = ( new Memml_Settings() )->sanitize( $input );

		$this->assertSame( 'river-city-neighbors', $result['organization_key'] );
		$this->assertSame( Memml_Feed_Client::DEFAULT_BASE_URL, $result['base_url'] );
		$this->assertTrue( $result['editors_can_manage'] );
		$this->assertSame( 'month', $result['default_view'], 'Managers still change display preferences.' );

		// Administrators can change who manages the calendar.
		Functions\when( 'current_user_can' )->alias(
			static function ( $capability ) {
				return 'manage_options' === $capability;
			}
		);
		$result = ( new Memml_Settings() )->sanitize(
			array(
				'organization_key' => 'river-city-neighbors',
				'base_url'         => Memml_Feed_Client::DEFAULT_BASE_URL,
			)
		);
		$this->assertFalse( $result['editors_can_manage'] );

		// WP-CLI and code without a logged-in user are trusted.
		Functions\when( 'is_user_logged_in' )->justReturn( false );
		Functions\when( 'current_user_can' )->justReturn( false );
		$result = ( new Memml_Settings() )->sanitize(
			array(
				'organization_key'   => 'river-city-neighbors',
				'base_url'           => Memml_Feed_Client::DEFAULT_BASE_URL,
				'editors_can_manage' => '1',
			)
		);
		$this->assertTrue( $result['editors_can_manage'] );
	}

	/**
	 * The Connected panel summarizes whichever feeds have loaded.
	 *
	 * @return void
	 */
	public function test_connection_summary_describes_loaded_feeds() {
		$status = static function ( $state, $count, $error = null ) {
			return array(
				'state'        => $state,
				'organization' => null === $count ? '' : 'River City Neighbors',
				'timezone'     => null === $count ? '' : 'America/New_York',
				'item_count'   => $count,
				'error'        => $error,
			);
		};

		$summary = Memml_Settings::get_connection_summary(
			array(
				'events'     => $status( 'fresh', 12 ),
				'volunteers' => $status( 'stale', 3, 'Memml did not respond.' ),
				'committees' => $status( 'cached', 0 ),
			)
		);

		$this->assertSame( 'connected', $summary['state'] );
		$this->assertSame( 'River City Neighbors', $summary['organization'] );
		$this->assertSame( 'America/New_York', $summary['timezone'] );
		$this->assertSame(
			array(
				'events'     => 12,
				'volunteers' => 3,
				'committees' => 0,
			),
			$summary['feeds']
		);

		$failed = Memml_Settings::get_connection_summary(
			array(
				'events'     => $status( 'error', null, 'The Memml organization was not found.' ),
				'volunteers' => $status( 'not_loaded', null ),
			)
		);
		$this->assertSame( 'failed', $failed['state'] );
		$this->assertSame( 'The Memml organization was not found.', $failed['error'] );

		$this->assertSame( 'unknown', Memml_Settings::get_connection_summary( array( 'events' => $status( 'not_loaded', null ) ) )['state'] );
		$this->assertSame( 'unknown', Memml_Settings::get_connection_summary( array() )['state'] );
	}

	/**
	 * Test connection names the organization, timezone, and item counts.
	 *
	 * @return void
	 */
	public function test_connection_test_describes_the_organization() {
		$events     = array(
			'data' => array(
				'organization' => array(
					'name'     => 'River City Neighbors',
					'timezone' => 'America/New_York',
				),
				'events'       => array( array(), array() ),
			),
		);
		$volunteers = array( 'data' => array( 'volunteerOpportunities' => array( array() ) ) );

		$this->assertSame(
			'Connected to River City Neighbors (America/New_York): 2 events, 1 volunteer opportunity.',
			Memml_Settings::describe_connection( $events, $volunteers )
		);
		$this->assertSame(
			'Connected to River City Neighbors (America/New_York): 2 events.',
			Memml_Settings::describe_connection( $events, new WP_Error( 'memml_http_error', 'Unavailable.' ) )
		);

		unset( $events['data']['organization']['timezone'] );
		$events['data']['events'] = array( array() );
		$this->assertSame( 'Connected to River City Neighbors: 1 event, 1 volunteer opportunity.', Memml_Settings::describe_connection( $events, $volunteers ) );
	}
}

<?php
/**
 * Main plugin integration.
 *
 * @package Memml
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires plugin services into WordPress.
 */
final class Memml_Plugin {

	/**
	 * Settings controller.
	 *
	 * @var Memml_Settings
	 */
	private $settings;

	/**
	 * Public feed renderer.
	 *
	 * @var Memml_Renderer
	 */
	private $renderer;

	/**
	 * Project fundraising and sponsors renderer.
	 *
	 * @var Memml_Project_Renderer
	 */
	private $project_renderer;

	/**
	 * Full-page cache compatibility.
	 *
	 * @var Memml_Page_Cache
	 */
	private $page_cache;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings         = new Memml_Settings();
		$this->renderer         = new Memml_Renderer();
		$this->project_renderer = new Memml_Project_Renderer( $this->renderer );
		$this->page_cache       = new Memml_Page_Cache();
	}

	/**
	 * Registers plugin hooks.
	 *
	 * @return void
	 */
	public function register() {
		$this->settings->register();
		$this->page_cache->register();
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this->renderer, 'register_assets' ) );
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_frontend_assets' ) );
		add_shortcode( 'memml_calendar', array( $this, 'render_calendar_shortcode' ) );
		add_shortcode( 'memml_events', array( $this->renderer, 'render_events' ) );
		add_shortcode( 'memml_volunteers', array( $this->renderer, 'render_volunteers' ) );
		add_shortcode( 'memml_committees', array( $this, 'render_committees_shortcode' ) );
		add_shortcode( 'memml_fundraising', array( $this->project_renderer, 'render_fundraising' ) );
		add_shortcode( 'memml_sponsors', array( $this->project_renderer, 'render_sponsors' ) );
		add_action( 'rest_api_init', array( $this->project_renderer, 'register_rest_route' ) );
	}

	/**
	 * Renders the committees shortcode.
	 *
	 * @param array|string $attributes Shortcode attributes.
	 * @return string
	 */
	public function render_committees_shortcode( $attributes ) {
		$attributes = shortcode_atts(
			array(
				'show_charter'      => '',
				'show_vacant_seats' => '',
			),
			is_array( $attributes ) ? $attributes : array(),
			'memml_committees'
		);

		return $this->renderer->render_committees( $attributes );
	}

	/**
	 * Enqueues front-end assets early when the current post uses Memml Calendar.
	 *
	 * Render callbacks also enqueue as a fallback for non-post contexts.
	 *
	 * @return void
	 */
	public function maybe_enqueue_frontend_assets() {
		global $post;

		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$content        = $post->post_content;
		$uses_block     = has_block( 'memml/calendar', $post ) ||
			has_block( 'memml/events', $post ) ||
			has_block( 'memml/volunteers', $post ) ||
			has_block( 'memml/committees', $post ) ||
			has_block( 'memml/fundraising', $post ) ||
			has_block( 'memml/sponsors', $post );
		$uses_shortcode = has_shortcode( $content, 'memml_calendar' ) ||
			has_shortcode( $content, 'memml_events' ) ||
			has_shortcode( $content, 'memml_volunteers' ) ||
			has_shortcode( $content, 'memml_committees' ) ||
			has_shortcode( $content, 'memml_fundraising' ) ||
			has_shortcode( $content, 'memml_sponsors' );

		if ( $uses_block || $uses_shortcode ) {
			$this->renderer->enqueue_assets();
		}
	}

	/**
	 * Loads translations for copies installed outside WordPress.org.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'memml',
			false,
			dirname( plugin_basename( MEMML_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * Registers the editor bundle and dynamic blocks.
	 *
	 * @return void
	 */
	public function register_blocks() {
		$asset_path = MEMML_PLUGIN_DIR . 'build/index.asset.php';
		$asset      = file_exists( $asset_path )
			? require $asset_path
			: array(
				'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-i18n' ),
				'version'      => MEMML_VERSION,
			);

		wp_register_script(
			'memml-block-editor',
			MEMML_PLUGIN_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);
		wp_set_script_translations( 'memml-block-editor', 'memml', MEMML_PLUGIN_DIR . 'languages' );

		$options = Memml_Settings::get_options();

		wp_add_inline_script(
			'memml-block-editor',
			'window.memmlEditor = ' . wp_json_encode(
				array(
					'isConfigured'    => '' !== $options['organization_key'],
					'organizationKey' => $options['organization_key'],
					'settingsUrl'     => Memml_Settings::get_page_url(),
				)
			) . ';',
			'before'
		);

		register_block_type(
			MEMML_PLUGIN_DIR . 'blocks/calendar',
			array( 'render_callback' => array( $this, 'render_calendar_block' ) )
		);
		register_block_type(
			MEMML_PLUGIN_DIR . 'blocks/events',
			array( 'render_callback' => array( $this->renderer, 'render_events' ) )
		);
		register_block_type(
			MEMML_PLUGIN_DIR . 'blocks/volunteers',
			array( 'render_callback' => array( $this->renderer, 'render_volunteers' ) )
		);
		register_block_type(
			MEMML_PLUGIN_DIR . 'blocks/committees',
			array( 'render_callback' => array( $this->renderer, 'render_committees' ) )
		);
		register_block_type(
			MEMML_PLUGIN_DIR . 'blocks/fundraising',
			array( 'render_callback' => array( $this->project_renderer, 'render_fundraising' ) )
		);
		register_block_type(
			MEMML_PLUGIN_DIR . 'blocks/sponsors',
			array( 'render_callback' => array( $this->project_renderer, 'render_sponsors' ) )
		);
	}

	/**
	 * Renders the shared calendar block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_calendar_block( $attributes ) {
		$calendar          = isset( $attributes['calendar'] ) ? $attributes['calendar'] : '';
		$layout            = isset( $attributes['view'] ) ? $attributes['view'] : '';
		$period            = isset( $attributes['period'] ) ? $attributes['period'] : '';
		$url_key           = isset( $attributes['urlKey'] ) ? $attributes['urlKey'] : '';
		$limit             = isset( $attributes['limit'] ) ? $attributes['limit'] : '';
		$list_style        = isset( $attributes['listStyle'] ) ? $attributes['listStyle'] : '';
		$subscribe         = isset( $attributes['subscribe'] ) ? $attributes['subscribe'] : null;
		$layout_switcher   = isset( $attributes['layoutSwitcher'] ) ? $attributes['layoutSwitcher'] : null;
		$period_switcher   = isset( $attributes['periodSwitcher'] ) ? $attributes['periodSwitcher'] : null;
		$calendar_switcher = isset( $attributes['calendarSwitcher'] ) ? $attributes['calendarSwitcher'] : null;

		return $this->renderer->render_calendar( $calendar, $layout, $period, $url_key, $limit, $list_style, $subscribe, $layout_switcher, $period_switcher, $calendar_switcher, $attributes );
	}

	/**
	 * Renders the shared calendar shortcode.
	 *
	 * @param array|string $attributes Shortcode attributes.
	 * @return string
	 */
	public function render_calendar_shortcode( $attributes ) {
		$attributes = shortcode_atts(
			array(
				'calendar'                    => '',
				'calendar_switcher'           => '',
				'empty_link_label'            => '',
				'empty_link_url'              => '',
				'empty_message'               => '',
				'empty_state'                 => '',
				'layout_switcher'             => '',
				'limit'                       => '',
				'list_style'                  => '',
				'period'                      => '',
				'period_switcher'             => '',
				'phone_view'                  => '',
				'show_add_to_calendar'        => '',
				'show_cancelled_events'       => '',
				'show_descriptions'           => '',
				'show_details'                => '',
				'show_event_page'             => '',
				'show_images'                 => '',
				'show_item_count'             => '',
				'show_online'                 => '',
				'show_registration'           => '',
				'show_rsvp'                   => '',
				'show_venue_cost'             => '',
				'show_volunteer_availability' => '',
				'show_volunteer_signup'       => '',
				'subscribe'                   => '',
				'url_key'                     => '',
				'view'                        => '',
			),
			is_array( $attributes ) ? $attributes : array(),
			'memml_calendar'
		);

		return $this->renderer->render_calendar(
			$attributes['calendar'],
			$attributes['view'],
			$attributes['period'],
			$attributes['url_key'],
			$attributes['limit'],
			$attributes['list_style'],
			$attributes['subscribe'],
			$attributes['layout_switcher'],
			$attributes['period_switcher'],
			$attributes['calendar_switcher'],
			$attributes
		);
	}
}

<?php
/**
 * Project fundraising and sponsors rendering.
 *
 * @package Memml
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders one Memml project's fundraising progress or sponsors.
 *
 * Both come from the same feed, and Memml decides what is in it. When there is
 * nothing to show, visitors see nothing and signed-in editors see why.
 */
final class Memml_Project_Renderer {

	/**
	 * Currency symbols written before an amount.
	 */
	const CURRENCY_SYMBOLS = array(
		'USD' => '$',
		'CAD' => 'CA$',
		'AUD' => 'A$',
		'NZD' => 'NZ$',
		'GBP' => '£',
		'EUR' => '€',
	);

	/**
	 * Shared feed renderer.
	 *
	 * @var Memml_Renderer
	 */
	private $renderer;

	/**
	 * Constructor.
	 *
	 * @param Memml_Renderer $renderer Shared feed renderer.
	 */
	public function __construct( $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Renders a project's fundraising progress.
	 *
	 * @param array|string $attributes Block or shortcode attributes.
	 * @return string
	 */
	public function render_fundraising( $attributes = array() ) {
		$project = $this->find_project( $attributes );

		if ( is_wp_error( $project ) ) {
			return $this->render_editor_note( $project->get_error_message() );
		}

		$markup = isset( $project['fundraising'] ) && is_array( $project['fundraising'] )
			? $this->render_progress( $project )
			: '';

		if ( '' === $markup ) {
			return $this->render_editor_note(
				__( 'Memml isn’t sharing this project’s fundraising. In Memml, open the project’s settings and turn on “Show this on our website”. A cancelled project shows nothing.', 'memml' )
			);
		}

		return $this->wrap( $markup, 'fundraising' );
	}

	/**
	 * Renders a project's sponsors, then its donors when Memml lists them.
	 *
	 * @param array|string $attributes Block or shortcode attributes.
	 * @return string
	 */
	public function render_sponsors( $attributes = array() ) {
		$project = $this->find_project( $attributes );

		if ( is_wp_error( $project ) ) {
			return $this->render_editor_note( $project->get_error_message() );
		}

		$markup = $this->render_sponsor_levels( $project ) .
			$this->render_donors( $project ) .
			$this->render_button( isset( $project['sponsorSignupUrl'] ) ? $project['sponsorSignupUrl'] : '', __( 'Become a sponsor', 'memml' ) );

		if ( '' === $markup ) {
			return $this->render_editor_note(
				__( 'Memml lists no sponsors or donors for this project. A sponsor appears once it is marked Paid in Memml, unless it is marked “Don’t list publicly”. Donors appear while “List our donors” is on in the project’s settings.', 'memml' )
			);
		}

		return $this->wrap( $markup, 'sponsors' );
	}

	/**
	 * Registers the list of projects the block editor offers.
	 *
	 * @return void
	 */
	public function register_rest_route() {
		register_rest_route(
			'memml/v1',
			'/projects',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_project_choices' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Lists the projects in the feed and which block each one has content for.
	 *
	 * @return array|WP_Error
	 */
	public function get_project_choices() {
		$projects = $this->get_projects();

		if ( is_wp_error( $projects ) ) {
			return new WP_Error( $projects->get_error_code(), $projects->get_error_message(), array( 'status' => 502 ) );
		}

		$choices = array();

		foreach ( $projects as $project ) {
			if ( empty( $project['id'] ) || empty( $project['name'] ) ) {
				continue;
			}

			$choices[] = array(
				'id'          => (string) $project['id'],
				'name'        => (string) $project['name'],
				'fundraising' => ! empty( $project['fundraising'] ),
				'sponsors'    => ! empty( $project['sponsors'] ) || ! empty( $project['donors'] ) || ! empty( $project['sponsorSignupUrl'] ),
			);
		}

		return $choices;
	}

	/**
	 * Gets every project in the feed.
	 *
	 * @return array|WP_Error
	 */
	private function get_projects() {
		$result = $this->renderer->get_client_result( 'projects' );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return isset( $result['data']['projects'] ) && is_array( $result['data']['projects'] )
			? array_values( array_filter( $result['data']['projects'], 'is_array' ) )
			: array();
	}

	/**
	 * Finds the project a block or shortcode names.
	 *
	 * @param array|string $attributes Block or shortcode attributes.
	 * @return array|WP_Error Project, or why there is none, worded for an editor.
	 */
	private function find_project( $attributes ) {
		$this->renderer->enqueue_assets();

		$project_id = $this->get_project_id( $attributes );

		if ( '' === $project_id ) {
			return new WP_Error(
				'memml_missing_project',
				__( 'No project is chosen. Choose one in the block, or copy the whole code from the project in Memml.', 'memml' )
			);
		}

		$projects = $this->get_projects();

		if ( is_wp_error( $projects ) ) {
			return $projects;
		}

		foreach ( $projects as $project ) {
			if ( isset( $project['id'] ) && strtolower( (string) $project['id'] ) === $project_id ) {
				return $project;
			}
		}

		// An unlisted project is empty rather than an error, so each block can say what to change in Memml.
		return array();
	}

	/**
	 * Gets the project's Memml id from block or shortcode attributes.
	 *
	 * The id is picked out of the value, because a code pasted from an email
	 * or a word processor can arrive with curly quotes around it.
	 *
	 * @param array|string $attributes Block or shortcode attributes.
	 * @return string Lowercase id, or ''.
	 */
	private function get_project_id( $attributes ) {
		$value = is_array( $attributes ) && isset( $attributes['project'] ) && is_scalar( $attributes['project'] )
			? (string) $attributes['project']
			: '';

		return preg_match( '/[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}/i', $value, $matches ) ? strtolower( $matches[0] ) : '';
	}

	/**
	 * Renders the name, amounts, bar, date, and each button with its note.
	 *
	 * The wording matches the preview in the project's Memml settings.
	 *
	 * @param array $project Project feed record.
	 * @return string Markup, or '' when the feed has no amount to show.
	 */
	private function render_progress( $project ) {
		$fundraising = $project['fundraising'];
		$raised      = $this->get_amount( $fundraising, 'raisedAmount' );

		if ( null === $raised ) {
			return '';
		}

		$pledged  = (float) $this->get_amount( $fundraising, 'pledgedAmount' );
		$goal     = (float) $this->get_amount( $fundraising, 'goalAmount' );
		$currency = isset( $fundraising['currency'] ) ? (string) $fundraising['currency'] : '';
		$together = round( $raised + $pledged, 2 );
		$markup   = empty( $project['name'] )
			? ''
			: '<h3 class="memml-calendar__title">' . esc_html( (string) $project['name'] ) . '</h3>';

		$markup .= '<p class="memml-calendar__fundraising-total">' . esc_html( $this->describe_total( $raised, $pledged, $goal, $currency ) ) . '</p>';

		if ( $goal > 0 && $together >= $goal ) {
			$markup .= '<p class="memml-calendar__fundraising-reached">' . esc_html(
				$raised >= $goal
					? __( 'Goal reached', 'memml' )
					: __( 'Goal reached, counting what is pledged', 'memml' )
			) . '</p>';
		}

		if ( $goal > 0 ) {
			$markup .= $this->render_bar( $raised, $pledged, $goal );
		}

		if ( $pledged > 0 ) {
			$markup .= '<p class="memml-calendar__fundraising-detail">' . esc_html(
				sprintf(
					/* translators: 1: Amount received, such as "$18,400", 2: Amount promised but not received. */
					__( '%1$s raised, %2$s pledged', 'memml' ),
					$this->format_money( $raised, $currency ),
					$this->format_money( $pledged, $currency )
				)
			) . '</p>';
		}

		$markup .= $this->render_as_of( isset( $fundraising['asOf'] ) ? $fundraising['asOf'] : '' );

		foreach ( $this->get_actions( $fundraising ) as $action ) {
			$markup .= $this->render_action( $action );
		}

		return $markup;
	}

	/**
	 * Gets what the project asks visitors to do, in the order to show it.
	 *
	 * An empty "actions" list means nothing, as for a completed project. Only a
	 * feed saved before Memml sent that list falls back to the one older action.
	 *
	 * @param array $fundraising Fundraising feed record.
	 * @return array[] Actions, each with a url, a label, and a note.
	 */
	private function get_actions( $fundraising ) {
		if ( isset( $fundraising['actions'] ) && is_array( $fundraising['actions'] ) ) {
			return array_filter( $fundraising['actions'], 'is_array' );
		}

		$action = isset( $fundraising['action'] ) && is_array( $fundraising['action'] ) ? $fundraising['action'] : array();

		return array( array_merge( $action, array( 'note' => isset( $fundraising['note'] ) ? $fundraising['note'] : null ) ) );
	}

	/**
	 * Renders one button with its own note under it.
	 *
	 * The two stay together because a note is true of its button only: a pledge's
	 * promise not to ask yet would be wrong beside Donate. An action can have a
	 * note and no address, such as how to give by check.
	 *
	 * @param array $action Action from the feed.
	 * @return string Markup, or '' when there is nothing to show.
	 */
	private function render_action( $action ) {
		$markup = $this->render_button(
			isset( $action['url'] ) ? $action['url'] : '',
			isset( $action['label'] ) ? $action['label'] : ''
		);

		if ( ! empty( $action['note'] ) && is_string( $action['note'] ) ) {
			$markup .= '<p class="memml-calendar__fundraising-note">' . esc_html( $action['note'] ) . '</p>';
		}

		return '' === $markup ? '' : '<div class="memml-calendar__fundraising-action">' . $markup . '</div>';
	}

	/**
	 * Describes the total in one line.
	 *
	 * @param float  $raised   Amount received.
	 * @param float  $pledged  Amount promised but not received.
	 * @param float  $goal     Goal, or 0 for none.
	 * @param string $currency Currency code.
	 * @return string
	 */
	private function describe_total( $raised, $pledged, $goal, $currency ) {
		$amount = $this->format_money( round( $raised + $pledged, 2 ), $currency );
		$target = $this->format_money( $goal, $currency );

		if ( $pledged > 0 ) {
			return $goal > 0
				/* translators: 1: Amount, such as "$49,400", 2: Goal, such as "$60,000". */
				? sprintf( __( '%1$s of %2$s raised or pledged', 'memml' ), $amount, $target )
				/* translators: %s: Amount, such as "$49,400". */
				: sprintf( __( '%s raised or pledged', 'memml' ), $amount );
		}

		return $goal > 0
			/* translators: 1: Amount, such as "$18,400", 2: Goal, such as "$60,000". */
			? sprintf( __( '%1$s raised of %2$s', 'memml' ), $amount, $target )
			/* translators: %s: Amount, such as "$18,400". */
			: sprintf( __( '%s raised', 'memml' ), $amount );
	}

	/**
	 * Renders the bar. The amounts beside it say the same in words, so it is
	 * hidden from assistive technology.
	 *
	 * @param float $raised  Amount received.
	 * @param float $pledged Amount promised but not received.
	 * @param float $goal    Goal, above 0.
	 * @return string
	 */
	private function render_bar( $raised, $pledged, $goal ) {
		$raised_width  = min( 100, max( 0, $raised / $goal * 100 ) );
		$pledged_width = min( 100 - $raised_width, max( 0, $pledged / $goal * 100 ) );

		return sprintf(
			'<div aria-hidden="true" class="memml-calendar__fundraising-bar"><span class="memml-calendar__fundraising-raised" style="width:%1$s%%"></span><span class="memml-calendar__fundraising-pledged" style="width:%2$s%%"></span></div>',
			esc_attr( number_format( $raised_width, 2, '.', '' ) ),
			esc_attr( number_format( $pledged_width, 2, '.', '' ) )
		);
	}

	/**
	 * Renders the day the amounts were current.
	 *
	 * @param mixed $as_of Date in YYYY-MM-DD form.
	 * @return string
	 */
	private function render_as_of( $as_of ) {
		$date = is_string( $as_of )
			? DateTimeImmutable::createFromFormat( '!Y-m-d', $as_of, new DateTimeZone( 'UTC' ) )
			: false;

		if ( false === $date ) {
			return '';
		}

		return sprintf(
			'<p class="memml-calendar__fundraising-date">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: Date. */
					__( 'As of %s', 'memml' ),
					wp_date( (string) get_option( 'date_format' ), $date->getTimestamp(), new DateTimeZone( 'UTC' ) )
				)
			)
		);
	}

	/**
	 * Renders the sponsors under a heading for each level, in the feed's order.
	 *
	 * @param array $project Project feed record.
	 * @return string
	 */
	private function render_sponsor_levels( $project ) {
		$sponsors = isset( $project['sponsors'] ) && is_array( $project['sponsors'] ) ? $project['sponsors'] : array();
		$levels   = array();

		foreach ( $sponsors as $sponsor ) {
			$tile = is_array( $sponsor ) ? $this->render_sponsor( $sponsor ) : '';

			if ( '' !== $tile ) {
				$level            = isset( $sponsor['level'] ) ? trim( (string) $sponsor['level'] ) : '';
				$levels[ $level ] = ( isset( $levels[ $level ] ) ? $levels[ $level ] : '' ) . $tile;
			}
		}

		$markup = '';

		foreach ( $levels as $level => $tiles ) {
			$heading = (string) $level;

			if ( '' === $heading && count( $levels ) > 1 ) {
				$heading = __( 'More sponsors', 'memml' );
			}

			$markup .= sprintf(
				'<section class="memml-calendar__sponsor-level">%1$s<ul class="memml-calendar__sponsor-list">%2$s</ul></section>',
				'' === $heading ? '' : '<h3 class="memml-calendar__title">' . esc_html( $heading ) . '</h3>',
				$tiles
			);
		}

		return $markup;
	}

	/**
	 * Renders one sponsor: its logo, or its name when there is none.
	 *
	 * Sponsorships are paid for, so links carry rel="sponsored", which search
	 * engines ask for.
	 *
	 * @param array $sponsor Sponsor feed record.
	 * @return string
	 */
	private function render_sponsor( $sponsor ) {
		$name = isset( $sponsor['name'] ) ? trim( (string) $sponsor['name'] ) : '';

		if ( '' === $name ) {
			return '';
		}

		$logo_url    = $this->get_web_url( isset( $sponsor['logoUrl'] ) ? $sponsor['logoUrl'] : '' );
		$website_url = $this->get_web_url( isset( $sponsor['websiteUrl'] ) ? $sponsor['websiteUrl'] : '' );
		$content     = '' === $logo_url
			? '<span class="memml-calendar__sponsor-name">' . esc_html( $name ) . '</span>'
			: sprintf( '<img alt="%1$s" class="memml-calendar__sponsor-logo" decoding="async" loading="lazy" src="%2$s" />', esc_attr( $name ), esc_url( $logo_url ) );
		$class       = 'memml-calendar__sponsor' . ( '' === $logo_url ? '' : ' memml-calendar__sponsor--logo' );

		return '<li>' . (
			'' === $website_url
				? sprintf( '<span class="%1$s">%2$s</span>', esc_attr( $class ), $content )
				: sprintf( '<a class="%1$s" href="%2$s" rel="sponsored noopener">%3$s</a>', esc_attr( $class ), esc_url( $website_url ), $content )
		) . '</li>';
	}

	/**
	 * Renders donors' names in the feed's order, under the feed's own heading
	 * for each giving level. Donors below every level have no heading.
	 *
	 * @param array $project Project feed record.
	 * @return string
	 */
	private function render_donors( $project ) {
		$donors = isset( $project['donors'] ) && is_array( $project['donors'] ) ? $project['donors'] : array();
		$levels = array();

		foreach ( $donors as $donor ) {
			$name = is_array( $donor ) && isset( $donor['name'] ) && is_string( $donor['name'] ) ? trim( $donor['name'] ) : '';

			if ( '' !== $name ) {
				$level            = isset( $donor['level'] ) && is_string( $donor['level'] ) ? trim( $donor['level'] ) : '';
				$levels[ $level ] = ( isset( $levels[ $level ] ) ? $levels[ $level ] : '' ) . '<li>' . esc_html( $name ) . '</li>';
			}
		}

		$markup = '';

		foreach ( $levels as $level => $names ) {
			$markup .= sprintf(
				'<section class="memml-calendar__donor-level">%1$s<ul class="memml-calendar__donor-list"%2$s>%3$s</ul></section>',
				'' === (string) $level ? '' : '<h3 class="memml-calendar__title">' . esc_html( (string) $level ) . '</h3>',
				'' === (string) $level ? ' aria-label="' . esc_attr__( 'Donors', 'memml' ) . '"' : '',
				$names
			);
		}

		return $markup;
	}

	/**
	 * Renders a call-to-action button.
	 *
	 * @param mixed $url   Address from the feed.
	 * @param mixed $label Button text.
	 * @return string Markup, or '' without a web address and a label.
	 */
	private function render_button( $url, $label ) {
		$url = $this->get_web_url( $url );

		if ( '' === $url || ! is_string( $label ) || '' === trim( $label ) ) {
			return '';
		}

		return sprintf(
			'<p class="memml-calendar__actions"><a class="memml-calendar__button memml-calendar__button--primary" href="%1$s">%2$s</a></p>',
			esc_url( $url ),
			esc_html( $label )
		);
	}

	/**
	 * Allows only web addresses from the feed.
	 *
	 * @param mixed $url Address from the feed.
	 * @return string The address, or ''.
	 */
	private function get_web_url( $url ) {
		return is_string( $url ) && preg_match( '#^https?://[^\s]+$#i', $url ) ? $url : '';
	}

	/**
	 * Reads an amount from the feed.
	 *
	 * @param array  $fundraising Fundraising feed record.
	 * @param string $name        Field name.
	 * @return float|null Null when the feed has no such amount.
	 */
	private function get_amount( $fundraising, $name ) {
		return isset( $fundraising[ $name ] ) && ( is_int( $fundraising[ $name ] ) || is_float( $fundraising[ $name ] ) )
			? max( 0.0, (float) $fundraising[ $name ] )
			: null;
	}

	/**
	 * Formats an amount, leaving out cents when there are none.
	 *
	 * @param float  $amount   Amount.
	 * @param string $currency Currency code.
	 * @return string
	 */
	private function format_money( $amount, $currency ) {
		$currency = strtoupper( $currency );
		$number   = number_format_i18n( $amount, floor( $amount ) === (float) $amount ? 0 : 2 );

		if ( isset( self::CURRENCY_SYMBOLS[ $currency ] ) ) {
			return self::CURRENCY_SYMBOLS[ $currency ] . $number;
		}

		return trim( $number . ' ' . $currency );
	}

	/**
	 * Wraps a block in the shared container, so it follows the Appearance
	 * settings and theme overrides.
	 *
	 * @param string $markup Block markup.
	 * @param string $name   Container modifier.
	 * @return string
	 */
	private function wrap( $markup, $name ) {
		return sprintf(
			'<div class="memml-calendar memml-calendar--%1$s%2$s">%3$s</div>',
			esc_attr( $name ),
			esc_attr( Memml_Renderer::get_appearance_classes( Memml_Settings::get_options() ) ),
			$markup
		);
	}

	/**
	 * Tells an editor why a block is empty. Visitors get nothing.
	 *
	 * @param string $message Reason.
	 * @return string
	 */
	private function render_editor_note( $message ) {
		if ( ! $this->shows_editor_notes() ) {
			return '';
		}

		// A page cache must not keep an editor's copy of the page for visitors.
		do_action( 'litespeed_control_set_nocache', 'Memml note for editors' );

		return $this->wrap(
			sprintf(
				'<p class="memml-calendar__notice memml-calendar__editor-notice">%1$s %2$s</p>',
				esc_html( $message ),
				esc_html__( 'Visitors see nothing here. Only editors see this note.', 'memml' )
			),
			'hidden'
		);
	}

	/**
	 * Checks whether an editor is looking at the block.
	 *
	 * That is in the block editor, and on the site itself, because a pasted
	 * shortcode has no preview in the editor. The template_redirect check
	 * keeps the note out of anything built while an editor saves a post, such
	 * as an email to subscribers.
	 *
	 * @return bool
	 */
	private function shows_editor_notes() {
		return $this->renderer->shows_editor_notices() ||
			( did_action( 'template_redirect' ) > 0 && ! is_feed() && current_user_can( 'edit_posts' ) );
	}
}

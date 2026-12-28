<?php
/**
 * Project fundraising and sponsors unit tests.
 *
 * @package Memml
 */

use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

/**
 * Tests what visitors and editors see for one project.
 */
final class Memml_Project_Renderer_Test extends TestCase {

	use MockeryPHPUnitIntegration;

	const LEWIS_HOUSE   = '5f2c1a70-0b1e-4c3d-9a55-1f0c6b7d8e01';
	const FALL_FESTIVAL = '7d3e9b12-4c5f-4a6b-8c7d-2e1f0a9b8c02';
	const PORCH_REPAIR  = '9a8b7c6d-5e4f-4d3c-8b2a-1c0d9e8f7a03';

	/**
	 * Projects feed data.
	 *
	 * @var array
	 */
	private $feed;

	/**
	 * Whether an editor is viewing the page.
	 *
	 * @var bool
	 */
	private $is_editor = false;

	/**
	 * Saved feed record; replaced to test an unavailable feed.
	 *
	 * @var array|null
	 */
	private $record = null;

	/**
	 * Sets up Brain Monkey and shared WordPress functions.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->feed = json_decode(
			file_get_contents( dirname( __DIR__ ) . '/fixtures/projects.json' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local test fixture.
			true
		);

		$escape = static function ( $value ) {
			return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
		};

		Functions\when( '__' )->returnArg();
		Functions\when( 'esc_html' )->alias( $escape );
		Functions\when( 'esc_attr' )->alias( $escape );
		Functions\when( 'esc_url' )->alias( $escape );
		Functions\when( 'esc_html__' )->alias( $escape );
		Functions\when( 'esc_attr__' )->alias( $escape );
		Functions\when( 'untrailingslashit' )->alias(
			static function ( $value ) {
				return rtrim( $value, '/' );
			}
		);
		Functions\when( 'number_format_i18n' )->alias(
			static function ( $number, $decimals = 0 ) {
				return number_format( $number, $decimals );
			}
		);
		Functions\when( 'is_wp_error' )->alias(
			static function ( $value ) {
				return $value instanceof WP_Error;
			}
		);
		Functions\when( 'get_option' )->alias(
			static function ( $name, $default_value = false ) {
				if ( Memml_Settings::OPTION_NAME === $name ) {
					return array( 'organization_key' => 'river-city-neighbors' );
				}

				return 'date_format' === $name ? 'F j, Y' : $default_value;
			}
		);
		Functions\when( 'wp_parse_args' )->alias(
			static function ( $args, $defaults ) {
				return array_merge( $defaults, (array) $args );
			}
		);
		Functions\when( 'wp_date' )->alias(
			static function ( $format, $timestamp, $timezone ) {
				return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone )->format( $format );
			}
		);
		Functions\when( 'get_transient' )->alias(
			function () {
				return null !== $this->record ? $this->record : array(
					'data'       => $this->feed,
					'fetched_at' => time(),
					'expires_at' => time() + 600,
				);
			}
		);
		Functions\when( 'wp_style_is' )->justReturn( true );
		Functions\when( 'wp_enqueue_style' )->justReturn();
		Functions\when( 'wp_enqueue_script' )->justReturn();
		Functions\when( 'did_action' )->justReturn( 1 );
		Functions\when( 'is_feed' )->justReturn( false );
		Functions\when( 'current_user_can' )->alias(
			function () {
				return $this->is_editor;
			}
		);
	}

	/**
	 * Tears down Brain Monkey.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		$this->reset_feed();
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Forgets the feed resolved earlier in the request.
	 *
	 * @return void
	 */
	private function reset_feed() {
		$feed_results = new ReflectionProperty( Memml_Renderer::class, 'feed_results' );
		$feed_results->setAccessible( true );
		$feed_results->setValue( null, array() );
		Memml_Page_Cache::reset();
	}

	/**
	 * Renders a project's fundraising after changing its feed record.
	 *
	 * @param array  $changes    Fundraising fields to change.
	 * @param string $project_id Project id.
	 * @return string
	 */
	private function fundraising( $changes = array(), $project_id = self::LEWIS_HOUSE ) {
		foreach ( $this->feed['projects'] as $index => $project ) {
			if ( $project_id === $project['id'] && is_array( $project['fundraising'] ) ) {
				$this->feed['projects'][ $index ]['fundraising'] = array_merge( $project['fundraising'], $changes );
			}
		}

		$this->reset_feed();

		return $this->renderer()->render_fundraising( array( 'project' => $project_id ) );
	}

	/**
	 * Renders the festival's sponsors.
	 *
	 * @param array|null $sponsors   Sponsors to use in place of the fixture's.
	 * @param mixed      $signup_url Sign-up address.
	 * @return string
	 */
	private function sponsors( $sponsors = null, $signup_url = null ) {
		$this->feed['projects'][0]['sponsorSignupUrl'] = $signup_url;

		if ( null !== $sponsors ) {
			$this->feed['projects'][0]['sponsors'] = $sponsors;
		}

		$this->reset_feed();

		return $this->renderer()->render_sponsors( array( 'project' => self::FALL_FESTIVAL ) );
	}

	/**
	 * Creates the renderer.
	 *
	 * @return Memml_Project_Renderer
	 */
	private function renderer() {
		return new Memml_Project_Renderer( new Memml_Renderer() );
	}

	/**
	 * A pledge drive shows everything Memml's preview does.
	 *
	 * @return void
	 */
	public function test_fundraising_shows_every_part_of_a_pledge_drive() {
		$markup = $this->fundraising();

		self::assertStringContainsString( '>Lewis House</h3>', $markup );
		self::assertStringContainsString( '$49,400 of $60,000 raised or pledged', $markup );
		self::assertStringContainsString( '$18,400 raised, $31,000 pledged', $markup );
		self::assertStringContainsString( 'width:30.67%', $markup );
		self::assertStringContainsString( 'width:51.67%', $markup );
		self::assertStringContainsString( 'As of January 15, 2027', $markup );
		self::assertStringContainsString( '>Make a pledge</a>', $markup );
		self::assertStringContainsString( 'We&#039;ll only ask for your gift once we reach $60,000.', $markup );
		self::assertStringNotContainsString( 'Goal reached', $markup );
	}

	/**
	 * A project with no goal, pledges, button, note, or date shows its total.
	 *
	 * @return void
	 */
	public function test_fundraising_leaves_out_what_the_feed_leaves_out() {
		$markup = $this->fundraising( array(), self::PORCH_REPAIR );

		self::assertStringContainsString( '$1,250.50 raised<', $markup );

		foreach ( array( 'fundraising-bar', 'pledged', 'As of', '<a ', 'fundraising-note', 'Goal reached' ) as $absent ) {
			self::assertStringNotContainsString( $absent, $markup );
		}
	}

	/**
	 * The bar never passes full, and the words say which kind of money got there.
	 *
	 * @return void
	 */
	public function test_fundraising_past_the_goal() {
		$counting_pledges = $this->fundraising( array( 'pledgedAmount' => 50000 ) );

		self::assertStringContainsString( 'Goal reached, counting what is pledged', $counting_pledges );
		self::assertStringContainsString( '$68,400 of $60,000 raised or pledged', $counting_pledges );
		self::assertStringContainsString( 'width:30.67%', $counting_pledges );
		self::assertStringContainsString( 'width:69.33%', $counting_pledges );

		$raised = $this->fundraising(
			array(
				'raisedAmount'  => 75000,
				'pledgedAmount' => null,
			)
		);

		self::assertStringContainsString( '$75,000 raised of $60,000', $raised );
		self::assertStringContainsString( '>Goal reached<', $raised );
		self::assertStringContainsString( 'width:100.00%', $raised );
		self::assertStringContainsString( 'width:0.00%', $raised );
	}

	/**
	 * Another currency is named, and nothing raised yet is still shown.
	 *
	 * @return void
	 */
	public function test_fundraising_currency_and_zero() {
		$start = array(
			'raisedAmount'  => 0,
			'pledgedAmount' => 0,
		);

		self::assertStringContainsString( '$0 raised of $60,000', $this->fundraising( $start ) );
		self::assertStringContainsString( 'CA$0 raised of CA$60,000', $this->fundraising( $start + array( 'currency' => 'CAD' ) ) );
		self::assertStringContainsString( '0 SEK raised of 60,000 SEK', $this->fundraising( $start + array( 'currency' => 'SEK' ) ) );
	}

	/**
	 * Feed text is escaped, and only web addresses become links.
	 *
	 * @return void
	 */
	public function test_fundraising_escapes_text_and_drops_unsafe_links() {
		$markup = $this->fundraising(
			array(
				'note'   => 'Mail a check <script>alert(1)</script>',
				'action' => array(
					'kind'  => 'give',
					'label' => 'Donate',
					'url'   => 'javascript:alert(1)',
				),
			)
		);

		self::assertStringContainsString( '&lt;script&gt;', $markup );
		self::assertStringNotContainsString( '<script', $markup );
		self::assertStringNotContainsString( 'javascript:', $markup );
		self::assertStringNotContainsString( 'Donate', $markup );
	}

	/**
	 * Builds a donation and a pledge, as Memml sends them.
	 *
	 * @param array $give   Donation fields to change.
	 * @param array $pledge Pledge fields to change.
	 * @return array[]
	 */
	private function both_actions( $give = array(), $pledge = array() ) {
		return array(
			array_merge(
				array(
					'kind'  => 'give',
					'label' => 'Donate',
					'url'   => 'https://give.example/lewis-house',
					'note'  => 'Mail a check to 150 W Warren Ave. Memo: Lewis House',
				),
				$give
			),
			array_merge(
				array(
					'kind'  => 'pledge',
					'label' => 'Promise a Gift',
					'url'   => 'https://memml.com/river-city-neighbors/pledge/1',
					'note'  => 'We will only ask once we reach $60,000.',
				),
				$pledge
			),
		);
	}

	/**
	 * Both buttons show in Memml's order, each directly above its own note.
	 *
	 * @return void
	 */
	public function test_fundraising_shows_both_buttons_with_their_own_notes() {
		$markup = $this->fundraising( array( 'actions' => $this->both_actions() ) );

		self::assertMatchesRegularExpression(
			'#>Donate</a></p><p class="memml-calendar__fundraising-note">Mail a check[^<]*</p></div><div[^>]*><p[^>]*><a[^>]*>Promise a Gift</a></p><p[^>]*>We will only ask#',
			$markup
		);
		// The older single action, still in the feed, is not shown as well.
		self::assertSame( 2, substr_count( $markup, '<a ' ) );
		self::assertStringNotContainsString( 'Make a pledge', $markup );
	}

	/**
	 * One action shows one button, and an empty list shows none.
	 *
	 * @return void
	 */
	public function test_fundraising_shows_one_button_or_none() {
		$one = $this->fundraising( array( 'actions' => array_slice( $this->both_actions( array( 'note' => null ) ), 0, 1 ) ) );

		self::assertSame( 1, substr_count( $one, '<a ' ) );
		self::assertStringContainsString( '>Donate</a>', $one );
		self::assertStringNotContainsString( 'fundraising-note', $one );

		$none = $this->fundraising( array( 'actions' => array() ) );

		self::assertStringContainsString( 'raised or pledged', $none );
		self::assertStringNotContainsString( '<a ', $none );
		self::assertStringNotContainsString( 'fundraising-note', $none );
	}

	/**
	 * A donation can have a check line and no button.
	 *
	 * @return void
	 */
	public function test_fundraising_shows_a_note_without_a_button() {
		$markup = $this->fundraising( array( 'actions' => $this->both_actions( array( 'url' => null ) ) ) );

		self::assertStringContainsString( 'Mail a check to 150 W Warren Ave.', $markup );
		self::assertStringNotContainsString( 'Donate', $markup );
		self::assertStringContainsString( '>Promise a Gift</a>', $markup );
	}

	/**
	 * Typed text is escaped, an unsafe address loses its button, and entries that
	 * are not actions are ignored.
	 *
	 * @return void
	 */
	public function test_fundraising_actions_are_escaped_and_checked() {
		$actions   = $this->both_actions(
			array( 'url' => 'javascript:alert(1)' ),
			array(
				'label' => 'Pledge <b>now</b>',
				'note'  => '<script>alert(1)</script>',
			)
		);
		$actions[] = 'not an action';
		$markup    = $this->fundraising( array( 'actions' => $actions ) );

		self::assertStringNotContainsString( 'javascript:', $markup );
		self::assertStringNotContainsString( 'Donate', $markup );
		self::assertStringContainsString( 'Pledge &lt;b&gt;now&lt;/b&gt;', $markup );
		self::assertStringNotContainsString( '<script', $markup );
	}

	/**
	 * Visitors never see a reason; editors always do.
	 *
	 * @return void
	 */
	public function test_nothing_to_show_is_explained_to_editors_only() {
		$unlisted = '00000000-0000-4000-8000-000000000000';
		$cases    = array(
			'isn’t sharing this project’s fundraising'     => array( 'render_fundraising', self::FALL_FESTIVAL ),
			'turn on “Show this on our website”'           => array( 'render_fundraising', $unlisted ),
			'lists no sponsors or donors for this project' => array( 'render_sponsors', self::LEWIS_HOUSE ),
			'marked Paid in Memml'                         => array( 'render_sponsors', $unlisted ),
			'No project is chosen'                         => array( 'render_sponsors', '' ),
		);

		foreach ( $cases as $reason => $case ) {
			list( $method, $project_id ) = $case;

			$this->is_editor = false;
			self::assertSame( '', $this->renderer()->$method( array( 'project' => $project_id ) ), $reason );

			$this->is_editor = true;
			Actions\expectDone( 'litespeed_control_set_nocache' )->once();
			$note = $this->renderer()->$method( array( 'project' => $project_id ) );

			self::assertStringContainsString( $reason, $note );
			self::assertStringContainsString( 'Only editors see this note.', $note );
		}
	}

	/**
	 * Donors follow the sponsors, grouped by the feed's own headings.
	 *
	 * @return void
	 */
	public function test_donors_follow_the_sponsors() {
		$gold = 'Gold: $1,000 and up';

		$this->feed['projects'][0]['donors'] = array(
			array(
				'name'  => 'Zed & Bea <b>Young</b>',
				'level' => $gold,
			),
			array(
				'name'  => 'Anonymous',
				'level' => $gold,
			),
			array(
				'name'  => 'Ned Neighbor',
				'level' => null,
			),
			array( 'name' => ' ' ),
			'not a donor',
		);

		$markup = $this->sponsors();

		self::assertSame( 1, substr_count( $markup, '>' . $gold . '</h3>' ) );
		self::assertStringContainsString( '<li>Zed &amp; Bea &lt;b&gt;Young&lt;/b&gt;</li><li>Anonymous</li></ul>', $markup );
		self::assertStringContainsString( '<ul class="memml-calendar__donor-list" aria-label="Donors"><li>Ned Neighbor</li></ul>', $markup );
		self::assertGreaterThan( strrpos( $markup, 'memml-calendar__sponsor-list' ), strpos( $markup, $gold ) );
	}

	/**
	 * A project with donors alone is offered in the editor and shown.
	 *
	 * @return void
	 */
	public function test_donors_without_sponsors() {
		$this->feed['projects'][0]['donors'] = array(
			array(
				'name'  => 'Ned Neighbor',
				'level' => null,
			),
		);

		$markup = $this->sponsors( array() );

		self::assertStringContainsString( '<li>Ned Neighbor</li>', $markup );
		self::assertStringNotContainsString( '<h3', $markup );
		self::assertTrue( $this->renderer()->get_project_choices()[0]['sponsors'] );
	}

	/**
	 * The reason stays out of anything built while an editor saves a post.
	 *
	 * @return void
	 */
	public function test_editor_note_needs_a_page_view() {
		$this->is_editor = true;
		Functions\when( 'did_action' )->justReturn( 0 );

		self::assertSame( '', $this->renderer()->render_sponsors( '' ) );
	}

	/**
	 * An outage keeps the saved copy; with none, visitors see nothing.
	 *
	 * @return void
	 */
	public function test_memml_unreachable() {
		$failure      = array(
			'expires_at'  => 0,
			'retry_after' => time() + 60,
			'error'       => array(
				'code'        => 'memml_network_error',
				'message'     => 'Memml could not be reached. Please try again.',
				'allow_stale' => true,
			),
		);
		$this->record = $failure + array(
			'data'       => $this->feed,
			'fetched_at' => time() - 3600,
		);

		self::assertStringContainsString( '$49,400 of $60,000', $this->fundraising() );

		$this->record = $failure;
		self::assertSame( '', $this->fundraising() );

		$this->is_editor = true;
		self::assertStringContainsString( 'Memml could not be reached.', $this->fundraising() );
	}

	/**
	 * A code pasted with curly quotes still names its project.
	 *
	 * @return void
	 */
	public function test_project_id_survives_pasting() {
		foreach ( array( '”' . self::LEWIS_HOUSE . '”', ' ' . strtoupper( self::LEWIS_HOUSE ) ) as $pasted ) {
			self::assertStringContainsString( 'Lewis House', $this->renderer()->render_fundraising( array( 'project' => $pasted ) ) );
		}
	}

	/**
	 * Sponsors keep the feed's order under one heading for each level.
	 *
	 * @return void
	 */
	public function test_sponsors_are_grouped_by_level() {
		$markup = $this->sponsors();

		preg_match_all( '#<h3[^>]*>([^<]+)</h3>#', $markup, $headings );
		self::assertSame( array( 'Gold', 'Silver', 'More sponsors' ), $headings[1] );
		self::assertSame( 4, substr_count( $markup, '<li>' ) );
		self::assertStringContainsString( '<img alt="Acme Hardware"', $markup );
		self::assertStringContainsString( 'href="https://riverside.example" rel="sponsored noopener"><span class="memml-calendar__sponsor-name">Riverside Dental</span></a>', $markup );
		self::assertStringContainsString( '<span class="memml-calendar__sponsor"><span class="memml-calendar__sponsor-name">Corner Bakery</span></span>', $markup );
		self::assertStringNotContainsString( 'Become a sponsor', $markup );
	}

	/**
	 * Sponsors without levels need no heading, and unsafe addresses are dropped.
	 *
	 * @return void
	 */
	public function test_sponsors_without_levels_or_safe_links() {
		$markup = $this->sponsors(
			array(
				array(
					'name'       => 'Bits & <b>Bolts</b>',
					'level'      => null,
					'logoUrl'    => 'data:image/svg+xml,x',
					'websiteUrl' => 'javascript:alert(1)',
				),
				array( 'name' => '' ),
				'junk',
			)
		);

		self::assertStringNotContainsString( '<h3', $markup );
		self::assertStringContainsString( 'Bits &amp; &lt;b&gt;Bolts&lt;/b&gt;', $markup );
		self::assertSame( 1, substr_count( $markup, '<li>' ) );
		self::assertStringNotContainsString( 'javascript:', $markup );
		self::assertStringNotContainsString( '<img', $markup );
	}

	/**
	 * The sign-up button appears while Memml sends its address, even before
	 * the first sponsor.
	 *
	 * @return void
	 */
	public function test_sponsor_signup_button() {
		$markup = $this->sponsors( array(), 'https://memml.com/river-city-neighbors/sponsor/fall' );

		self::assertStringContainsString( 'href="https://memml.com/river-city-neighbors/sponsor/fall">Become a sponsor</a>', $markup );
		self::assertSame( '', $this->sponsors( array() ) );
	}

	/**
	 * The block editor is offered each project with what it can show.
	 *
	 * @return void
	 */
	public function test_project_choices() {
		self::assertSame(
			array(
				array(
					'id'          => self::FALL_FESTIVAL,
					'name'        => 'Fall Festival',
					'fundraising' => false,
					'sponsors'    => true,
				),
				array(
					'id'          => self::LEWIS_HOUSE,
					'name'        => 'Lewis House',
					'fundraising' => true,
					'sponsors'    => false,
				),
				array(
					'id'          => self::PORCH_REPAIR,
					'name'        => 'Porch Repair',
					'fundraising' => true,
					'sponsors'    => false,
				),
			),
			$this->renderer()->get_project_choices()
		);
	}
}

<?php
/**
 * The widget in page builders, with the WordPress test suite.
 *
 * Run with tests/local/run.sh. The page builders themselves are not installed,
 * the tests call the widget the way the builders do (seen in Beaver Builder
 * Lite 2.11 and SiteOrigin 2.39) and fire the hooks of their editors.
 *
 * @package samePosts
 */

/**
 * How the builders render the widget.
 *
 * The plugin outputs no ids of its own per instance and loads its CSS on every
 * page, so a widget rendered outside of a sidebar needs nothing extra. These
 * tests keep it that way: whatever way a builder calls the widget, the list is
 * the same as in a sidebar.
 */
class testPageBuilderWidget extends WP_UnitTestCase {

	/**
	 * The post the tests are on.
	 *
	 * @var int
	 */
	private $post_id;

	const INSTANCE = array(
		'title' => 'Related',
		'num'   => 5,
	);

	public function setUp(): void {
		parent::setUp();
		$category = $this->factory->category->create( array( 'name' => 'News' ) );
		$ids      = $this->factory->post->create_many( 3, array( 'post_category' => array( $category ) ) );
		$this->post_id = $ids[0];
		$this->go_to( get_permalink( $this->post_id ) );
	}

	private function args( $widget_id ) {
		return array(
			'before_widget' => '<section>',
			'after_widget'  => '</section>',
			'before_title'  => '<h2>',
			'after_title'   => '</h2>',
			'widget_id'     => $widget_id,
		);
	}

	private function factory_widget() {
		global $wp_widget_factory;
		return $wp_widget_factory->widgets['samePosts\Widget'];
	}

	/**
	 * The list of the output, without the wrapper of the caller.
	 *
	 * @param string $html The output of the widget.
	 * @return string The list.
	 */
	private function list_html( $html ) {
		$this->assertSame( 1, preg_match( '#<ul>.*</ul>#s', $html, $match ), 'no list in: ' . $html );
		return $match[0];
	}

	/**
	 * As a sidebar does: the widget object with its number and its own widget_id.
	 *
	 * @return string The output.
	 */
	private function render_sidebar() {
		$widget = $this->factory_widget();
		$widget->_set( 2 );
		ob_start();
		$widget->widget( $this->args( 'same-category-posts-2' ), self::INSTANCE );
		return ob_get_clean();
	}

	/**
	 * As Beaver Builder does: the_widget(), which sets the number -1.
	 *
	 * @param string $node The id of the builder node.
	 * @return string The output.
	 */
	private function render_beaver( $node ) {
		ob_start();
		the_widget( 'samePosts\Widget', self::INSTANCE, array( 'widget_id' => 'fl_builder_widget_' . $node ) );
		return ob_get_clean();
	}

	/**
	 * As SiteOrigin does: the shared widget object, which keeps the number of
	 * the last sidebar widget, and the builder's own key in the settings.
	 *
	 * @param int $index The index of the widget in the layout.
	 * @return string The output.
	 */
	private function render_siteorigin( $index ) {
		$widget = $this->factory_widget();
		$widget->_set( 2 );
		$instance                = self::INSTANCE;
		$instance['panels_info'] = array(
			'class' => 'samePosts\Widget',
			'grid'  => 0,
			'cell'  => 0,
			'id'    => $index,
		);
		ob_start();
		$widget->widget( $this->args( 'widget-0-0-' . $index ), $instance );
		return ob_get_clean();
	}

	public function testSidebarRendersTheList() {
		$html = $this->render_sidebar();
		$this->assertStringContainsString( 'Related', $html );
		$this->assertSame( 3, substr_count( $html, 'same-category-post-item' ) );
	}

	public function testBeaverBuilderRendersTheSameList() {
		$this->assertSame( $this->list_html( $this->render_sidebar() ), $this->list_html( $this->render_beaver( 'a1' ) ) );
	}

	public function testSiteOriginRendersTheSameList() {
		$this->assertSame( $this->list_html( $this->render_sidebar() ), $this->list_html( $this->render_siteorigin( 0 ) ) );
	}

	public function testManyInstancesOnOnePageHaveNoDuplicateIds() {
		$html = $this->render_beaver( 'a1' ) . $this->render_beaver( 'a2' ) . $this->render_siteorigin( 0 ) . $this->render_siteorigin( 1 );
		$this->assertSame( 4, substr_count( $html, '<ul>' ) );
		preg_match_all( '/\sid="([^"]+)"/', $html, $ids );
		$this->assertSame( array_unique( $ids[1] ), $ids[1] );
	}

	public function testPluginCssLoadsOnEveryPage() {
		do_action( 'enqueue_block_assets' );
		$this->assertTrue( wp_style_is( 'same-category-posts', 'enqueued' ) );
	}

	public function testNoOutputOnAPage() {
		// The widget only shows on single posts and archives, also in a builder layout.
		$page = $this->factory->post->create( array( 'post_type' => 'page' ) );
		$this->go_to( get_permalink( $page ) );
		$this->assertSame( '', $this->render_beaver( 'a1' ) );
	}
}

/**
 * The widget form in the editors of the builders. Elementor and Beaver Builder
 * do not fire admin_enqueue_scripts, SiteOrigin shows the form on post.php.
 */
class testPageBuilderEditors extends WP_UnitTestCase {

	public function setUp(): void {
		parent::setUp();
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;
	}

	public function tearDown(): void {
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;
		parent::tearDown();
	}

	private function inline_script() {
		return implode( "\n", (array) wp_scripts()->get_data( 'same_category-posts-admin-js', 'after' ) );
	}

	private function printed( $action ) {
		ob_start();
		do_action( $action );
		return ob_get_clean();
	}

	public function testElementorEditorEnqueuesTheFormScript() {
		do_action( 'elementor/editor/after_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'same_category-posts-admin-js', 'enqueued' ) );
	}

	public function testElementorFormLoadedTriggersWidgetAdded() {
		do_action( 'elementor/editor/after_enqueue_scripts' );
		$inline = $this->inline_script();
		$this->assertStringContainsString( 'panel/widgets/wp-widget-same-category-posts/controls/wp_widget/loaded', $inline );
		$this->assertStringContainsString( '"widget-added"', $inline );
	}

	public function testElementorEditorPrintsTheFormStyles() {
		$this->assertStringContainsString( '.same-category-widget-cont h4', $this->printed( 'elementor/editor/wp_head' ) );
	}

	public function testBeaverBuilderEditorEnqueuesTheFormScript() {
		do_action( 'fl_builder_ui_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'same_category-posts-admin-js', 'enqueued' ) );
	}

	public function testBeaverBuilderFormShownTriggersWidgetAdded() {
		do_action( 'fl_builder_ui_enqueue_scripts' );
		$inline = $this->inline_script();
		$this->assertStringContainsString( 'MutationObserver', $inline );
		$this->assertStringContainsString( '".same-category-widget-cont"', $inline );
		$this->assertStringContainsString( '"widget-added"', $inline );
	}

	public function testNoFormStylesInTheHeadOutsideOfTheBeaverEditor() {
		$this->assertStringNotContainsString( '.same-category-widget-cont h4', $this->printed( 'wp_head' ) );
	}

	public function testExclusionListsAreNotOneLineHigh() {
		// Elementor sets every select to 27px, the lists need room for several terms.
		$css = $this->printed( 'elementor/editor/wp_head' );
		$this->assertMatchesRegularExpression( '/\.same-category-widget-cont select\[multiple\] \{[^}]*height: auto;[^}]*min-height: 7em;/', $css );
	}

	public function testSiteOriginPrintsTheFormStyles() {
		$this->assertStringContainsString( '.same-category-widget-cont h4', $this->printed( 'siteorigin_panel_enqueue_admin_scripts' ) );
	}
}

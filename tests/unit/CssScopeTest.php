<?php
/**
 * Unit tests for the scope of the plugin CSS.
 *
 * The CSS loads on every page. Class names which themes use as well, like
 * .post-title, may therefore only be styled inside a list item of the plugin,
 * and with the specificity of a single class, so themes can still override them.
 *
 * @package samePosts
 */

use PHPUnit\Framework\TestCase;

class CssScopeTest extends TestCase {

	const GENERIC_CLASSES = array( 'post-title', 'post-date', 'post-entry', 'more-link', 'cat-post-author' );

	const SCOPE = ':where(.same-category-post-item) ';

	/**
	 * The selectors of all rules in the plugin CSS.
	 *
	 * @return string[]
	 */
	private function selectors() {
		$css = file_get_contents( dirname( __DIR__, 2 ) . '/same-category-posts.css' );
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		preg_match_all( '/([^{}]+)\{[^}]*\}/', $css, $rules );

		$selectors = array();
		foreach ( $rules[1] as $group ) {
			foreach ( explode( ',', $group ) as $selector ) {
				$selectors[] = trim( preg_replace( '/\s+/', ' ', $selector ) );
			}
		}
		return $selectors;
	}

	public function test_css_has_rules() {
		$this->assertNotEmpty( $this->selectors() );
	}

	public function test_generic_classes_only_apply_inside_a_list_item() {
		foreach ( $this->selectors() as $selector ) {
			foreach ( self::GENERIC_CLASSES as $class ) {
				if ( preg_match( '/\.' . preg_quote( $class, '/' ) . '(?![\w-])/', $selector ) ) {
					$this->assertStringStartsWith( self::SCOPE, $selector, "$selector styles .$class outside of the plugin" );
				}
			}
		}
	}

	public function test_every_generic_class_is_still_styled() {
		$selectors = implode( "\n", $this->selectors() );
		foreach ( self::GENERIC_CLASSES as $class ) {
			$this->assertStringContainsString( self::SCOPE . '.' . $class, $selectors );
		}
	}
}

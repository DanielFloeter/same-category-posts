<?php
/**
 * Bootstrap for the WordPress-free unit test suite.
 *
 * Only loads files that have no WordPress dependency. Tests which need
 * WordPress are in tests/wp/ and run with tests/local/run.sh.
 *
 * @package samePosts
 */

require_once dirname( dirname( __DIR__ ) ) . '/includes/block-attributes.php';
require_once dirname( dirname( __DIR__ ) ) . '/includes/image-size.php';

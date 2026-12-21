<?php

require_once __DIR__ . '/../css-api-debugger/css-api-debugger.php';

class PluginTest extends WP_UnitTestCase {
	public function set_up() {
		parent::set_up();
		global $wp_rest_server;
		$wp_rest_server = null;
		rest_get_server();
	}

	private function request( $body, $method = 'POST' ) {
		$request = new WP_REST_Request( $method, '/css-api-debugger/v1/inspect' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );
		return rest_do_request( $request );
	}

	public function test_requires_manage_options() {
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->request( array( 'css' => '' ) )->get_status() );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 403, $this->request( array( 'css' => '' ) )->get_status() );
		$this->expectOutputString( '' );
		CSS_API_Debugger\render_page();
	}

	public function test_admin_screen() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertFalse( wp_script_is( 'css-api-debugger' ) );
		$GLOBALS['admin_page_hooks']['tools.php'] = 'tools';
		CSS_API_Debugger\register_page();
		do_action( 'load-tools_page_css-api-debugger' );
		$this->assertTrue( wp_script_is( 'css-api-debugger' ) );
		$this->assertTrue( wp_style_is( 'css-api-debugger' ) );
		$this->assertContains( 'wp-api-fetch', wp_scripts()->registered['css-api-debugger']->deps );
		ob_start();
		CSS_API_Debugger\render_page();
		$html = ob_get_clean();
		$this->assertSame( file_get_contents( __DIR__ . '/../css-api-debugger/explorer/index.html' ), $html );
		$this->assertStringContainsString( '<div class="wrap" id="css-api-debugger">', $html );
		$this->assertStringContainsString( 'id="wp-results"', $html );
		$this->assertStringNotContainsString( 'src="', $html );
		$this->assertTrue( wp_script_is( 'css-api-debugger-csstools' ) );
	}

	public function test_raw_css_is_preserved() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$css      = "/* 🌈 */ \n\\63 olor: red!important; --x: 'a;b';";
		$response = $this->request( array( 'css' => $css ) );
		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertNull( $data['error'] );
		$this->assertStringStartsWith( class_exists( 'WP_CSS_Token_Processor' ) ? 'WordPress' : 'Snapshot ', $data['source'] );
		$this->assertSame( $css, implode( '', array_column( $data['tokens'], 'raw' ) ) );
		$this->assertSame( array( 'color', '--x' ), array_column( $data['declarations'], 'name' ) );
		$this->assertTrue( $data['declarations'][0]['important'] );
		$this->assertSame( '0', $this->request( array( 'css' => '0' ) )->get_data()['tokens'][0]['raw'] );
		$this->assertSame( array(), $this->request( array( 'css' => '' ) )->get_data()['tokens'] );
	}

	public function test_request_limits() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertSame( 404, $this->request( array(), 'GET' )->get_status() );
		foreach ( array( array(), array( 'css' => 0 ), array( 'css' => array() ), array( 'css' => '', 'property' => true ), array( 'css' => '', 'mode' => 'other' ) ) as $body ) {
			$this->assertSame( 400, $this->request( $body )->get_status() );
		}
		$this->assertSame( 413, $this->request( array( 'css' => str_repeat( 'é', 16385 ) ) )->get_status() );
		$this->assertSame( 200, $this->request( array( 'css' => str_repeat( ' ', 32768 ) ) )->get_status() );
	}
}

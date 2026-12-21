<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/events.php';

class AgendaSubscribeTest extends TestCase {

	public function test_links_point_to_the_my_calendar_feed() {
		\WP_Mock::userFunction( 'home_url' )->andReturnUsing(
			function ( $path = '' ) {
				return 'https://www.arandadeduero.es' . $path;
			}
		);
		\WP_Mock::userFunction( '__' )->andReturnArg( 0 );

		$links = aranda_de_duero_agenda_subscribe_links();

		$this->assertSame(
			'https://calendar.google.com/calendar/render?cid=webcal%3A%2F%2Fwww.arandadeduero.es%2Ffeed%2Fmy-calendar-ics%2F',
			$links[0]['url']
		);
		$this->assertSame( 'webcal://www.arandadeduero.es/feed/my-calendar-ics/', $links[1]['url'] );
		$this->assertSame( 'https://www.arandadeduero.es/feed/my-calendar-ics/', $links[2]['url'] );
		$this->assertSame( array( true, true, false ), array_column( $links, 'primary' ) );
	}
}

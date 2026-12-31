<?php

use MediaWiki\Extension\Newsletter\Specials\SpecialNewsletters;
use MediaWiki\Request\FauxRequest;
use MediaWiki\Tests\Specials\SpecialPageTestBase;

/**
 * @covers \MediaWiki\Extension\Newsletter\Specials\SpecialNewsletters
 *
 * @group SpecialPage
 * @group Database
 *
 * @author Addshore
 */
class SpecialNewslettersTest extends SpecialPageTestBase {

	protected function newSpecialPage() {
		$services = $this->getServiceContainer();
		return new SpecialNewsletters(
			$services->getConnectionProvider(),
			$services->getContentLanguage(),
			$services->getLinkRenderer(),
		);
	}

	public function testSpecialPageDoesNotFatal() {
		$user = new TestUser( 'BlooBlaa' );
		$req = new FauxRequest( [ 'filter' => 'subscribed' ] );
		$this->executeSpecialPage( '', $req, null, $user->getUser() );
		$this->assertTrue( true );
	}

}

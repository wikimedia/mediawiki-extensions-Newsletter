<?php

use MediaWiki\Tests\Maintenance\MaintenanceBaseTestCase;

// DeleteInactiveNewsletters is not autoloaded, so load the maintenance script here.
require_once __DIR__ . '/../../../maintenance/deleteInactiveNewsletters.php';

/**
 * @covers \DeleteInactiveNewsletters
 * @group Database
 */
class DeleteInactiveNewslettersTest extends MaintenanceBaseTestCase {

	protected function getMaintenanceClass() {
		return DeleteInactiveNewsletters::class;
	}

	private function insertNewsletter( string $name, bool $active, int $mainPageId ): int {
		$dbw = $this->getDb();
		$dbw->newInsertQueryBuilder()
			->insertInto( 'nl_newsletters' )
			->row( [
				'nl_name' => $name,
				'nl_desc' => 'Test description',
				'nl_main_page_id' => $mainPageId,
				'nl_active' => $active ? 1 : 0,
			] )
			->caller( __METHOD__ )
			->execute();
		return $dbw->insertId();
	}

	private function insertRelatedRows( int $newsletterId, int $userId ): void {
		$dbw = $this->getDb();
		$dbw->newInsertQueryBuilder()
			->insertInto( 'nl_publishers' )
			->row( [
				'nlp_newsletter_id' => $newsletterId,
				'nlp_publisher_id' => $userId,
			] )
			->caller( __METHOD__ )
			->execute();
		$dbw->newInsertQueryBuilder()
			->insertInto( 'nl_subscriptions' )
			->row( [
				'nls_newsletter_id' => $newsletterId,
				'nls_subscriber_id' => $userId,
			] )
			->caller( __METHOD__ )
			->execute();
	}

	private function countRows( string $table, string $field, int $value ): int {
		return (int)$this->getDb()->newSelectQueryBuilder()
			->select( 'COUNT(*)' )
			->from( $table )
			->where( [ $field => $value ] )
			->caller( __METHOD__ )
			->fetchField();
	}

	public function testDryRunDoesNotDelete() {
		$inactiveId = $this->insertNewsletter( 'Inactive', false, 1 );
		$this->insertRelatedRows( $inactiveId, 100 );

		$this->maintenance->execute();

		$this->expectOutputString(
			"Found 1 inactive newsletters to delete.\n" .
			"Please run the script again with the --delete option to really delete the newsletters.\n"
		);
		$this->assertSame( 1, $this->countRows( 'nl_newsletters', 'nl_id', $inactiveId ) );
		$this->assertSame( 1, $this->countRows( 'nl_publishers', 'nlp_newsletter_id', $inactiveId ) );
		$this->assertSame( 1, $this->countRows( 'nl_subscriptions', 'nls_newsletter_id', $inactiveId ) );
	}

	public function testRejectsInvalidBatchSize() {
		$this->maintenance->setOption( 'batch-size', 0 );
		$this->expectCallToFatalError();
		$this->expectOutputRegex( '/--batch-size option must be greater than 0/' );
		$this->maintenance->execute();
	}

	public function testDeletesInactiveNewslettersInBatches() {
		$inactiveIds = [];
		for ( $i = 1; $i <= 3; $i++ ) {
			$id = $this->insertNewsletter( "Inactive $i", false, $i );
			$this->insertRelatedRows( $id, $i );
			$inactiveIds[] = $id;
		}
		$activeId = $this->insertNewsletter( 'Active', true, 100 );
		$this->insertRelatedRows( $activeId, 4 );

		$this->maintenance->setOption( 'delete', 1 );
		$this->maintenance->setOption( 'batch-size', 2 );
		$this->maintenance->execute();

		$output = $this->getActualOutputForAssertion();
		$this->assertStringContainsString( 'Batch 1: deleted 2 newsletters', $output );
		$this->assertStringContainsString( 'Batch 2: deleted 1 newsletters', $output );
		$this->assertStringContainsString(
			'Deleted 3 inactive newsletters, 3 publishers, and 3 subscriptions in 2 batches.',
			$output
		);

		foreach ( $inactiveIds as $id ) {
			$this->assertSame( 0, $this->countRows( 'nl_newsletters', 'nl_id', $id ) );
			$this->assertSame( 0, $this->countRows( 'nl_publishers', 'nlp_newsletter_id', $id ) );
			$this->assertSame( 0, $this->countRows( 'nl_subscriptions', 'nls_newsletter_id', $id ) );
		}
		$this->assertSame( 1, $this->countRows( 'nl_newsletters', 'nl_id', $activeId ) );
		$this->assertSame( 1, $this->countRows( 'nl_publishers', 'nlp_newsletter_id', $activeId ) );
		$this->assertSame( 1, $this->countRows( 'nl_subscriptions', 'nls_newsletter_id', $activeId ) );
	}
}

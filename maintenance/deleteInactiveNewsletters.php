<?php

use MediaWiki\Maintenance\Maintenance;

// @codeCoverageIgnoreStart
$basePath = getenv( 'MW_INSTALL_PATH' ) !== false ?
	getenv( 'MW_INSTALL_PATH' ) : __DIR__ . '/../../..';

require_once $basePath . '/maintenance/Maintenance.php';
// @codeCoverageIgnoreEnd

/**
 * @author Addshore
 */
class DeleteInactiveNewsletters extends Maintenance {

	public function __construct() {
		parent::__construct();
		$this->addDescription(
			"Deletes all inactive newsletters in batches\n" .
			"These newsletters will no longer be restorable" );
		$this->addOption( 'delete', 'Performs the deletion' );
		$this->setBatchSize( 500 );
		$this->requireExtension( 'Newsletter' );
	}

	public function execute() {
		$dbw = $this->getPrimaryDB();
		$batchSize = (int)$this->getOption( 'batch-size', $this->getBatchSize() );
		if ( $batchSize <= 0 ) {
			$this->fatalError( 'The --batch-size option must be greater than 0.' );
		}

		if ( !$this->hasOption( 'delete' ) ) {
			$count = $dbw->newSelectQueryBuilder()
				->select( 'COUNT(*)' )
				->from( 'nl_newsletters' )
				->where( [ 'nl_active' => 0 ] )
				->caller( __METHOD__ )
				->fetchField();
			$this->output( "Found $count inactive newsletters to delete.\n" );
			$this->output( "Please run the script again with the --delete option "
				. "to really delete the newsletters.\n" );
			return;
		}

		$this->output( "Getting inactive newsletters...\n" );
		$batchNumber = 0;
		$totals = [
			'newsletters' => 0,
			'publishers' => 0,
			'subscriptions' => 0,
		];

		while ( true ) {
			$idsToDelete = $dbw->newSelectQueryBuilder()
				->select( 'nl_id' )
				->from( 'nl_newsletters' )
				->where( [ 'nl_active' => 0 ] )
				->orderBy( 'nl_id' )
				->limit( $batchSize )
				->caller( __METHOD__ )
				->fetchFieldValues();

			if ( !$idsToDelete ) {
				break;
			}

			$idsToDelete = array_map( 'intval', $idsToDelete );
			$batchNumber++;

			$dbw->startAtomic( __METHOD__ );

			$dbw->newDeleteQueryBuilder()
				->deleteFrom( 'nl_publishers' )
				->where( [ 'nlp_newsletter_id' => $idsToDelete ] )
				->caller( __METHOD__ )
				->execute();
			$publishersDeleted = $dbw->affectedRows();

			$dbw->newDeleteQueryBuilder()
				->deleteFrom( 'nl_subscriptions' )
				->where( [ 'nls_newsletter_id' => $idsToDelete ] )
				->caller( __METHOD__ )
				->execute();
			$subscriptionsDeleted = $dbw->affectedRows();

			$dbw->newDeleteQueryBuilder()
				->deleteFrom( 'nl_newsletters' )
				->where( [ 'nl_id' => $idsToDelete ] )
				->caller( __METHOD__ )
				->execute();
			$newslettersDeleted = $dbw->affectedRows();

			$dbw->endAtomic( __METHOD__ );

			$totals['newsletters'] += $newslettersDeleted;
			$totals['publishers'] += $publishersDeleted;
			$totals['subscriptions'] += $subscriptionsDeleted;

			$this->output(
				"Batch $batchNumber: deleted $newslettersDeleted newsletters, " .
				"$publishersDeleted publishers, and $subscriptionsDeleted subscriptions.\n"
			);

			$this->waitForReplication();
		}

		if ( $batchNumber === 0 ) {
			$this->output( "No inactive newsletters found to be deleted.\n" );
			return;
		}

		$this->output(
			"Deleted {$totals['newsletters']} inactive newsletters, " .
			"{$totals['publishers']} publishers, and " .
			"{$totals['subscriptions']} subscriptions in $batchNumber batches.\n"
		);
		$this->output( "Done!\n" );
	}

}

// @codeCoverageIgnoreStart
$maintClass = DeleteInactiveNewsletters::class;
require_once RUN_MAINTENANCE_IF_MAIN;
// @codeCoverageIgnoreEnd

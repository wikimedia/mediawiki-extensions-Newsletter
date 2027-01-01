<?php

namespace MediaWiki\Extension\Newsletter;

use MediaWiki\Status\Status;
use MediaWiki\Title\Title;

/**
 * Handles validation for newsletters
 */
class NewsletterValidator {

	/** @var string[] */
	private const REQUIRED_DATA_ON_CREATE = [
		'Name',
		'Description',
		'MainPage',
	];

	/** @var string[] */
	private const REQUIRED_DATA_ON_EDIT = [
		'Description',
		'MainPage',
	];

	public function __construct(
		private readonly array $fields,
	) {
	}

	/**
	 * Check whether all input have proper values
	 *
	 * @param bool $new
	 * @return Status fatal if invalid, good otherwise
	 */
	public function validate( $new ) {
		$requiredFields = $new ? self::REQUIRED_DATA_ON_CREATE : self::REQUIRED_DATA_ON_EDIT;
		// Check whether required fields are not empty
		foreach ( $requiredFields as $field ) {
			if ( !isset( $this->fields[ $field ] ) || trim( $this->fields[ $field ] ) === '' ) {
				return Status::newFatal( 'newsletter-input-required' );
			}
		}

		if ( $new ) {
			// Prevents random nonsensical characters in newsletter names
			// and also adds a length limit
			// (uses Title's rules now - maybe use our own?)
			$name = Title::makeTitleSafe( NS_MAIN, $this->fields['Name'] );
			if ( !$name ) {
				return Status::newFatal( 'newsletter-invalid-name' );
			}
		}
		if ( strlen( $this->fields['Description'] ) < 30 ) {
			// Should this limit be lowered?
			return Status::newFatal( 'newsletter-create-short-description-error' );
		}

		$mainTitle = $this->fields['MainPage'];
		if ( !$mainTitle ) {
			return Status::newFatal( 'newsletter-create-mainpage-error' );
		}

		if ( !$mainTitle->canExist() ) {
			return Status::newFatal( 'newsletter-create-mainpage-error' );
		}

		if ( !$mainTitle->exists() ) {
			return Status::newFatal( 'newsletter-mainpage-non-existent' );
		}

		return Status::newGood();
	}

}

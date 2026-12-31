<?php

use MediaWiki\Extension\Newsletter\Content\NewsletterContent;
use MediaWiki\Html\Html;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Title\Title;

/**
 * @covers \MediaWiki\Extension\Newsletter\Content\NewsletterContentHandler
 * @group Database
 */
class NewsletterContentHandlerTest extends MediaWikiIntegrationTestCase {

	public function testGetParserOutput() {
		$expectedText = 'Foo';
		$mainpage = $this->getExistingTestPage()->getTitle()->getPrefixedText();
		$publisher = $this->getTestSysop()->getUser()->getName();
		$text = '{
			"description": "' . $expectedText . '",
			"mainpage": "' . $mainpage . '",
			"publishers": [
				"' . $publisher . '"
			]
		}';
		$title = Title::makeTitle( NS_NEWSLETTER, 'Test' );
		$content = new NewsletterContent( $text );

		$contentRenderer = $this->getServiceContainer()->getContentRenderer();

		$parserOutput = $contentRenderer->getParserOutput( $content, $title );
		$this->assertStringContainsString( $expectedText, $parserOutput->getContentHolderText() );
	}

	public function testGetParserOutputDescriptionUsesPageLanguage() {
		$description = 'Foo';
		$mainpage = $this->getExistingTestPage()->getTitle()->getPrefixedText();
		$publisher = $this->getTestSysop()->getUser()->getName();
		$text = '{
			"description": "' . $description . '",
			"mainpage": "' . $mainpage . '",
			"publishers": [
				"' . $publisher . '"
			]
		}';
		$title = Title::makeTitle( NS_NEWSLETTER, 'Test' );
		$content = new NewsletterContent( $text );

		$services = $this->getServiceContainer();
		$userLang = $services->getLanguageFactory()->getLanguage( 'he' );
		$parserOptions = ParserOptions::newFromUserAndLang(
			$this->getTestUser()->getUserIdentity(),
			$userLang
		);

		$parserOutput = $services->getContentRenderer()->getParserOutput(
			$content,
			$title,
			null,
			$parserOptions
		);

		$pageLanguage = $title->getPageLanguage();
		$expectedDescription = Html::element(
			'div',
			[
				'lang' => $pageLanguage->getHtmlCode(),
				'dir' => $pageLanguage->getDir(),
			],
			$description
		);
		$this->assertStringContainsString(
			$expectedDescription,
			$parserOutput->getContentHolderText()
		);
	}
}

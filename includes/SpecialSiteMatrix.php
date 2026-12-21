<?php

namespace MediaWiki\Extension\SiteMatrix;

use MediaWiki\Html\Html;
use MediaWiki\Language\LanguageCode;
use MediaWiki\Language\LanguageNameUtils;
use MediaWiki\SpecialPage\SpecialPage;

class SpecialSiteMatrix extends SpecialPage {

	public function __construct(
		private readonly LanguageNameUtils $languageNameUtils,
	) {
		parent::__construct( 'SiteMatrix' );
	}

	/** @inheritDoc */
	public function execute( $par ) {
		$langNames = $this->languageNameUtils->getLanguageNames();

		$this->setHeaders();
		$this->outputHeader();

		$matrix = new SiteMatrix();

		$localLanguageNames = $this->languageNameUtils->getLanguageNames( $this->getLanguage()->getCode() );

		# Construct the HTML

		# Header row
		$s = Html::openElement( 'table', [ 'class' => 'wikitable', 'id' => 'mw-sitematrix-table' ] );
		$s .= Html::rawElement( 'tr', [],
			Html::element( 'th',
				[ 'rowspan' => 2 ],
				$this->msg( 'sitematrix-language' )->text()
			) .
			Html::element( 'th',
				[ 'colspan' => count( $matrix->getSites() ) ],
				$this->msg( 'sitematrix-project' )->text()
			)
		);
		$s .= Html::openElement( 'tr' );
		foreach ( $matrix->getNames() as $id => $name ) {
			$s .= Html::rawElement( 'th', [],
				Html::rawElement( 'a',
					[ 'href' => $matrix->getSiteUrl( $id ) ],
					$name
				)
			);
		}
		$s .= Html::closeElement( 'tr' );

		# Bulk of table
		foreach ( $matrix->getLangList() as $lang ) {
			$s .= Html::openElement( 'tr' );
			$attribs = [];
			if ( isset( $localLanguageNames[$lang] ) ) {
				$attribs['title'] = $localLanguageNames[$lang];
			}

			if ( isset( $langNames[$lang] ) ) {
				$langDisplay = Html::element( 'span',
					[ 'lang' => LanguageCode::bcp47( $lang ) ],
					$langNames[$lang] );
			} else {
				$langDisplay = '';
			}

			if ( isset( $localLanguageNames[$lang] ) &&
				strlen( $localLanguageNames[$lang] ) &&
				$langNames[$lang] !== $localLanguageNames[$lang]
			) {
				$langDisplay .= $this->msg( 'word-separator' )->escaped() .
					$this->msg( 'parentheses', $localLanguageNames[$lang] )->escaped();
			}
			$s .= Html::rawElement( 'td',
				[ 'id' => $lang ],
				Html::rawElement( 'strong', $attribs, $langDisplay )
			);

			foreach ( $matrix->getNames() as $site => $_ ) {
				if ( $matrix->exist( $lang, $site ) ) {
					$html = Html::element( 'a',
						[ 'href' => $matrix->getUrl( $lang, $site ) ],
						$lang
					);
					if ( $matrix->isClosed( $lang, $site ) ) {
						$html = Html::rawElement( 'del', [], $html );
					}
				} else {
					$html = htmlspecialchars( $lang );
				}
				$s .= Html::rawElement( 'td', [], $html );
			}
			$s .= Html::closeElement( 'tr' );
		}

		$language = $this->getLanguage();
		# Total
		$totalCount = 0;
		$s .= Html::openElement( 'tr' );
		$s .= Html::element( 'th',
			[ 'rowspan' => 2, 'id' => 'total' ],
			$this->msg( 'sitematrix-sitetotal' )->text()
		);
		foreach ( $matrix->getNames() as $site => $_ ) {
			$count = $matrix->getCountPerSite( $site );
			$totalCount += $count;
			$s .= Html::rawElement( 'th', [],
				Html::element( 'a',
					[ 'href' => $matrix->getSiteUrl( $site ) ],
					$language->formatNum( $count )
				)
			);
		}
		$s .= Html::closeElement( 'tr' );

		$s .= Html::rawElement( 'tr', [],
			Html::element( 'th',
				[ 'colspan' => count( $matrix->getNames() ) ],
				$language->formatNum( $totalCount )
			)
		);

		$s .= Html::closeElement( 'table' );

		# Specials
		$s .= Html::element( 'h2',
			[ 'id' => 'mw-sitematrix-others' ],
			$this->msg( 'sitematrix-others' )->text()
		);

		$s .= Html::openElement( 'table',
			[ 'class' => 'wikitable', 'id' => 'mw-sitematrix-other-table' ]
		);
		$s .= Html::rawElement( 'tr', [],
			Html::element( 'th', [], $this->msg( 'sitematrix-other-projects' )->text() ) .
			Html::element( 'th', [], $this->msg( 'sitematrix-other-projects-language' )->text() )
		);

		foreach ( $matrix->getSpecials() as [ $lang, $site ] ) {
			// sanity check
			if ( !$lang && !$site ) {
				continue;
			}

			$langhost = str_replace( '_', '-', $lang );
			$url = $matrix->getUrl( $lang, $site );

			# Handle options
			$flags = [];
			if ( $matrix->isPrivate( $lang . $site ) ) {
				$flags[] = $this->msg( 'sitematrix-private' )->escaped();
			}
			if ( $matrix->isFishbowl( $lang . $site ) ) {
				$flags[] = $this->msg( 'sitematrix-fishbowl' )->escaped();
			}
			if ( $matrix->isNonGlobal( $lang . $site ) ) {
				$flags[] = $this->msg( 'sitematrix-nonglobal' )->escaped();
			}
			if ( $site != 'wiki' ) {
				$langhost .= $site;
			}

			$html = $language->specialList(
				Html::element( 'a', [ 'href' => "$url/" ], $langhost ),
				implode( $this->msg( 'comma-separator' )->escaped(), $flags )
			);
			if ( $matrix->isClosed( $lang, $site ) ) {
				$html = Html::rawElement( 'del', [], $html );
			}

			$s .= Html::rawElement( 'tr', [],
				Html::rawElement( 'td', [], $html ) .
				Html::element( 'td', [], $matrix->getLanguageCode( $lang, $site ) )
			);
		}

		$s .= Html::closeElement( 'table' );

		$this->getOutput()->addHTML( $s );
		$this->getOutput()->addWikiMsg( 'sitematrix-total', $language->formatNum( $matrix->getCount() ) );
	}

	/** @inheritDoc */
	protected function getGroupName() {
		return 'wiki';
	}
}

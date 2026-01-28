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
		$s = Html::openElement( 'table', [ 'class' => 'wikitable', 'id' => 'mw-sitematrix-table' ] ) .
			"<tr>" .
			Html::element( 'th',
				[ 'rowspan' => 2 ],
				$this->msg( 'sitematrix-language' )->text() ) .
			Html::element( 'th',
				[ 'colspan' => count( $matrix->getSites() ) ],
				$this->msg( 'sitematrix-project' )->text() ) .
			"</tr>
			<tr>";
		foreach ( $matrix->getNames() as $id => $name ) {
			$s .= Html::rawElement( 'th', [],
				Html::rawElement( 'a',
					[ 'href' => $matrix->getSiteUrl( $id ) ],
					$name
				)
			);
		}
		$s .= "</tr>\n";

		# Bulk of table
		foreach ( $matrix->getLangList() as $lang ) {
			$s .= '<tr>';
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
			$s .= "</tr>\n";
		}

		$language = $this->getLanguage();
		# Total
		$totalCount = 0;
		$s .= '<tr><th rowspan="2" id="total">' .
			$this->msg( 'sitematrix-sitetotal' )->escaped() . '</th>';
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
		$s .= '</tr>';

		$s .= Html::rawElement( 'tr', [],
			Html::element( 'th',
				[ 'colspan' => count( $matrix->getNames() ) ],
				$language->formatNum( $totalCount )
			)
		);

		$s .= Html::closeElement( 'table' ) . "\n";

		# Specials
		$s .= '<h2 id="mw-sitematrix-others">' . $this->msg( 'sitematrix-others' )->escaped() . '</h2>';

		$s .= Html::openElement( 'table',
			[ 'class' => 'wikitable', 'id' => 'mw-sitematrix-other-table' ] ) .
			"<tr>" .
			Html::element( 'th', [], $this->msg( 'sitematrix-other-projects' )->text() ) .
			Html::element( 'th', [], $this->msg( 'sitematrix-other-projects-language' )->text() ) .
			"</tr>";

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
			$flagsStr = implode( ', ', $flags );
			if ( $site != 'wiki' ) {
				$langhost .= $site;
			}
			$closed = $matrix->isClosed( $lang, $site );
			$s .= '<tr><td>' . ( $closed ? '<del>' : '' ) .
				$language->specialList(
					Html::element( 'a', [ 'href' => "$url/" ], $langhost ),
					$flagsStr
				) .
				( $closed ? '</del>' : '' ) . '</td>';
			$s .= '<td>' . $matrix->getLanguageCode( $lang, $site ) . '</td>';
			$s .= "</tr>\n";
		}

		$s .= Html::closeElement( 'table' ) . "\n";

		$this->getOutput()->addHTML( $s );
		$this->getOutput()->addWikiMsg( 'sitematrix-total', $language->formatNum( $matrix->getCount() ) );
	}

	/** @inheritDoc */
	protected function getGroupName() {
		return 'wiki';
	}
}

import { __ } from '@wordpress/i18n';
import { createInterpolateElement, createElement } from '@wordpress/element';
import Link from '../components/Link';
import Section from '../components/Section';

function LikeCoinHelpPage() {
	const migrationDescription = createInterpolateElement(
		__(
			'Liker Land is now 3ook.com. Read <MigrationGuide/> to learn what changed for authors and readers.',
			'likecoin'
		),
		{
			MigrationGuide: createElement( Link, {
				text: __( 'the migration guide', 'likecoin' ),
				linkAddress: 'https://review.3ook.com/p/liker-land-3ookcom',
			} ),
		}
	);
	return (
		<div className="lcp-nav-tab-panel likecoin">
			<Section title={ __( 'Getting Started', 'likecoin' ) } />
			<div className="lcp-card">
				<h2>{ __( 'What changed in 5.0', 'likecoin' ) }</h2>
				<p>
					{ __(
						'The LikeCoin button, the ISCN badge and the Writing NFT blocks are retired, because the like.co services behind them have shut down. Posts that still contain them now show nothing in their place, so you do not need to edit old posts.',
						'likecoin'
					) }
				</p>
				<p>{ migrationDescription }</p>
			</div>
			<div className="lcp-card">
				<h2>{ __( 'Publish to Internet Archive', 'likecoin' ) }</h2>
				<p>
					{ __(
						'Add your Internet Archive S3 keys in Plugin Setting, and every post you publish is sent to the Wayback Machine to be saved.',
						'likecoin'
					) }
				</p>
			</div>
			<div className="lcp-card">
				<h2>{ __( 'Web Monetization', 'likecoin' ) }</h2>
				<p>
					{ __(
						'Add your wallet address in Plugin Setting to receive payments from visitors who use a Web Monetization provider.',
						'likecoin'
					) }
				</p>
			</div>
		</div>
	);
}

export default LikeCoinHelpPage;

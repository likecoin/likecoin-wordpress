import { __ } from '@wordpress/i18n';
import { createInterpolateElement, createElement } from '@wordpress/element';
import Link from '../../Link';

function InternetArchiveDescription() {
	const localizedInternetArchiveShortIntro = createInterpolateElement(
		__(
			'<InternetArchive/> is a non-profit digital library offering free universal access to books, movies & music, as well as hundreds of billions of archived web pages.',
			'likecoin'
		),
		{
			InternetArchive: createElement( Link, {
				text: __( 'Internet Archive (archive.org)', 'likecoin' ),
				linkAddress: 'https://archive.org/',
			} ),
		}
	);
	return (
		<>
			<p>{ localizedInternetArchiveShortIntro }</p>
			<p>
				{ __(
					'When this is on, every post, page or other public post type you publish or update is sent to the Wayback Machine to be saved, at most once every 10 minutes per post. The result shows in the Internet Archive column of your post lists.',
					'likecoin'
				) }
			</p>
		</>
	);
}

export default InternetArchiveDescription;

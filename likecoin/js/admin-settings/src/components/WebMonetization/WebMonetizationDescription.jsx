import { __ } from '@wordpress/i18n';
import { createInterpolateElement, createElement } from '@wordpress/element';
import Link from '../Link';

function WebMonetizationDescription() {
	const intro = createInterpolateElement(
		__(
			'<WebMonetization/> lets visitors who use a Web Monetization provider send small payments to your wallet while they read. Enter your wallet address and the plugin adds a monetization link to every page.',
			'likecoin'
		),
		{
			WebMonetization: createElement( Link, {
				text: __( 'Web Monetization', 'likecoin' ),
				linkAddress: 'https://webmonetization.org/',
			} ),
		}
	);
	const legacy = __(
		'A payment pointer that starts with $ also works: it is saved as the matching wallet address.',
		'likecoin'
	);
	return (
		<div>
			<p>{ intro }</p>
			<p>{ legacy }</p>
		</div>
	);
}

export default WebMonetizationDescription;

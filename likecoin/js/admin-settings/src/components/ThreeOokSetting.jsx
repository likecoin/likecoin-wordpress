import {
	useState,
	useEffect,
	useImperativeHandle,
	forwardRef,
	createInterpolateElement,
	createElement,
} from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

import { API_ENDPOINTS } from '../store/constants';
import CheckBox from './CheckBox';
import FormTable from './FormTable';
import FormTableRow from './FormTableRow';
import Link from './Link';
import Section from './Section';

function ThreeOokSetting( _, ref ) {
	const [ siteHandle, setSiteHandle ] = useState( '' );
	const [ referralEnabled, setReferralEnabled ] = useState( true );

	useEffect( () => {
		apiFetch( { path: API_ENDPOINTS.THREE_OOK } )
			.then( ( response ) => {
				const data = response.data || {};
				setSiteHandle(
					data.site_handle ? `@${ data.site_handle }` : ''
				);
				setReferralEnabled( data.referral_enabled !== false );
			} )
			.catch( () => {} );
	}, [] );

	useImperativeHandle( ref, () => ( {
		submit: () =>
			apiFetch( {
				method: 'POST',
				path: API_ENDPOINTS.THREE_OOK,
				data: { siteHandle, referralEnabled },
			} ),
	} ) );

	const intro = createInterpolateElement(
		__(
			'Add 3ook.com books to your posts with the 3ook.com Book block or the [3ook_book url="…"] shortcode. Book links carry a referral, so you earn <Affiliate/> on sales they bring.',
			'likecoin'
		),
		{
			Affiliate: createElement( Link, {
				text: __( 'affiliate commission', 'likecoin' ),
				linkAddress: 'https://3ook.com',
			} ),
		}
	);

	return (
		<>
			<Section title={ __( '3ook.com', 'likecoin' ) } />
			<p>{ intro }</p>
			<FormTable>
				<FormTableRow
					title={ __( 'Site 3ook.com handle', 'likecoin' ) }
					details={ __(
						'Used for posts whose author has not set a handle in their profile.',
						'likecoin'
					) }
				>
					<input
						id="likecoin_3ook_site_handle"
						type="text"
						className="regular-text"
						placeholder="@yourname"
						value={ siteHandle }
						onChange={ ( e ) => setSiteHandle( e.target.value ) }
					/>
					<br />
				</FormTableRow>
				<CheckBox
					checked={ referralEnabled }
					handleCheck={ setReferralEnabled }
					title={ __( 'Referral links', 'likecoin' ) }
					details={ __(
						'Add ?from=@handle to 3ook.com book links',
						'likecoin'
					) }
				/>
			</FormTable>
		</>
	);
}

export default forwardRef( ThreeOokSetting );

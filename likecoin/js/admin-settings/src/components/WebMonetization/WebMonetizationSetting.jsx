import {
	useRef,
	useState,
	useEffect,
	useImperativeHandle,
	forwardRef,
} from '@wordpress/element';
import { useSelect, useDispatch } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

import { OTHER_SETTING_STORE_NAME } from '../../store/other-setting-store';

import CheckBox from '../CheckBox';
import FormTable from '../FormTable';
import Section from '../Section';

import WebMonetizationDescription from './WebMonetizationDescription';

function WebMonetizationSetting( _, ref ) {
	const DBPaymentPointer = useSelect( ( select ) =>
		select( OTHER_SETTING_STORE_NAME ).selectPaymentPointer()
	);
	const { postPaymentPointer } = useDispatch( OTHER_SETTING_STORE_NAME );
	const [ showWebMonetization, setShowWebMonetization ] =
		useState( !! DBPaymentPointer );
	useEffect( () => {
		setShowWebMonetization( !! DBPaymentPointer );
	}, [ DBPaymentPointer ] );
	const paymentPointerRef = useRef();
	async function confirmHandler() {
		// Saving an empty value turns Web Monetization off.
		const value = showWebMonetization
			? paymentPointerRef.current.value
			: '';
		await postPaymentPointer( value ); // change global state & DB
	}
	useImperativeHandle( ref, () => ( {
		submit: confirmHandler,
	} ) );
	return (
		<>
			<Section title={ __( 'Web Monetization', 'likecoin' ) } />
			<WebMonetizationDescription />
			<FormTable>
				<CheckBox
					checked={ showWebMonetization }
					handleCheck={ setShowWebMonetization }
					title={ __( 'Web Monetization', 'likecoin' ) }
					details={ __( 'Enable', 'likecoin' ) }
				/>
			</FormTable>
			{ showWebMonetization && (
				<FormTable>
					<tr>
						<th scope="row">
							<label htmlFor="site_payment_pointer">
								{ __( 'Wallet address', 'likecoin' ) }
							</label>
						</th>
						<td>
							<input
								type="text"
								id="site_payment_pointer"
								placeholder="https://wallet.example.com/alice"
								defaultValue={ DBPaymentPointer }
								ref={ paymentPointerRef }
							/>{ ' ' }
							<a
								rel="noopener noreferrer"
								target="_blank"
								href="https://webmonetization.org/developers/get-started"
							>
								{ __(
									'How do I get a wallet address?',
									'likecoin'
								) }
							</a>
						</td>
					</tr>
				</FormTable>
			) }
		</>
	);
}

export default forwardRef( WebMonetizationSetting );

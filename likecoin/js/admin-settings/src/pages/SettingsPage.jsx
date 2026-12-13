import { __ } from '@wordpress/i18n';
import { useRef, useState, useCallback } from '@wordpress/element';
import PublishSetting from '../components/PublishSetting';
import ThreeOokSetting from '../components/ThreeOokSetting';
import WebMonetizationSetting from '../components/WebMonetization/WebMonetizationSetting';
import SubmitButton from '../components/SubmitButton';
import SettingNotice from '../components/SettingNotice';

function SettingsPage() {
	const [ savedSuccessful, setSavedSuccessful ] = useState( false );
	const [ errorMessage, setErrorMessage ] = useState( '' );
	const threeOokSettingRef = useRef();
	const publishSettingRef = useRef();
	const webMonetizationSettingRef = useRef();

	const confirmHandler = useCallback( async ( e ) => {
		setSavedSuccessful( false );
		setErrorMessage( '' );
		e.preventDefault();
		try {
			await Promise.all( [
				threeOokSettingRef.current.submit(),
				publishSettingRef.current.submit(),
				webMonetizationSettingRef.current.submit(),
			] );
			setSavedSuccessful( true );
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		} catch ( error ) {
			setErrorMessage(
				( error && error.message ) ||
					__( 'Settings could not be saved.', 'likecoin' )
			);
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		}
	}, [] );

	const handleNoticeDismiss = useCallback( ( e ) => {
		e.preventDefault();
		setSavedSuccessful( false );
		setErrorMessage( '' );
	}, [] );
	return (
		<form className="likecoin" onSubmit={ confirmHandler }>
			{ savedSuccessful && (
				<SettingNotice
					text={ __( 'Settings Saved', 'likecoin' ) }
					className="notice-success"
					handleNoticeDismiss={ handleNoticeDismiss }
				/>
			) }
			{ errorMessage && (
				<SettingNotice
					text={ errorMessage }
					className="notice-error"
					handleNoticeDismiss={ handleNoticeDismiss }
				/>
			) }
			<ThreeOokSetting ref={ threeOokSettingRef } />
			<hr />
			<PublishSetting ref={ publishSettingRef } />
			<hr />
			<WebMonetizationSetting ref={ webMonetizationSettingRef } />
			<SubmitButton />
		</form>
	);
}

export default SettingsPage;

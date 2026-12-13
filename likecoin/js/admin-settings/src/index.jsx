import { createRoot } from '@wordpress/element';
import { HashRouter as Router } from 'react-router-dom';
import './index.css';
import App from './App';
import { appSelector } from './appData';

const appAnchorElement = document.querySelector( appSelector );
if ( appAnchorElement ) {
	createRoot( appAnchorElement ).render(
		<Router>
			<App />
		</Router>
	);
}

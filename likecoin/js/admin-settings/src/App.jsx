import { Routes, Route, Navigate } from 'react-router-dom';
import Header from './components/Header';
import MainSettingLayout from './pages/MainSettingLayout';
import SettingsPage from './pages/SettingsPage';
import SponsorLikecoinPage from './pages/SponsorLikecoinPage';
import LikeCoinHelpPage from './pages/LikeCoinHelpPage';
import { canManageOptions } from './appData';

function App() {
	// An empty h2 under .wrap is used for displaying notice
	// https://wordpress.stackexchange.com/questions/220650/how-to-change-the-location-of-admin-notice-in-html-without-using-javascript
	return (
		<div className="wrap">
			<h2> </h2>
			<Header />
			<Routes>
				<Route path="" element={ <MainSettingLayout /> }>
					<Route
						index
						element={
							canManageOptions ? (
								<SettingsPage />
							) : (
								<Navigate to="/about" replace />
							)
						}
					/>
					<Route path="about" element={ <SponsorLikecoinPage /> } />
				</Route>
				<Route path="help" element={ <LikeCoinHelpPage /> } />
				<Route path="*" element={ <Navigate to="/" replace /> } />
			</Routes>
		</div>
	);
}

export default App;

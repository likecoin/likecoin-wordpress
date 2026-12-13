import { render } from '@wordpress/element';
import React from 'react';
import { HashRouter as Router } from 'react-router-dom';
import './index.css';
import App from './App';
import { appSelector } from './appData';

const appAnchorElement = document.querySelector(appSelector);
if (appAnchorElement) {
  render(
    <Router>
      <App />
    </Router>,
    appAnchorElement,
  );
}

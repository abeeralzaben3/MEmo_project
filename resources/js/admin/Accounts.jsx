import React from 'react';
import { createRoot } from 'react-dom/client';
import Accounts from './accounts/Accounts.jsx';

const host = document.querySelector('[data-account-directory]');
createRoot(host).render(<Accounts endpoint={host.dataset.url}/>);

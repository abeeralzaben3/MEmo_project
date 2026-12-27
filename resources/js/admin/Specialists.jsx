import React from 'react';
import { createRoot } from 'react-dom/client';
import Directory from './specialists/Directory.jsx';

const host = document.querySelector('[data-specialist-directory]');
createRoot(host).render(<Directory child={host.dataset.children === '1'}/>);

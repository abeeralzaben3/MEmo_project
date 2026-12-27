import { createRoot } from 'react-dom/client';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router';

import AdminLayout from './layouts/AdminLayout.jsx';
import DashboardPage from './features/dashboard/DashboardPage.jsx';
import AccountsPage from './features/accounts/AccountsPage.jsx';
import SpecialistsPage from './features/specialists/SpecialistsPage.jsx';
import LoginPage from './features/auth/LoginPage.jsx';
import AssignmentsPage from './features/assignments/AssignmentsPage.jsx';
import SubscriptionsPage from './features/subscriptions/SubscriptionsPage.jsx';
import '@fontsource-variable/inter/index.css';
import '@fontsource-variable/jetbrains-mono/index.css';
import './styles/admin.css';

createRoot(document.getElementById('root')).render(
  <BrowserRouter>
    <Routes>
      <Route path="/admin" element={<AdminLayout />}>
        <Route index element={<DashboardPage />} />
        <Route path="specialists" element={<SpecialistsPage />} />
        <Route path="children" element={<SpecialistsPage child />} />
        <Route path="learning-structure" element={<Navigate replace to="/admin" />} />
        <Route path="accounts" element={<AccountsPage />} />
        <Route path="activities" element={<Navigate replace to="/admin/assignments" />} />
        <Route path="assignments" element={<AssignmentsPage />} />
        <Route path="subscriptions" element={<SubscriptionsPage />} />
      </Route>

      <Route path="/admin/login" element={<LoginPage />} />

      <Route
        path="*"
        element={
          <main>
            <h1>Page not found</h1>
          </main>
        }
      />
    </Routes>
  </BrowserRouter>
);
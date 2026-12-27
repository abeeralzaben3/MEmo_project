import { Navigate } from 'react-router';

export default function NewAccountPage() {
  return <Navigate replace to="/admin/accounts?new=1" />;
}

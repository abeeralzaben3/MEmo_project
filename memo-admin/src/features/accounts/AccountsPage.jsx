import { useSearchParams } from 'react-router';
import Accounts from '@memo-admin/accounts/Accounts.jsx';

export default function AccountsPage() {
  const [params, setParams] = useSearchParams();
  return <Accounts params={params} navigate={setParams} />;
}

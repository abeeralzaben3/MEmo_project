import { useSearchParams } from 'react-router';
import Directory from '@memo-admin/specialists/Directory.jsx';

export default function SpecialistsPage({child = false}) {
  const [params,navigate] = useSearchParams();
  return <Directory key={child ? "children" : "specialists"} child={child} params={params} navigate={navigate}/>;
}

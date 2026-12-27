export const groups = [
  ['Overview', [['Dashboard', '/admin', 'grid']]],
  ['Management', [
    ['Accounts', '/admin/accounts', 'users'],
    ['Specialists', '/admin/specialists', 'badge'],
    ['Children', '/admin/children', 'users'],
  ]],
  ['Operations', [
    ['Assignments', '/admin/assignments', 'check'],
    ['Subscriptions', '/admin/subscriptions', 'card'],
  ]],
];

export const pages = groups.flatMap(([, links]) => links);
const paths = {
  grid: 'M3 3h7v18H3z M14 3h7v7h-7z M14 14h7v7h-7z',
  users: 'M10 8a3.5 3.5 0 1 1-7 0 3.5 3.5 0 1 1 7 0 M1 20v-1a5.5 5.5 0 0 1 11 0v1z M14 5a3.5 3.5 0 1 1 0 6.5 M15 14q7-1 7 6h-7',
  badge: 'M12 2l3 2 4 .5.5 4L22 12l-2.5 3.5-.5 4-4 .5-3 2-3-2-4-.5-.5-4L2 12l2.5-3.5.5-4L9 4z M8 12l3 3 5-6',
  tree: 'M9 3h6v5H9z M12 8v4 M5 16v-4h14v4 M2 16h6v5H2z M16 16h6v5h-6z',
  book: 'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
  check: 'M9 5H4v16h16V5h-5 M9 3h6v4H9z M8 14l3 3 5-6',
  card: 'M4 5h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2 M2 10h20 M6 15h3',
  search: 'M17 10a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0 M15 15l7 7',
  bell: 'M5 10a7 7 0 0 1 14 0q0 6 2 7H3q2-1 2-7 M10 20q2 3 4 0 M12 2v1',
  settings: 'M10 2h4l.6 2.6 2 .9 2.4-1.2 2.6 3-1.5 2.3.5 2.1 2 1.5-1.2 3.8-2.8-.1-1.6 1.6.1 2.4-3.8 1.1-1.5-2-2.2-.3-2.1 1.4-3-2.7 1-2.4-.9-2L2 13.5v-4L4.6 9l1-2-1-2 3-2 1.6 1z M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
  logout: 'M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5M10 12h11m-5-5 5 5-5 5',
  down: 'M5 9l7 7 7-7',
  menu: 'M3 6h18M3 12h18M3 18h18',
  close: 'M5 5l14 14M19 5L5 19',
};

export function Icon({ name, size = 19 }) {
  return <svg aria-hidden="true" width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"><path d={paths[name]} /></svg>;
}

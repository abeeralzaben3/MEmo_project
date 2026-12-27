import './data-table.css';

export default function DataTable({ caption, columns, rows, emptyMessage }) {
  return (
    <div className="data-table-scroll">
      <table className="data-table">
        <caption>{caption}</caption>

        <thead>
          <tr>
            {columns.map(({ key, label }) => (
              <th key={key} scope="col">{label}</th>
            ))}
          </tr>
        </thead>

        <tbody>
          {rows.length === 0 ? (
            <tr>
              <td colSpan={columns.length} className="data-table-empty">
                {emptyMessage}
              </td>
            </tr>
          ) : (
            rows.map((row) => (
              <tr key={row.id}>
                {columns.map(({ key, render }) => (
                  <td key={key}>
                    {render ? render(row) : (row[key] ?? '—')}
                  </td>
                ))}
              </tr>
            ))
          )}
        </tbody>
      </table>
    </div>
  );
}
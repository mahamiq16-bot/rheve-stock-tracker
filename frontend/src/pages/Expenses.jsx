import { useEffect, useState } from 'react';
import api from '../api';
import ConfirmDialog from './ConfirmDialog';

const CATEGORIES = ['Rent', 'Salaries', 'Marketing', 'Shipping', 'Packaging', 'Utilities', 'Other'];

const thisMonth = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
};
const today = () => {
  const d = new Date();
  return `${thisMonth()}-${String(d.getDate()).padStart(2, '0')}`;
};
const emptyForm = () => ({ expense_date: today(), category: '', amount: '', note: '' });
const money = (n) => 'Rs ' + Number(n).toLocaleString();

export default function Expenses() {
  const [month, setMonth] = useState(thisMonth());
  const [data, setData] = useState({ expenses: [], totals: { overall: 0, by_category: {} } });
  const [form, setForm] = useState(emptyForm());
  const [editingId, setEditingId] = useState(null);
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState('');
  const [blocked, setBlocked] = useState(false);
  const [search, setSearch] = useState('');
  const [toDelete, setToDelete] = useState(null);

  const load = () => {
    api.get('/expenses', { params: { month } })
      .then((res) => { setData(res.data); setBlocked(false); })
      .catch((err) => { if (err.response?.status === 403) setBlocked(true); });
  };

  useEffect(load, [month]);

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  const submit = (e) => {
    e.preventDefault();
    setErrors({});
    setMessage('');
    const request = editingId
      ? api.put(`/expenses/${editingId}`, form)
      : api.post('/expenses', form);

    request
      .then(() => {
        setMessage(editingId ? 'Changes saved.' : 'Expense added.');
        setForm(emptyForm());
        setEditingId(null);
        load();
      })
      .catch((err) => {
        if (err.response?.status === 422) {
          const flat = {};
          Object.entries(err.response.data.errors).forEach(([k, v]) => { flat[k] = v[0]; });
          setErrors(flat);
        } else {
          setMessage('Something went wrong. Please try again.');
        }
      });
  };

  const startEdit = (x) => {
    setEditingId(x.id);
    setForm({ expense_date: x.expense_date, category: x.category, amount: x.amount, note: x.note || '' });
    setErrors({});
    setMessage('');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const remove = () => {
    const x = toDelete;
    setToDelete(null);
    api.delete(`/expenses/${x.id}`).then(() => { setMessage('Expense deleted.'); load(); });
  };

  if (blocked) {
    return (
      <div className="table-card" style={{ padding: 24 }}>
        <h2>Expenses</h2>
        <p>Only the owner (admin) can view and manage expenses.</p>
      </div>
    );
  }

  const err = (name) => errors[name] && <div style={{ color: '#b00020', fontSize: 13 }}>{errors[name]}</div>;
  const categories = Object.entries(data.totals.by_category);

  const q = search.trim().toLowerCase();
  const visible = data.expenses.filter((x) =>
    !q || [x.expense_date, x.category, x.note || '', String(x.amount)].some((v) => v.toLowerCase().includes(q))
  );
  const visibleTotal = Math.round(visible.reduce((sum, x) => sum + Number(x.amount), 0) * 100) / 100;

  // Downloads what is on screen (so a search is respected) as a CSV that opens in Excel.
  const downloadCsv = () => {
    // Stops text starting with = + - @ from being run as a formula in Excel.
    const safe = (v) => (/^[=+\-@]/.test(v) ? `'${v}` : v);
    const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
    const rows = [
      ['Date', 'Category', 'Note', 'Amount (Rs)'],
      ...visible.map((x) => [x.expense_date, x.category, safe(x.note || ''), x.amount]),
      ['Total', '', '', visibleTotal],
    ];
    const csv = '\uFEFF' + rows.map((r) => r.map(esc).join(',')).join('\r\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `rheve-expenses-${month}${q ? '-filtered' : ''}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <div>
      <div className="page-head">
        <h1>Expenses</h1>
        <div className="actions">
          <input type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
        </div>
      </div>

      {message && <p style={{ color: '#1b6e2d' }}>{message}</p>}

      <div className="stats">
        <div className="stat"><div className="stat-value">{money(data.totals.overall)}</div><div className="stat-label">Total this month</div></div>
        {categories.map(([name, total]) => (
          <div className="stat" key={name}><div className="stat-value">{money(total)}</div><div className="stat-label">{name}</div></div>
        ))}
      </div>

      <form className="table-card" onSubmit={submit} style={{ padding: 20, margin: '20px 0' }}>
        <h3>{editingId ? 'Edit expense' : 'Add expense'}</h3>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: 12 }}>
          <label>Date
            <input type="date" name="expense_date" value={form.expense_date} onChange={change} />
            {err('expense_date')}
          </label>
          <label>Category
            <select name="category" value={form.category} onChange={change}>
              <option value="">Choose…</option>
              {CATEGORIES.map((c) => <option key={c} value={c}>{c}</option>)}
            </select>
            {err('category')}
          </label>
          <label>Amount (Rs)
            <input name="amount" value={form.amount} onChange={change} placeholder="15000" />
            {err('amount')}
          </label>
          <label>Note
            <input name="note" value={form.note} onChange={change} placeholder="Optional" />
            {err('note')}
          </label>
        </div>
        <div style={{ marginTop: 14, display: 'flex', gap: 8 }}>
          <button type="submit">{editingId ? 'Save changes' : 'Add expense'}</button>
          {editingId && (
            <button type="button" className="secondary" onClick={() => { setEditingId(null); setForm(emptyForm()); setErrors({}); }}>
              Cancel
            </button>
          )}
        </div>
      </form>

      <div className="table-card">
        <input
          type="search"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Search by category, note, date or amount"
          style={{ width: '100%', marginBottom: 12 }}
        />
        <table>
          <thead>
            <tr><th>Date</th><th>Category</th><th>Note</th><th>Amount</th><th></th></tr>
          </thead>
          <tbody>
            {visible.length === 0 && (
              <tr>
                <td colSpan="5">
                  {data.expenses.length === 0
                    ? 'No expenses recorded for this month.'
                    : 'No expenses match your search.'}
                </td>
              </tr>
            )}
            {visible.map((x) => (
              <tr key={x.id}>
                <td>{x.expense_date}</td>
                <td>{x.category}</td>
                <td>{x.note}</td>
                <td>{money(x.amount)}</td>
                <td>
                  <a href="#edit" onClick={(e) => { e.preventDefault(); startEdit(x); }}>Edit</a>
                  {' · '}
                  <a href="#delete" onClick={(e) => { e.preventDefault(); setToDelete(x); }}>Delete</a>
                </td>
              </tr>
            ))}
          </tbody>
        </table>

        <div
          style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            marginTop: 12,
            paddingTop: 12,
            borderTop: '1px solid #e5e5e0',
          }}
        >
          <button type="button" className="secondary" onClick={downloadCsv} disabled={visible.length === 0}>
            Download CSV (opens in Excel)
          </button>
          <strong>
            {q
              ? `Total of ${visible.length} matching ${visible.length === 1 ? 'expense' : 'expenses'}: `
              : 'Total shown: '}
            {money(visibleTotal)}
          </strong>
        </div>
      </div>

      <ConfirmDialog
        open={toDelete !== null}
        title="Delete expense"
        message={toDelete ? `Delete this ${toDelete.category} expense of ${money(toDelete.amount)}? This cannot be undone.` : ''}
        confirmLabel="Delete"
        danger
        onConfirm={remove}
        onCancel={() => setToDelete(null)}
      />
    </div>
  );
}
import { useEffect, useState } from 'react';
import { motion } from 'framer-motion';
import api from '../api';
import LogoLoader from './LogoLoader';
import ConfirmDialog from './ConfirmDialog';

const money = (n) => (n < 0 ? '-Rs ' : 'Rs ') + Math.abs(Number(n)).toLocaleString();

export default function LaunchFund() {
  const [data, setData] = useState(null);
  const [form, setForm] = useState({ name: '', target_amount: '', set_aside_percent: '10' });
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState('');
  const [blocked, setBlocked] = useState(false);
  const [failed, setFailed] = useState(false);
  const [saving, setSaving] = useState(false);
  const [toRemove, setToRemove] = useState(null);

  const apply = (d) => {
    setData(d);
    if (d.launch) {
      setForm({
        name: d.launch.name,
        target_amount: String(d.launch.target_amount),
        set_aside_percent: String(d.launch.set_aside_percent),
      });
    }
  };

  useEffect(() => {
    api.get('/launch-fund')
      .then((res) => apply(res.data))
      .catch((err) => {
        if (err.response?.status === 403) setBlocked(true);
        else setFailed(true);
      });
  }, []);

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  const save = async (e) => {
    e.preventDefault();
    setErrors({});
    setMessage('');
    setSaving(true);
    try {
      const res = await api.put('/launch-fund', form);
      apply(res.data);
      setMessage('Launch fund saved.');
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data.errors);
      else setMessage('Something went wrong. Try again.');
    } finally {
      setSaving(false);
    }
  };

  const remove = async () => {
    const month = toRemove;
    setToRemove(null);
    try {
      const res = await api.delete(`/launch-fund/contributions/${month}`);
      apply(res.data);
      setMessage('');
    } catch {
      setMessage('Could not remove that month. Try again.');
    }
  };

  if (blocked) {
    return (
      <div className="table-card" style={{ padding: 24 }}>
        <h2>Launch fund</h2>
        <p>Only the owner (admin) can use the launch fund.</p>
      </div>
    );
  }
  if (failed) return <p style={{ color: '#b00020' }}>Could not load the launch fund. Please try again.</p>;
  if (!data) return <LogoLoader label="Loading launch fund" />;

  const launch = data.launch;

  return (
    <div>
      <div className="page-head">
        <h1>Launch fund</h1>
      </div>

      <form className="table-card" style={{ padding: 20, marginBottom: 24 }} onSubmit={save} noValidate>
        <h3 style={{ margin: '0 0 12px' }}>{launch ? 'Launch details' : 'Set up your launch fund'}</h3>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: 16 }}>
          <label>
            Launch name
            <input name="name" value={form.name} onChange={change} placeholder="e.g. Winter collection" />
            {errors.name && <span className="error">{errors.name[0]}</span>}
          </label>
          <label>
            Target amount (Rs)
            <input name="target_amount" value={form.target_amount} onChange={change} placeholder="e.g. 500000" />
            {errors.target_amount && <span className="error">{errors.target_amount[0]}</span>}
          </label>
          <label>
            Set aside from net profit (%)
            <input name="set_aside_percent" value={form.set_aside_percent} onChange={change} placeholder="e.g. 10" />
            {errors.set_aside_percent && <span className="error">{errors.set_aside_percent[0]}</span>}
          </label>
        </div>
        <div style={{ marginTop: 16, display: 'flex', gap: 12, alignItems: 'center' }}>
          <button type="submit" disabled={saving}>{saving ? 'Saving...' : 'Save launch fund'}</button>
          {message && <span>{message}</span>}
        </div>
      </form>

      {launch && (
        <>
          <div className="stats" style={{ gridTemplateColumns: 'repeat(auto-fit, minmax(190px, 1fr))' }}>
            <div className="stat"><div className="stat-value">{money(data.saved_total)}</div><div className="stat-label">Total saved</div></div>
            <div className="stat"><div className="stat-value">{money(launch.target_amount)}</div><div className="stat-label">Target</div></div>
            <div className="stat"><div className="stat-value">{money(data.remaining)}</div><div className="stat-label">Still needed</div></div>
          </div>

          <div className="table-card" style={{ padding: 20, margin: '24px 0' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 8 }}>
              <strong>{launch.name}</strong>
              <span>{data.progress_percent}% of target</span>
            </div>
            <div style={{ background: '#e5e5e0', height: 16, borderRadius: 8, overflow: 'hidden' }}>
              <motion.div
                style={{ height: '100%', background: '#111' }}
                initial={{ width: 0 }}
                animate={{ width: `${data.progress_percent}%` }}
                transition={{ duration: 1, ease: 'easeOut' }}
              />
            </div>
          </div>
        </>
      )}

      <div className="table-card">
        <h3 style={{ margin: '0 0 8px' }}>Amounts set aside</h3>
        <table>
          <thead>
            <tr><th>Month</th><th style={{ textAlign: 'right' }}>Amount</th><th></th></tr>
          </thead>
          <tbody>
            {data.contributions.length === 0 && (
              <tr><td colSpan="3">Nothing recorded yet. Record the amount from the Profit &amp; loss page.</td></tr>
            )}
            {data.contributions.map((c) => (
              <tr key={c.month}>
                <td>{c.month}</td>
                <td style={{ textAlign: 'right' }}>{money(c.amount)}</td>
                <td style={{ textAlign: 'right' }}>
                  <button type="button" className="secondary" onClick={() => setToRemove(c.month)}>Remove</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <ConfirmDialog
        open={toRemove !== null}
        title="Remove amount"
        message={`Remove the amount recorded for ${toRemove}? The total saved and the progress bar will go down.`}
        confirmLabel="Remove"
        danger
        onConfirm={remove}
        onCancel={() => setToRemove(null)}
      />
    </div>
  );
}
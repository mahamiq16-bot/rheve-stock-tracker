import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api';
import LogoLoader from './LogoLoader';

const thisMonth = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
};
const money = (n) => (n < 0 ? '-Rs ' : 'Rs ') + Math.abs(Number(n)).toLocaleString();

export default function ProfitLoss() {
  const [month, setMonth] = useState(thisMonth());
  const [pl, setPl] = useState(null);
  const [blocked, setBlocked] = useState(false);
  const [failed, setFailed] = useState(false);
  const [amount, setAmount] = useState('');
  const [setAsideError, setSetAsideError] = useState('');
  const [setAsideMessage, setSetAsideMessage] = useState('');

  const load = () => {
    setFailed(false);
    api.get('/profit-loss', { params: { month } })
      .then((res) => {
        setPl(res.data);
        setBlocked(false);
        const recorded = res.data.set_aside_recorded;
        setAmount(recorded != null ? String(recorded) : String(res.data.set_aside_suggested ?? ''));
      })
      .catch((err) => {
        if (err.response?.status === 403) setBlocked(true);
        else setFailed(true);
      });
  };

  useEffect(() => {
    setSetAsideError('');
    setSetAsideMessage('');
    load();
  }, [month]);

  const saveSetAside = async (e) => {
    e.preventDefault();
    setSetAsideError('');
    setSetAsideMessage('');
    try {
      await api.post('/launch-fund/contributions', { month, amount });
      setSetAsideMessage('Recorded.');
      load();
    } catch (err) {
      if (err.response?.status === 422) {
        const errs = err.response.data.errors || {};
        setSetAsideError((errs.amount || errs.month || ['Check the amount.'])[0]);
      } else {
        setSetAsideError('Something went wrong. Try again.');
      }
    }
  };

  if (blocked) {
    return (
      <div className="table-card" style={{ padding: 24 }}>
        <h2>Profit and loss</h2>
        <p>Only the owner (admin) can view profit and loss.</p>
      </div>
    );
  }

  const row = (label, value, opts = {}) => (
    <tr style={opts.strong ? { fontWeight: 700 } : undefined}>
      <td style={{ paddingLeft: opts.indent ? 24 : undefined }}>{label}</td>
      <td style={{ textAlign: 'right' }}>{value}</td>
    </tr>
  );

  const categories = pl ? Object.entries(pl.expenses_by_category) : [];
  const isLoss = pl && pl.net_profit < 0;
  const recorded = pl ? Number(pl.set_aside_recorded ?? 0) : 0;

  return (
    <div>
      <div className="page-head">
        <h1>Profit and loss</h1>
        <div className="actions">
          <input type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
        </div>
      </div>

      {failed && <p style={{ color: '#b00020' }}>Could not load the figures. Please try again.</p>}
      {!pl && !failed && <LogoLoader label="Loading figures" />}

      {pl && (
        <>
          <div className="stats" style={{ gridTemplateColumns: 'repeat(auto-fit, minmax(190px, 1fr))' }}>
            <div className="stat"><div className="stat-value">{money(pl.revenue)}</div><div className="stat-label">Sales</div></div>
            <div className="stat"><div className="stat-value">{money(pl.gross_profit)}</div><div className="stat-label">Gross profit</div></div>
            <div className="stat"><div className="stat-value">{money(pl.expenses_total)}</div><div className="stat-label">Expenses</div></div>
            <div className="stat">
              <div className="stat-value" style={{ color: isLoss ? '#b00020' : '#1b6e2d' }}>{money(pl.net_profit)}</div>
              <div className="stat-label">{isLoss ? 'Net loss' : 'Net profit'}</div>
            </div>
            {pl.launch_set && (
              <div className="stat">
                <div className="stat-value">{money(pl.net_after_set_aside)}</div>
                <div className="stat-label">Net profit after set-aside</div>
              </div>
            )}
          </div>

          {(pl.missing_cost_lines > 0 || pl.unpriced_sale_lines > 0) && (
            <div className="table-card" style={{ padding: 16, margin: '20px 0', borderLeft: '4px solid #c77700' }}>
              <strong>Some sales could not be fully counted.</strong>
              {pl.missing_cost_lines > 0 && (
                <div>{pl.missing_cost_lines} sale line(s) have no cost price, so profit may look higher than it is.</div>
              )}
              {pl.unpriced_sale_lines > 0 && (
                <div>{pl.unpriced_sale_lines} earlier sale line(s) have no sale price saved and are left out of the figures.</div>
              )}
            </div>
          )}

          <div className="table-card" style={{ padding: 20, margin: '20px 0' }}>
            <h3 style={{ margin: '0 0 8px' }}>Launch fund set-aside</h3>
            {!pl.launch_set ? (
              <p>No launch fund yet. Set one up on the <Link to="/launch-fund">Launch fund</Link> page to get a suggestion here.</p>
            ) : (
              <>
                <p style={{ margin: '0 0 12px' }}>
                  Suggested: {pl.set_aside_percent}% of net profit = <strong>{money(pl.set_aside_suggested)}</strong>
                  {pl.net_profit <= 0 && ' (no profit this month, so nothing to set aside)'}
                </p>
                <form onSubmit={saveSetAside} style={{ display: 'flex', gap: 12, alignItems: 'center', flexWrap: 'wrap' }}>
                  <label style={{ margin: 0 }}>
                    Amount actually set aside for {month} (Rs)
                    <input value={amount} onChange={(e) => setAmount(e.target.value)} />
                  </label>
                  <button type="submit">Record amount</button>
                  {setAsideMessage && <span>{setAsideMessage}</span>}
                </form>
                {setAsideError && <div className="error" style={{ marginTop: 8 }}>{setAsideError}</div>}
              </>
            )}
          </div>

          <div className="table-card">
            <table>
              <thead>
                <tr><th>Statement for {pl.month}</th><th style={{ textAlign: 'right' }}>Amount</th></tr>
              </thead>
              <tbody>
                {row(`Sales (${pl.units_sold} units in ${pl.sales_lines} lines)`, money(pl.revenue))}
                {row('Cost of goods sold', money(-pl.cost_of_goods))}
                {row(
                  `Gross profit${pl.gross_margin_percent !== null && pl.missing_cost_lines === 0 ? ` (${pl.gross_margin_percent}% margin)` : ''}`,
                  money(pl.gross_profit),
                  { strong: true }
                )}
                {categories.length === 0 && row('Expenses', money(0))}
                {categories.map(([name, total]) => row(`Expense: ${name}`, money(-total), { indent: true }))}
                {categories.length > 0 && row('Total expenses', money(-pl.expenses_total))}
                {row(isLoss ? 'Net loss' : 'Net profit', money(pl.net_profit), { strong: true })}
                {pl.launch_set && row('Set aside for launch fund', money(-recorded), { indent: true })}
                {pl.launch_set && row('Net profit after set-aside', money(pl.net_after_set_aside), { strong: true })}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
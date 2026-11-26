import { useEffect, useState } from 'react';
import api from '../api';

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

  useEffect(() => {
    setFailed(false);
    api.get('/profit-loss', { params: { month } })
      .then((res) => { setPl(res.data); setBlocked(false); })
      .catch((err) => {
        if (err.response?.status === 403) setBlocked(true);
        else setFailed(true);
      });
  }, [month]);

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

  return (
    <div>
      <div className="page-head">
        <h1>Profit and loss</h1>
        <div className="actions">
          <input type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
        </div>
      </div>

      {failed && <p style={{ color: '#b00020' }}>Could not load the figures. Please try again.</p>}

      {pl && (
        <>
          <div className="stats">
            <div className="stat"><div className="num">{money(pl.revenue)}</div><div className="label">Sales</div></div>
            <div className="stat"><div className="num">{money(pl.gross_profit)}</div><div className="label">Gross profit</div></div>
            <div className="stat"><div className="num">{money(pl.expenses_total)}</div><div className="label">Expenses</div></div>
            <div className="stat">
              <div className="num" style={{ color: isLoss ? '#b00020' : '#1b6e2d' }}>{money(pl.net_profit)}</div>
              <div className="label">{isLoss ? 'Net loss' : 'Net profit'}</div>
            </div>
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

          <div className="table-card" style={{ marginTop: 20 }}>
            <table>
              <thead>
                <tr><th>Statement for {pl.month}</th><th style={{ textAlign: 'right' }}>Amount</th></tr>
              </thead>
              <tbody>
                {row(`Sales (${pl.units_sold} units in ${pl.sales_lines} lines)`, money(pl.revenue))}
                {row('Cost of goods sold', money(-pl.cost_of_goods))}
                {row(
                  `Gross profit${pl.gross_margin_percent !== null ? ` (${pl.gross_margin_percent}% margin)` : ''}`,
                  money(pl.gross_profit),
                  { strong: true }
                )}
                {categories.length === 0 && row('Expenses', money(0))}
                {categories.map(([name, total]) => row(`Expense: ${name}`, money(-total), { indent: true }))}
                {categories.length > 0 && row('Total expenses', money(-pl.expenses_total))}
                {row(isLoss ? 'Net loss' : 'Net profit', money(pl.net_profit), { strong: true })}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
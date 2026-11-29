import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import api from '../api';
import LookbookHero from './LookbookHero';
import LogoLoader from './LogoLoader';

const money = (n) => (n < 0 ? '-Rs ' : 'Rs ') + Math.abs(Math.round(Number(n))).toLocaleString();

const describe = (m) => {
  if (m.type === 'in') return 'Stock in';
  if (m.type === 'out') return m.reason ? `Stock out: ${m.reason}` : 'Stock out';
  return 'Adjustment';
};

const reduceMotion = () =>
  typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// counts from the previous value up (or down) to the new one
function CountUp({ value, format = (x) => Math.round(x).toLocaleString(), duration = 900 }) {
  const [shown, setShown] = useState(0);
  const from = useRef(0);

  useEffect(() => {
    const target = Number(value) || 0;
    if (reduceMotion()) {
      setShown(target);
      from.current = target;
      return undefined;
    }
    const start = from.current;
    let raf;
    let t0;
    const step = (t) => {
      if (t0 === undefined) t0 = t;
      const p = Math.min((t - t0) / duration, 1);
      const eased = 1 - Math.pow(1 - p, 3);
      setShown(start + (target - start) * eased);
      if (p < 1) raf = requestAnimationFrame(step);
      else from.current = target;
    };
    raf = requestAnimationFrame(step);
    return () => cancelAnimationFrame(raf);
  }, [value, duration]);

  return <>{format(shown)}</>;
}

const container = { hidden: {}, show: { transition: { staggerChildren: 0.12 } } };
const item = {
  hidden: { opacity: 0, y: 40, scale: 0.9 },
  show: { opacity: 1, y: 0, scale: 1, transition: { type: 'spring', stiffness: 120, damping: 14 } },
};
const lift = { y: -6, scale: 1.03, transition: { duration: 0.15 } };

const tiles = { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(190px, 1fr))', gap: 16, marginBottom: 24 };
const linkTile = { textDecoration: 'none', color: 'inherit', display: 'block' };

function Pulse({ active, children }) {
  if (!active || reduceMotion()) return <>{children}</>;
  return (
    <motion.span
      style={{ display: 'inline-block' }}
      animate={{ scale: [1, 1.12, 1] }}
      transition={{ duration: 1.6, repeat: Infinity, repeatDelay: 1.4 }}
    >
      {children}
    </motion.span>
  );
}

export default function Dashboard() {
  const [data, setData] = useState(null);
  const [failed, setFailed] = useState(false);

  const load = () => {
    api.get('/dashboard')
      .then((res) => { setData(res.data); setFailed(false); })
      .catch(() => setFailed(true));
  };

  // load when the page opens, and again whenever the person comes back to this tab
  useEffect(() => {
    load();
    window.addEventListener('focus', load);
    return () => window.removeEventListener('focus', load);
  }, []);

  if (failed) return <p style={{ color: '#b00020' }}>Could not load the dashboard. Please try again.</p>;
  if (!data) return <LogoLoader label="Loading dashboard" />;

  const { stock, low_stock: lowStock, recent_movements: recent, finance } = data;

  return (
    <div>
      <div className="page-head">
        <h1>Dashboard</h1>
        <div className="actions">
          <Link to="/scan"><button type="button" className="secondary">Scan sale</button></Link>
          <Link to="/products/new"><button type="button">+ Add product</button></Link>
        </div>
      </div>

      <LookbookHero units={stock.units_in_stock} needRestock={stock.low_stock_count + stock.out_of_stock_count} />

      <motion.div style={tiles} variants={container} initial="hidden" animate="show">
        <motion.div className="stat" variants={item} whileHover={lift}>
          <div className="stat-value"><CountUp value={stock.products} /></div>
          <div className="stat-label">Products</div>
        </motion.div>
        <motion.div className="stat" variants={item} whileHover={lift}>
          <div className="stat-value"><CountUp value={stock.units_in_stock} /></div>
          <div className="stat-label">Units in stock</div>
        </motion.div>
        <motion.div className="stat" variants={item} whileHover={lift}>
          <div className="stat-value"><CountUp value={stock.stock_value} format={money} /></div>
          <div className="stat-label">Stock value (selling price)</div>
        </motion.div>
        <motion.div variants={item} whileHover={lift}>
          <Link to="/products?stock=low" className="stat" style={linkTile} title="Show the low-stock list">
            <div className="stat-value" style={{ color: stock.low_stock_count > 0 ? '#b26a00' : undefined }}>
              <Pulse active={stock.low_stock_count > 0}><CountUp value={stock.low_stock_count} /></Pulse>
            </div>
            <div className="stat-label">Low stock &rarr;</div>
          </Link>
        </motion.div>
        <motion.div variants={item} whileHover={lift}>
          <Link to="/products?stock=out" className="stat" style={linkTile} title="Show the out-of-stock list">
            <div className="stat-value" style={{ color: stock.out_of_stock_count > 0 ? '#b00020' : undefined }}>
              <Pulse active={stock.out_of_stock_count > 0}><CountUp value={stock.out_of_stock_count} /></Pulse>
            </div>
            <div className="stat-label">Out of stock &rarr;</div>
          </Link>
        </motion.div>
      </motion.div>

      {finance && (
        <>
          <h3 style={{ margin: '24px 0 12px', textAlign: 'center', letterSpacing: '0.2em', fontSize: 13, fontWeight: 500 }}>
            &bull; THIS MONTH ({finance.month}) &bull;
          </h3>
          <motion.div style={tiles} variants={container} initial="hidden" animate="show">
            <motion.div className="stat" variants={item} whileHover={lift}>
              <div className="stat-value"><CountUp value={finance.sales} format={money} /></div>
              <div className="stat-label">Sales</div>
            </motion.div>
            <motion.div className="stat" variants={item} whileHover={lift}>
              <div className="stat-value"><CountUp value={finance.expenses} format={money} /></div>
              <div className="stat-label">Expenses</div>
            </motion.div>
            <motion.div className="stat" variants={item} whileHover={lift}>
              <div className="stat-value" style={{ color: finance.net_profit < 0 ? '#b00020' : '#1b6e2d' }}>
                <CountUp value={finance.net_profit} format={money} />
              </div>
              <div className="stat-label">{finance.net_profit < 0 ? 'Net loss' : 'Net profit'}</div>
            </motion.div>
          </motion.div>

          <motion.div
            className="table-card"
            style={{ padding: 20, margin: '0 0 24px' }}
            initial={{ opacity: 0, y: 18 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.45, delay: 0.3 }}
          >
            {finance.launch ? (
              <>
                <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 8 }}>
                  <strong>Launch fund: {finance.launch.name}</strong>
                  <span>{money(finance.launch.saved_total)} of {money(finance.launch.target_amount)} ({finance.launch.progress_percent}%)</span>
                </div>
                <div style={{ background: '#e5e5e0', height: 14, borderRadius: 7, overflow: 'hidden' }}>
                  <motion.div
                    style={{ height: '100%', background: '#111' }}
                    initial={{ width: 0 }}
                    animate={{ width: `${finance.launch.progress_percent}%` }}
                    transition={{ duration: 1.1, ease: 'easeOut', delay: 0.5 }}
                  />
                </div>
              </>
            ) : (
              <p>No launch fund yet. Set one up on the <Link to="/launch-fund">Launch fund</Link> page.</p>
            )}
          </motion.div>
        </>
      )}

      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(340px, 1fr))', gap: 24, alignItems: 'start' }}>
        <motion.div
          className="table-card"
          initial={{ opacity: 0, y: 18 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.45, delay: 0.35 }}
        >
          <h3 style={{ margin: '0 0 8px' }}>Needs restocking</h3>
          <table>
            <thead>
              <tr><th>SKU</th><th>Name</th><th>Qty</th></tr>
            </thead>
            <tbody>
              {lowStock.length === 0 && <tr><td colSpan="3">Nothing is low or out of stock.</td></tr>}
              {lowStock.map((p, i) => (
                <motion.tr
                  key={p.id}
                  initial={{ opacity: 0, x: -12 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ duration: 0.3, delay: 0.5 + i * 0.05 }}
                >
                  <td>{p.sku}</td>
                  <td>{p.name}</td>
                  <td>{p.quantity}</td>
                </motion.tr>
              ))}
            </tbody>
          </table>
        </motion.div>

        <motion.div
          className="table-card"
          initial={{ opacity: 0, y: 18 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.45, delay: 0.45 }}
        >
          <h3 style={{ margin: '0 0 8px' }}>Latest stock movements</h3>
          <table>
            <thead>
              <tr><th>When</th><th>SKU</th><th>What</th><th>Qty</th></tr>
            </thead>
            <tbody>
              {recent.length === 0 && <tr><td colSpan="4">No stock movements yet.</td></tr>}
              {recent.map((m, i) => (
                <motion.tr
                  key={m.id}
                  initial={{ opacity: 0, x: -12 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ duration: 0.3, delay: 0.6 + i * 0.05 }}
                >
                  <td>{new Date(m.occurred_at).toLocaleString()}</td>
                  <td>{m.product?.sku}</td>
                  <td>{describe(m)}</td>
                  <td>{m.quantity}</td>
                </motion.tr>
              ))}
            </tbody>
          </table>
        </motion.div>
      </div>
    </div>
  );
}
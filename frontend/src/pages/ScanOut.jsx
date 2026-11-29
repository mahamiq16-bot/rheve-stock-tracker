import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

const REASONS = ['Sale', 'Damaged', 'Return to supplier', 'Other']

// Rheve's printed labels hold a short code in the barcode: the SKU without "RHV", dashes or
// slashes, followed by a 4-digit unit number. RHV-WP-01-BLK-26 unit 0001 scans as WP01BLK260001.
const compact = (s) => (s || '').toUpperCase().replace(/[^A-Z0-9]/g, '').replace(/^RHV/, '')

// Finds the product for a scanned or typed code: exact SKU first, then the label's short code.
const findByCode = (list, raw) => {
  const exact = list.find((p) => (p.sku || '').toUpperCase() === raw)
  if (exact) return { product: exact }

  const c = compact(raw)
  if (!c) return {}
  const keys = [c]
  if (c.length > 4 && /\d{4}$/.test(c)) keys.push(c.slice(0, -4)) // drop the unit number

  for (const key of keys) {
    const hits = list.filter((p) => compact(p.sku) === key)
    if (hits.length === 1) return { product: hits[0] }
    if (hits.length > 1) return { ambiguous: true }
  }
  return {}
}

export default function ScanOut() {
  const [products, setProducts] = useState([])
  const [code, setCode] = useState('')
  const [rows, setRows] = useState([]) // [{ product, quantity, price }]
  const [reason, setReason] = useState('Sale')
  const [result, setResult] = useState(null) // { ok, text }
  const [rowErrors, setRowErrors] = useState({}) // { rowIndex: { quantity, sale_price } }
  const [busy, setBusy] = useState(false)
  const inputRef = useRef(null)
  const navigate = useNavigate()

  const isSale = reason === 'Sale'

  useEffect(() => {
    api.get('/products')
      .then((res) => setProducts(res.data))
      .catch(() => navigate('/login'))
  }, [navigate])

  useEffect(() => { inputRef.current?.focus() }, [busy])

  const q = code.trim().toLowerCase()
  const suggestions = q.length >= 2
    ? products
        .filter((p) =>
          (p.sku || '').toLowerCase().includes(q) || (p.name || '').toLowerCase().includes(q))
        .slice(0, 8)
    : []

  const addProduct = (product) => {
    setResult(null)
    setRowErrors({})
    setRows((list) => {
      const i = list.findIndex((r) => r.product.id === product.id)
      if (i === -1) return [...list, { product, quantity: 1, price: product.unit_price ?? '' }]
      return list.map((r, n) => (n === i ? { ...r, quantity: Number(r.quantity || 0) + 1 } : r))
    })
  }

  const scan = (e) => {
    e.preventDefault()
    const sku = code.trim().toUpperCase()
    if (!sku) return

    const found = findByCode(products, sku)
    let product = found.product
    if (!product && !found.ambiguous && suggestions.length === 1) product = suggestions[0]

    setCode('')
    if (found.ambiguous) {
      setResult({ ok: false, text: `More than one product matches ${sku}. Type the full SKU instead.` })
      return
    }
    if (!product) {
      setResult({ ok: false, text: `No product with this SKU (${sku}).` })
      return
    }
    addProduct(product)
  }

  const setField = (index, field, value) => {
    setRowErrors({})
    setRows((list) => list.map((r, n) => (n === index ? { ...r, [field]: value } : r)))
  }

  const removeRow = (index) => {
    setRowErrors({})
    setRows((list) => list.filter((_, n) => n !== index))
  }

  const confirm = async () => {
    setResult(null)
    setRowErrors({})

    const bad = {}
    rows.forEach((r, n) => {
      const qty = Number(r.quantity)
      if (!Number.isInteger(qty) || qty < 1) {
        bad[n] = { ...bad[n], quantity: 'Quantity must be at least 1' }
      }
      if (isSale) {
        const price = Number(r.price)
        if (r.price === '' || r.price === null) bad[n] = { ...bad[n], sale_price: 'Enter the sale price.' }
        else if (Number.isNaN(price)) bad[n] = { ...bad[n], sale_price: 'Sale price must be a number.' }
        else if (price < 0) bad[n] = { ...bad[n], sale_price: 'Sale price cannot be negative.' }
      }
    })
    if (Object.keys(bad).length) {
      setRowErrors(bad)
      return
    }

    setBusy(true)
    try {
      const res = await api.post('/stock-out/batch', {
        reason,
        items: rows.map((r) => ({
          product_id: r.product.id,
          quantity: Number(r.quantity),
          ...(isSale ? { sale_price: Number(r.price) } : {}),
        })),
      })
      const updated = res.data.products
      setProducts((list) => list.map((p) => updated.find((u) => u.id === p.id) || p))
      setResult({ ok: true, text: `${res.data.message} Reason: ${reason}.` })
      setRows([])
    } catch (err) {
      if (err.response?.status === 401) return navigate('/login')
      const errors = err.response?.data?.errors
      if (err.response?.status === 422 && errors) {
        const perRow = {}
        let general = ''
        Object.entries(errors).forEach(([key, msgs]) => {
          const m = key.match(/^items\.(\d+)\.(\w+)$/)
          if (m) {
            const n = Number(m[1])
            perRow[n] = { ...perRow[n], [m[2]]: msgs[0] }
          } else general = general || msgs[0]
        })
        setRowErrors(perRow)
        setResult({
          ok: false,
          text: Object.keys(perRow).length
            ? 'Nothing was saved. Fix the rows marked below.'
            : general || 'Nothing was saved.',
        })
      } else {
        setResult({ ok: false, text: 'Something went wrong. Nothing was saved.' })
      }
    } finally {
      setBusy(false)
    }
  }

  const totalUnits = rows.reduce((sum, r) => sum + (Number(r.quantity) || 0), 0)
  const totalValue = rows.reduce(
    (sum, r) => sum + (Number(r.quantity) || 0) * (Number(r.price) || 0), 0)

  return (
    <div className="card wide">
      <img src="/rheve-logo.png" alt="Rheve" className="logo logo-center" />
      <h1>Scan out</h1>
      <p className="hint">
        Scan a product code, or type part of the SKU or name and pick from the list. Scanning the same
        product again adds 1. Nothing is saved until you press Confirm.
      </p>

      {result && (
        <div className={result.ok ? 'banner' : 'error-banner'} style={{ marginBottom: 16 }}>
          {result.text}
        </div>
      )}

      <form onSubmit={scan} noValidate>
        <label>
          SKU
          <input
            ref={inputRef}
            value={code}
            onChange={(e) => setCode(e.target.value)}
            placeholder="RHV-WK-01-BLK-S"
            autoFocus
            autoComplete="off"
            disabled={busy}
          />
        </label>

        {suggestions.length > 0 && (
          <ul style={{ listStyle: 'none', margin: '0 0 16px', padding: 0, border: '1px solid #ddd', background: '#fff' }}>
            {suggestions.map((p) => (
              <li key={p.id}>
                <button
                  type="button"
                  onClick={() => { addProduct(p); setCode('') }}
                  style={{
                    display: 'flex', justifyContent: 'space-between', width: '100%',
                    background: 'transparent', color: '#111', textAlign: 'left',
                    padding: '8px 12px', border: 'none', borderBottom: '1px solid #eee',
                    cursor: 'pointer', fontWeight: 'normal', letterSpacing: 'normal', textTransform: 'none',
                  }}
                >
                  <span>{p.sku} &middot; {p.name}</span>
                  <span>{p.quantity} in stock</span>
                </button>
              </li>
            ))}
          </ul>
        )}

        <button type="submit" disabled={busy}>Add to list</button>
      </form>

      <h1 style={{ marginTop: 32 }}>Scan list</h1>
      {rows.length === 0 && <p>Nothing scanned yet.</p>}

      {rows.length > 0 && (
        <>
          <label style={{ marginBottom: 16 }}>
            Reason
            <select value={reason} onChange={(e) => { setReason(e.target.value); setRowErrors({}) }} disabled={busy}>
              {REASONS.map((x) => <option key={x} value={x}>{x}</option>)}
            </select>
          </label>

          <table>
            <thead>
              <tr>
                <th>SKU</th><th>Name</th><th>Colour</th><th>Size</th>
                <th>In stock</th><th>Quantity</th>
                {isSale && <th>Sale price (Rs)</th>}
                <th></th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r, i) => (
                <tr key={r.product.id}>
                  <td>{r.product.sku}</td>
                  <td>{r.product.name}</td>
                  <td>{r.product.colour || '-'}</td>
                  <td>{r.product.size || '-'}</td>
                  <td>{r.product.quantity}</td>
                  <td>
                    <input
                      type="number"
                      min="1"
                      value={r.quantity}
                      onChange={(e) => setField(i, 'quantity', e.target.value)}
                      style={{ width: 80 }}
                      disabled={busy}
                    />
                    {rowErrors[i]?.quantity && <span className="error">{rowErrors[i].quantity}</span>}
                  </td>
                  {isSale && (
                    <td>
                      <input
                        type="number"
                        min="0"
                        value={r.price}
                        onChange={(e) => setField(i, 'price', e.target.value)}
                        style={{ width: 110 }}
                        disabled={busy}
                      />
                      {rowErrors[i]?.sale_price && <span className="error">{rowErrors[i].sale_price}</span>}
                    </td>
                  )}
                  <td>
                    <button type="button" onClick={() => removeRow(i)} disabled={busy}>Remove</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>

          {isSale && <p><strong>Sale total: Rs {totalValue.toLocaleString()}</strong></p>}

          <p>
            <button type="button" onClick={confirm} disabled={busy}>
              Confirm: take out {totalUnits} item(s)
            </button>{' '}
            <button type="button" onClick={() => { setRows([]); setRowErrors({}); setResult(null) }} disabled={busy}>
              Clear list
            </button>
          </p>
        </>
      )}

      <p><Link to="/products">Back to product list</Link></p>
    </div>
  )
}
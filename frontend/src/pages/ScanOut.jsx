import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

export default function ScanOut() {
  const [products, setProducts] = useState([])
  const [code, setCode] = useState('')
  const [result, setResult] = useState(null) // { ok: boolean, text: string }
  const [log, setLog] = useState([])
  const [busy, setBusy] = useState(false)
  const inputRef = useRef(null)
  const navigate = useNavigate()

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

  const pickSuggestion = (p) => {
    setCode(p.sku)
    inputRef.current?.focus()
  }

  const scan = async (e) => {
    e.preventDefault()
    const sku = code.trim().toUpperCase()
    if (!sku) return

    let product = products.find((p) => (p.sku || '').toUpperCase() === sku)
    if (!product && suggestions.length === 1) {
      product = suggestions[0]
    }

    setCode('')
    if (!product) {
      setResult({ ok: false, text: `No product with SKU ${sku}.` })
      return
    }

    setBusy(true)
    try {
      const res = await api.post(`/products/${product.id}/stock-out`, {
        quantity: 1,
        reason: 'Sold (scan)',
      })
      const updated = res.data.product
      setProducts((list) => list.map((p) => (p.id === updated.id ? updated : p)))
      setResult({ ok: true, text: `${product.sku} ${product.name}: 1 out, ${updated.quantity} left.` })
      setLog((l) => [{ sku: product.sku, name: product.name, left: updated.quantity, at: new Date() }, ...l])
    } catch (err) {
      if (err.response?.status === 401) return navigate('/login')
      const msg = err.response?.data?.errors?.quantity?.[0]
      setResult({
        ok: false,
        text: msg ? `${product.sku}: ${msg}.` : 'Something went wrong. Try again.',
      })
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="card wide">
      <img src="/rheve-logo.png" alt="Rheve" className="logo logo-center" />
      <h1>Scan sale</h1>
      <p className="hint">
        Scan a product code, or type part of the SKU or name and pick from the list. Each scan takes 1 unit out of stock.
      </p>

      {result && (
        <div className={result.ok ? 'banner' : 'error-banner'}>{result.text}</div>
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
                  onClick={() => pickSuggestion(p)}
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

        <button type="submit" disabled={busy}>Take out 1</button>
      </form>

      {log.length > 0 && (
        <>
          <h1 style={{ marginTop: 32 }}>This session</h1>
          <table>
            <thead>
              <tr><th>Time</th><th>SKU</th><th>Name</th><th>Left</th></tr>
            </thead>
            <tbody>
              {log.map((r, i) => (
                <tr key={i}>
                  <td>{r.at.toLocaleTimeString()}</td>
                  <td>{r.sku}</td>
                  <td>{r.name}</td>
                  <td>{r.left}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </>
      )}

      <p><Link to="/products">Back to product list</Link></p>
    </div>
  )
}
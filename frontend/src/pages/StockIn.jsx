import { useCallback, useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import api from '../api'

const today = () => new Date().toLocaleDateString('en-CA')

export default function StockIn() {
  const { id } = useParams()
  const navigate = useNavigate()
  const [product, setProduct] = useState(null)
  const [movements, setMovements] = useState([])
  const [form, setForm] = useState({ quantity: '', occurred_at: today(), reason: '', note: '' })
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')

  const load = useCallback(() => {
    return Promise.all([api.get(`/products/${id}`), api.get(`/products/${id}/movements`)])
      .then(([p, m]) => {
        setProduct(p.data)
        setMovements(m.data)
      })
      .catch(() => navigate('/products'))
  }, [id, navigate])

  useEffect(() => { load() }, [load])

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setErrors({})
    setMessage('')
    const body = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''))
    if (body.occurred_at) {
      body.occurred_at = body.occurred_at === today()
        ? new Date().toISOString()
        : new Date(`${body.occurred_at}T12:00:00`).toISOString()
    }
    try {
      const res = await api.post(`/products/${id}/stock-in`, body)
      setMessage(`Stock in recorded. ${res.data.product.quantity} now in stock.`)
      setForm({ quantity: '', occurred_at: today(), reason: '', note: '' })
      load()
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data.errors)
      else if (err.response?.status === 401) navigate('/login')
      else setMessage('Something went wrong. Try again.')
    }
  }

  if (!product) return <div className="card"><p>Loading...</p></div>

  return (
    <div className="card wide">
      <img src="/rheve-logo.png" alt="Rheve" className="logo logo-center" />
      <h1>Stock in</h1>
      <p><strong>{product.sku}</strong> {product.name}</p>
      <p>In stock now: <strong>{product.quantity}</strong></p>

      {message && <div className="banner">{message}</div>}

      <form onSubmit={submit} noValidate>
        <label>
          Quantity to add
          <input name="quantity" type="number" value={form.quantity} onChange={change} />
          {errors.quantity && <span className="error">{errors.quantity[0]}</span>}
        </label>
        <label>
          Date received
          <input name="occurred_at" type="date" value={form.occurred_at} onChange={change} />
          {errors.occurred_at && <span className="error">{errors.occurred_at[0]}</span>}
        </label>
        <label>
          Reason (e.g. Delivery, Return)
          <input name="reason" value={form.reason} onChange={change} />
          {errors.reason && <span className="error">{errors.reason[0]}</span>}
        </label>
        <label>
          Note
          <input name="note" value={form.note} onChange={change} />
          {errors.note && <span className="error">{errors.note[0]}</span>}
        </label>
        <button type="submit">Record stock in</button>
      </form>

      <h1 style={{ marginTop: 32 }}>Movement history</h1>
      {movements.length === 0 && <p>No movements yet.</p>}
      {movements.length > 0 && (
        <table>
          <thead>
            <tr><th>Date</th><th>Type</th><th>Qty</th><th>By</th><th>Reason</th><th>Note</th></tr>
          </thead>
          <tbody>
            {movements.map((m) => (
              <tr key={m.id}>
                <td>{new Date(m.occurred_at).toLocaleString()}</td>
                <td>{m.type}</td>
                <td>{m.quantity}</td>
                <td>{m.user?.name}</td>
                <td>{m.reason || '-'}</td>
                <td>{m.note || '-'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}

      <p><Link to={`/products/${id}/stock-out`}>Stock out instead</Link></p>
      <p><Link to="/products">Back to product list</Link></p>
    </div>
  )
}
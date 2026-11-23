import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import api from '../api'

const empty = {
  sku: '', name: '', category_id: '', size: '', colour: '',
  unit_price: '', cost_price: '', quantity: '', reorder_level: '',
}

export default function AddProduct() {
  const { id } = useParams()
  const editing = Boolean(id)
  const [form, setForm] = useState(empty)
  const [categories, setCategories] = useState([])
  const [isAdmin, setIsAdmin] = useState(false)
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [confirming, setConfirming] = useState(false)
  const navigate = useNavigate()

  useEffect(() => {
    const calls = [api.get('/categories'), api.get('/user')]
    if (editing) calls.push(api.get(`/products/${id}`))
    Promise.all(calls)
      .then(([cats, user, product]) => {
        setCategories(cats.data)
        setIsAdmin(user.data.role === 'admin')
        if (product) {
          const p = product.data
          setForm({
            sku: p.sku ?? '',
            name: p.name ?? '',
            category_id: p.category_id ?? '',
            size: p.size ?? '',
            colour: p.colour ?? '',
            unit_price: p.unit_price ?? '',
            cost_price: p.cost_price ?? '',
            quantity: p.quantity ?? '',
            reorder_level: p.reorder_level ?? '',
          })
        }
      })
      .catch(() => navigate('/products'))
  }, [id, editing, navigate])

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setErrors({})
    setMessage('')
    try {
      if (editing) {
        const body = { ...form }
        delete body.quantity
        if (body.reorder_level === '') delete body.reorder_level
        if (!isAdmin) delete body.cost_price
        await api.put(`/products/${id}`, body)
        setMessage('Changes saved.')
        window.scrollTo({ top: 0, behavior: 'smooth' })
      } else {
        const body = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''))
        if (!isAdmin) delete body.cost_price
        await api.post('/products', body)
        setMessage('Product added.')
        setForm(empty)
      }
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data.errors)
      else if (err.response?.status === 401) navigate('/login')
      else setMessage('Something went wrong. Try again.')
    }
  }

  const remove = async () => {
    try {
      await api.delete(`/products/${id}`)
      navigate('/products')
    } catch (err) {
      if (err.response?.status === 401) navigate('/login')
      else {
        setConfirming(false)
        setMessage('Could not delete. Try again.')
      }
    }
  }

  const field = (name, label, type = 'text') => (
    <label>
      {label}
      <input name={name} type={type} value={form[name]} onChange={change} />
      {errors[name] && <span className="error">{errors[name][0]}</span>}
    </label>
  )

  return (
    <div className="card">
      <img src="/rheve-logo.png" alt="Rheve" className="logo logo-center" />
      <h1>{editing ? 'Edit product' : 'Add product'}</h1>
      {!editing && <p className="hint">Adding many products? <Link to="/products/import">Import a CSV file</Link></p>}
      {message && <div className="banner">{message}</div>}
      <form onSubmit={submit} noValidate>
        {field('sku', 'SKU (e.g. RHV-WK-01-BLK-S)')}
        {field('name', 'Product name')}
        <label>
          Category
          <select name="category_id" value={form.category_id} onChange={change}>
            <option value="">Choose a category</option>
            {categories.map((c) => (
              <option key={c.id} value={c.id}>{c.name}</option>
            ))}
          </select>
          {errors.category_id && <span className="error">{errors.category_id[0]}</span>}
        </label>
        {field('size', 'Size')}
        {field('colour', 'Colour')}
        {field('unit_price', 'Selling price (Rs)', 'number')}
        {isAdmin && field('cost_price', 'Cost price (Rs) - admin only', 'number')}
        {editing
          ? (
            <label>
              Quantity in stock
              <input value={form.quantity} disabled />
              <span className="hint">Change stock with stock in / stock out, not here.</span>
            </label>
          )
          : field('quantity', 'Opening quantity', 'number')}
        {field('reorder_level', 'Reorder level', 'number')}
        <button type="submit">{editing ? 'Save changes' : 'Save product'}</button>
      </form>
      {editing && !confirming && (
        <p>
          <button type="button" className="danger" onClick={() => setConfirming(true)}>
            Delete product
          </button>
        </p>
      )}
      {editing && confirming && (
        <div className="banner">
          <p>Delete <strong>{form.sku}</strong>? This cannot be undone.</p>
          <button type="button" className="danger" onClick={remove}>Yes, delete</button>{' '}
          <button type="button" onClick={() => setConfirming(false)}>Cancel</button>
        </div>
      )}
      <p><Link to="/products">Back to product list</Link></p>
    </div>
  )
}
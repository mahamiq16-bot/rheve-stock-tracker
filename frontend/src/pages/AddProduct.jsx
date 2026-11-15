import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

const empty = { sku: '', name: '', size: '', colour: '', unit_price: '', quantity: '', reorder_level: '' }

export default function AddProduct() {
  const [form, setForm] = useState(empty)
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const navigate = useNavigate()

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setErrors({})
    setMessage('')
    const body = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''))
    try {
      await api.post('/products', body)
      setMessage('Product added.')
      setForm(empty)
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data.errors)
      else if (err.response?.status === 401) navigate('/login')
      else setMessage('Something went wrong. Try again.')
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
      <h1>Add product</h1>
      {message && <div className="banner">{message}</div>}
      <form onSubmit={submit} noValidate>
        {field('sku', 'SKU')}
        {field('name', 'Product name')}
        {field('size', 'Size')}
        {field('colour', 'Colour')}
        {field('unit_price', 'Unit price (Rs)', 'number')}
        {field('quantity', 'Opening quantity', 'number')}
        {field('reorder_level', 'Reorder level', 'number')}
        <button type="submit">Save product</button>
      </form>
      <p><Link to="/products">Back to product list</Link></p>
    </div>
  )
}
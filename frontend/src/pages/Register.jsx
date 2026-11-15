import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

export default function Register() {
  const [form, setForm] = useState({ name: '', email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const navigate = useNavigate()

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setErrors({})
    setMessage('')
    try {
      const res = await api.post('/register', form)
      localStorage.setItem('token', res.data.token)
      navigate('/products')
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data.errors)
      else setMessage('Something went wrong. Try again.')
    }
  }

  return (
    <div className="card">
      <img src="/rheve-logo.png" alt="Rheve" className="logo logo-center" />
      <h1>Create account</h1>
      {message && <div className="banner error-banner">{message}</div>}
      <form onSubmit={submit} noValidate>
        <label>
          Name
          <input name="name" value={form.name} onChange={change} />
          {errors.name && <span className="error">{errors.name[0]}</span>}
        </label>
        <label>
          Email
          <input name="email" type="email" value={form.email} onChange={change} />
          {errors.email && <span className="error">{errors.email[0]}</span>}
        </label>
        <label>
          Password
          <input name="password" type="password" value={form.password} onChange={change} />
          {errors.password && <span className="error">{errors.password[0]}</span>}
        </label>
        <button type="submit">Register</button>
      </form>
      <p>Already registered? <Link to="/login">Sign in</Link></p>
    </div>
  )
}
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

export default function Login() {
  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const navigate = useNavigate()

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setErrors({})
    setMessage('')
    try {
      const res = await api.post('/login', form)
      localStorage.setItem('token', res.data.token)
            navigate('/dashboard')
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data.errors)
      else if (err.response?.status === 401) setMessage(err.response.data.message)
      else setMessage('Something went wrong. Try again.')
    }
  }

  return (
    <div className="card">
      <img src="/rheve-logo.png" alt="Rheve" className="logo logo-center" />
      <h1>Sign in</h1>
      {message && <div className="banner error-banner">{message}</div>}
      <form onSubmit={submit} noValidate>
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
        <button type="submit">Sign in</button>
      </form>
      <p>No account? <Link to="/register">Register</Link></p>
    </div>
  )
}
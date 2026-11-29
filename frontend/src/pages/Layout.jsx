import { useEffect, useState } from 'react'
import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import api from '../api'

const links = [
  { to: '/dashboard', label: 'Dashboard' },
  { to: '/products', label: 'Products', end: true },
  { to: '/products/new', label: 'Add product' },
  { to: '/products/import', label: 'Import CSV' },
  { to: '/scan', label: 'Scan sale' },
]

const adminLinks = [
  { to: '/expenses', label: 'Expenses' },
  { to: '/profit-loss', label: 'Profit & loss' },
  { to: '/launch-fund', label: 'Launch fund' },
]

export default function Layout() {
  const [user, setUser] = useState(null)
  const navigate = useNavigate()

  useEffect(() => {
    api.get('/user')
      .then((res) => setUser(res.data))
      .catch(() => {
        localStorage.removeItem('token')
        navigate('/login')
      })
  }, [navigate])

  const signOut = async () => {
    try {
      await api.post('/logout')
    } finally {
      localStorage.removeItem('token')
      navigate('/login')
    }
  }

  const linkClass = ({ isActive }) => `nav-link${isActive ? ' active' : ''}`

  return (
    <div className="app">
      <aside className="sidebar">
        <img src="/rheve-logo.png" alt="Rheve" className="logo" />
        <div className="nav-label">Stock</div>
        <nav>
          {links.map((l) => (
            <NavLink key={l.to} to={l.to} end={l.end} className={linkClass}>
              {l.label}
            </NavLink>
          ))}
          {user?.role === 'admin' &&
            adminLinks.map((l) => (
              <NavLink key={l.to} to={l.to} className={linkClass}>
                {l.label}
              </NavLink>
            ))}
        </nav>
      </aside>

      <div className="app-body">
        <header className="app-topbar">
          {user && (
            <>
              <span>Signed in as <strong>{user.name}</strong></span>
              <span className="role-pill">{user.role === 'admin' ? 'Admin' : 'Staff'}</span>
            </>
          )}
          <button type="button" onClick={signOut}>Sign out</button>
        </header>

        <main className="app-main">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
import { useEffect, useState } from 'react'
import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import api from '../api'

const links = [
  { to: '/products', label: 'Products', end: true },
  { to: '/products/new', label: 'Add product' },
  { to: '/products/import', label: 'Import CSV' },
  { to: '/scan', label: 'Scan sale' },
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

  return (
    <div className="app">
      <aside className="sidebar">
        <img src="/rheve-logo.png" alt="Rheve" className="logo" />
        <div className="nav-label">Stock</div>
        <nav>
          {links.map((l) => (
            <NavLink
              key={l.to}
              to={l.to}
              end={l.end}
              className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
            >
              {l.label}
            </NavLink>
          ))}
          {user?.role === 'admin' && (
            <NavLink
              to="/expenses"
              className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
            >
              Expenses
            </NavLink>
          )}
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
import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

export default function Products() {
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
    <>
      <div className="topbar">
        <strong>Rheve Stock Tracker</strong>
        <span>
          {user && <>Signed in as {user.name} </>}
          <button onClick={signOut}>Sign out</button>
        </span>
      </div>

      <div className="card">
        <h1>Product list</h1>
        <p><Link to="/products/new">+ Add product</Link></p>
        <p>Products will appear here once the product list story is built.</p>
      </div>
    </>
  )
}
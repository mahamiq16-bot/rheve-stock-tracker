import StockBadge from '../StockBadge'
import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

export default function Products() {
  const [user, setUser] = useState(null)
  const [products, setProducts] = useState([])
  const [loading, setLoading] = useState(true)
  const navigate = useNavigate()

  useEffect(() => {
    Promise.all([api.get('/user'), api.get('/products')])
      .then(([u, p]) => {
        setUser(u.data)
        setProducts(p.data)
      })
      .catch(() => {
        localStorage.removeItem('token')
        navigate('/login')
      })
      .finally(() => setLoading(false))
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
        <img src="/rheve-logo.png" alt="Rheve" className="logo" />
        <span>
          {user && <>Signed in as {user.name}</>}
          <button onClick={signOut}>Sign out</button>
        </span>
      </div>

      <div className="card wide">
        <h1>Product list</h1>

        {loading && <p>Loading...</p>}

        {!loading && products.length === 0 && (
          <>
            <p>No products yet</p>
            <p><Link to="/products/new"><button type="button">Add product</button></Link></p>
          </>
        )}

        {products.length > 0 && (
          <>
            <p><Link to="/products/new">+ Add product</Link></p>
            <table>
              <thead>
                <tr>
                  <th>SKU</th>
                  <th>Name</th>
                  <th>Category</th>
                  <th>Quantity</th>
                  <th>Reorder level</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                {products.map((p) => (
                  <tr key={p.id}>
                    <td>{p.sku}</td>
                    <td>{p.name}</td>
                    <td>{p.category?.name || '-'}</td>
                    <td>{p.quantity}<StockBadge product={p} /></td>
                    <td>{p.reorder_level}</td>
                    <td>
                      <Link to={`/products/${p.id}/edit`}>Edit</Link>{' · '}
                      <Link to={`/products/${p.id}/stock-out`}>Stock out</Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </>
        )}
      </div>
    </>
  )
}
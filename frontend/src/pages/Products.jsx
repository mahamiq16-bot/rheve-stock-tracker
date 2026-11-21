import StockBadge from '../StockBadge'
import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

export default function Products() {
  const [user, setUser] = useState(null)
  const [products, setProducts] = useState([])
  const [loading, setLoading] = useState(true)
  const [query, setQuery] = useState('')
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

  const q = query.trim().toLowerCase()
  const visible = q === ''
    ? products
    : products.filter((p) =>
        (p.name || '').toLowerCase().includes(q) || (p.sku || '').toLowerCase().includes(q))

  const addButtons = (
    <p>
      <Link to="/products/new"><button type="button">+ Add one product</button></Link>{' '}
      <Link to="/products/import"><button type="button">Import from CSV</button></Link>{' '}
      <Link to="/scan"><button type="button">Scan sale</button></Link>
    </p>
  )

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
            {addButtons}
          </>
        )}

        {products.length > 0 && (
          <>
            {addButtons}

            <input
              className="search"
              type="search"
              placeholder="Search by name or SKU"
              aria-label="Search products by name or SKU"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
            />

            {visible.length === 0 && <p>No products match</p>}

            {visible.length > 0 && (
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
                  {visible.map((p) => (
                    <tr key={p.id}>
                      <td>{p.sku}</td>
                      <td>{p.name}</td>
                      <td>{p.category?.name || '-'}</td>
                      <td>{p.quantity}<StockBadge product={p} /></td>
                      <td>{p.reorder_level}</td>
                      <td>
                        <Link to={`/products/${p.id}/edit`}>Edit</Link>{' \u00b7 '}
                        <Link to={`/products/${p.id}/stock-in`}>Stock in</Link>{' \u00b7 '}
                        <Link to={`/products/${p.id}/stock-out`}>Stock out</Link>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </>
        )}
      </div>
    </>
  )
}
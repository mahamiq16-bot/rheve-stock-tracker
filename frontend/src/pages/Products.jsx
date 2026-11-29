import { useEffect, useMemo, useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import StockBadge from '../StockBadge'
import api from '../api'
import LogoLoader from './LogoLoader'

const NONE = 'Uncategorised'

export default function Products() {
  const [products, setProducts] = useState([])
  const [loading, setLoading] = useState(true)
  const [query, setQuery] = useState('')
  const [category, setCategory] = useState('All')
  const [searchParams, setSearchParams] = useSearchParams()
  const stockFilter = searchParams.get('stock') // 'low', 'out' or nothing
  const navigate = useNavigate()

  useEffect(() => {
    api.get('/products')
      .then((res) => setProducts(res.data))
      .catch(() => {
        localStorage.removeItem('token')
        navigate('/login')
      })
      .finally(() => setLoading(false))
  }, [navigate])

  const categories = useMemo(() => {
    const counts = {}
    products.forEach((p) => {
      const name = p.category?.name || NONE
      counts[name] = (counts[name] || 0) + 1
    })
    return Object.entries(counts).sort((a, b) => a[0].localeCompare(b[0]))
  }, [products])

  const q = query.trim().toLowerCase()
  const visible = products.filter((p) => {
    const qty = Number(p.quantity)
    const reorder = Number(p.reorder_level)
    const matchesStock =
      stockFilter === 'out' ? qty <= 0
        : stockFilter === 'low' ? (qty > 0 && qty <= reorder)
          : true
    const inCategory = category === 'All' || (p.category?.name || NONE) === category
    const matches = q === ''
      || (p.name || '').toLowerCase().includes(q)
      || (p.sku || '').toLowerCase().includes(q)
    return matchesStock && inCategory && matches
  })

  const totalUnits = products.reduce((sum, p) => sum + Number(p.quantity || 0), 0)
  const needAttention = products.filter(
    (p) => Number(p.quantity) <= Number(p.reorder_level)).length

  const actions = (
    <div className="actions">
      <Link to="/products/new"><button type="button">+ Add product</button></Link>
      <Link to="/products/import"><button type="button" className="secondary">Import from CSV</button></Link>
      <Link to="/scan"><button type="button" className="secondary">Scan sale</button></Link>
    </div>
  )

  return (
    <>
      <div className="page-head">
        <h1>Product list</h1>
        {actions}
      </div>

      {loading && <LogoLoader label="Loading products" />}

      {!loading && products.length === 0 && (
        <div className="table-card"><p>No products yet</p></div>
      )}

      {products.length > 0 && (
        <>
          <div className="stats">
            <div className="stat">
              <div className="stat-value">{products.length}</div>
              <div className="stat-label">Products</div>
            </div>
            <div className="stat">
              <div className="stat-value">{totalUnits.toLocaleString()}</div>
              <div className="stat-label">Units in stock</div>
            </div>
            <div className="stat">
              <div className="stat-value">{needAttention}</div>
              <div className="stat-label">Low or out of stock</div>
            </div>
          </div>

          {stockFilter && (
            <div
              className="table-card"
              style={{ padding: 12, marginBottom: 16, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}
            >
              <span>
                Showing {stockFilter === 'out' ? 'out-of-stock' : 'low-stock'} items ({visible.length})
              </span>
              <button type="button" className="secondary" onClick={() => setSearchParams({})}>
                Show all products
              </button>
            </div>
          )}

          <div className="catalog">
            <aside className="filters">
              <div className="nav-label" style={{ margin: '0 0 8px' }}>Categories</div>
              <button
                type="button"
                className={`filter-item${category === 'All' ? ' active' : ''}`}
                onClick={() => setCategory('All')}
              >
                <span>All products</span>
                <span className="filter-count">{products.length}</span>
              </button>
              {categories.map(([name, count]) => (
                <button
                  key={name}
                  type="button"
                  className={`filter-item${category === name ? ' active' : ''}`}
                  onClick={() => setCategory(name)}
                >
                  <span>{name}</span>
                  <span className="filter-count">{count}</span>
                </button>
              ))}
            </aside>

            <section className="table-card">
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
            </section>
          </div>
        </>
      )}
    </>
  )
}
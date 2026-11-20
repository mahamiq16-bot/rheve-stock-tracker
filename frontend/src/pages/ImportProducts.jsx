import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api'

export default function ImportProducts() {
  const [file, setFile] = useState(null)
  const [preview, setPreview] = useState(null)
  const [rowErrors, setRowErrors] = useState([])
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [busy, setBusy] = useState(false)
  const navigate = useNavigate()

  const reset = () => {
    setPreview(null)
    setRowErrors([])
    setError('')
    setMessage('')
  }

  const pick = (e) => {
    setFile(e.target.files[0] || null)
    reset()
  }

  const handleError = (err) => {
    if (err.response?.status === 401) return navigate('/login')
    const data = err.response?.data
    if (err.response?.status === 422 && data) {
      if (Array.isArray(data.errors)) {
        setRowErrors(data.errors)
        setError(data.message || 'Some rows have problems.')
      } else {
        setError(data.errors?.file?.[0] || data.message || 'The file is not valid.')
      }
    } else {
      setError('Something went wrong. Try again.')
    }
  }

  const body = () => {
    const form = new FormData()
    form.append('file', file)
    return form
  }

  const check = async () => {
    reset()
    if (!file) return setError('Choose a CSV file first.')
    setBusy(true)
    try {
      const res = await api.post('/products/import/preview', body())
      setPreview(res.data)
      setRowErrors(res.data.errors || [])
    } catch (err) {
      handleError(err)
    } finally {
      setBusy(false)
    }
  }

  const doImport = async () => {
    setBusy(true)
    setError('')
    try {
      const res = await api.post('/products/import', body())
      setMessage(res.data.message)
      setPreview(null)
      setFile(null)
    } catch (err) {
      handleError(err)
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="card wide">
      <img src="/rheve-logo.png" alt="Rheve" className="logo logo-center" />
      <h1>Import products from CSV</h1>
      <p className="hint">
        Required columns: sku, name, category. Optional: colour, size, unit_price, quantity, reorder_level.
        If any row has a problem, nothing is imported.
      </p>

      {message && (
        <div className="banner">
          {message} <Link to="/products">View product list</Link>
        </div>
      )}
      {error && <div className="error-banner">{error}</div>}

      <p>
        <input type="file" accept=".csv,text/csv" onChange={pick} />{' '}
        <button type="button" onClick={check} disabled={busy || !file}>Check file</button>
      </p>

      {preview && (
        <>
          <p>
            <strong>{preview.total}</strong> rows read, <strong>{preview.valid}</strong> ready,{' '}
            <strong>{rowErrors.length}</strong> with problems.
          </p>

          {preview.sample.length > 0 && (
            <>
              <p className="hint">First {preview.sample.length} ready rows:</p>
              <table>
                <thead>
                  <tr>
                    <th>SKU</th><th>Name</th><th>Category</th><th>Colour</th>
                    <th>Size</th><th>Price</th><th>Quantity</th>
                  </tr>
                </thead>
                <tbody>
                  {preview.sample.map((r) => (
                    <tr key={r.sku}>
                      <td>{r.sku}</td>
                      <td>{r.name}</td>
                      <td>{r.category}</td>
                      <td>{r.colour || '-'}</td>
                      <td>{r.size || '-'}</td>
                      <td>{r.unit_price ?? 0}</td>
                      <td>{r.quantity ?? 0}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </>
          )}

          {preview.can_import && (
            <p>
              <button type="button" onClick={doImport} disabled={busy}>
                Import {preview.valid} products
              </button>
            </p>
          )}
        </>
      )}

      {rowErrors.length > 0 && (
        <>
          <h2>Rows to fix</h2>
          <table>
            <thead>
              <tr><th>Row</th><th>SKU</th><th>Problem</th></tr>
            </thead>
            <tbody>
              {rowErrors.map((r, i) => (
                <tr key={i}>
                  <td>{r.row}</td>
                  <td>{r.sku || '-'}</td>
                  <td>{r.message}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </>
      )}

      <p>
        <Link to="/products">Back to product list</Link>{' · '}
        <Link to="/products/new">Add a single product instead</Link>
      </p>
    </div>
  )
}
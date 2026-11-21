import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import Register from './pages/Register'
import Login from './pages/Login'
import Products from './pages/Products'
import AddProduct from './pages/AddProduct'
import StockOut from './pages/StockOut'
import StockIn from './pages/StockIn'
import ImportProducts from './pages/ImportProducts'
import ScanOut from './pages/ScanOut'

function Protected({ children }) {
  return localStorage.getItem('token') ? children : <Navigate to="/login" replace />
}

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/register" element={<Register />} />
        <Route path="/login" element={<Login />} />
        <Route path="/products" element={<Protected><Products /></Protected>} />
        <Route path="/products/new" element={<Protected><AddProduct /></Protected>} />
        <Route path="/products/:id/edit" element={<Protected><AddProduct /></Protected>} />
        <Route path="/products/:id/stock-out" element={<Protected><StockOut /></Protected>} />
        <Route path="/products/:id/stock-in" element={<Protected><StockIn /></Protected>} />
        <Route path="*" element={<Navigate to="/login" replace />} />
        <Route path="/products/import" element={<Protected><ImportProducts /></Protected>} />
        <Route path="/scan" element={<Protected><ScanOut /></Protected>} />
        
      </Routes>
    </BrowserRouter>
  )
}
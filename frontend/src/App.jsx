import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import Register from './pages/Register'
import Login from './pages/Login'
import Dashboard from './pages/Dashboard'
import Products from './pages/Products'
import AddProduct from './pages/AddProduct'
import StockOut from './pages/StockOut'
import StockIn from './pages/StockIn'
import ImportProducts from './pages/ImportProducts'
import ScanOut from './pages/ScanOut'
import Layout from './pages/Layout'
import Expenses from './pages/Expenses'
import ProfitLoss from './pages/ProfitLoss'
import LaunchFund from './pages/LaunchFund'


function Protected({ children }) {
  return localStorage.getItem('token') ? children : <Navigate to="/login" replace />
}

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/register" element={<Register />} />
        <Route path="/login" element={<Login />} />

        <Route element={<Protected><Layout /></Protected>}>
          <Route path="/dashboard" element={<Dashboard />} />
          <Route path="/products" element={<Products />} />
          <Route path="/products/new" element={<AddProduct />} />
          <Route path="/products/import" element={<ImportProducts />} />
          <Route path="/products/:id/edit" element={<AddProduct />} />
          <Route path="/products/:id/stock-out" element={<StockOut />} />
          <Route path="/products/:id/stock-in" element={<StockIn />} />
          <Route path="/scan" element={<ScanOut />} />
          <Route path="/expenses" element={<Expenses />} />
          <Route path="/profit-loss" element={<ProfitLoss />} />
          <Route path="/launch-fund" element={<LaunchFund />} />
        </Route>

        <Route path="*" element={<Navigate to="/login" replace />} />
      </Routes>
    </BrowserRouter>
  )
}
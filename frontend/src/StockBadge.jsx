export default function StockBadge({ product }) {
  const qty = Number(product.quantity)
  const level = Number(product.reorder_level)

  if (qty === 0) return <span className="badge badge-out">Out of stock</span>
  if (qty <= level) return <span className="badge badge-low">Low stock</span>
  return null
}
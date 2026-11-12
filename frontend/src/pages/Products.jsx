import { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import api from "../api.js";

export default function Products() {
  const navigate = useNavigate();
  const [user, setUser] = useState(null);

  useEffect(() => {
    api
      .get("/user")
      .then(({ data }) => setUser(data))
      .catch(() => {
        localStorage.removeItem("token");
        navigate("/login");
      });
  }, [navigate]);

  const signOut = async () => {
    try {
      await api.post("/logout");
    } catch {
      // token was already invalid, nothing to do
    }
    localStorage.removeItem("token");
    navigate("/login");
  };

  return (
    <div>
      <div className="topbar">
        <strong>Rheve Stock Tracker</strong>
        <span>
          {user ? `Signed in as ${user.name}` : "Loading..."}{" "}
          <button onClick={signOut}>Sign out</button>
        </span>
      </div>
      <div className="card">
        <h1>Product list</h1>
        <p>Products will appear here once the product list story is built.</p>
      </div>
    </div>
  );
}
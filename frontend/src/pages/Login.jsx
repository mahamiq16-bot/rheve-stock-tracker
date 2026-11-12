import { useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import api from "../api.js";

export default function Login() {
  const navigate = useNavigate();
  const [form, setForm] = useState({ email: "", password: "" });
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setErrors({});
    try {
      const { data } = await api.post("/login", form);
      localStorage.setItem("token", data.token);
      navigate("/products");
    } catch (err) {
      const status = err.response?.status;
      if (status === 422) setErrors(err.response.data.errors);
      else if (status === 401) setErrors({ form: [err.response.data.message] });
      else setErrors({ form: ["Something went wrong. Please try again."] });
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="card">
      <h1>Sign in to Rheve</h1>
      {errors.form && <div className="banner">{errors.form[0]}</div>}
      <form onSubmit={submit} noValidate>
        <label>
          Email
          <input name="email" type="email" value={form.email} onChange={change} />
          {errors.email && <div className="error">{errors.email[0]}</div>}
        </label>
        <label>
          Password
          <input name="password" type="password" value={form.password} onChange={change} />
          {errors.password && <div className="error">{errors.password[0]}</div>}
        </label>
        <button disabled={busy}>{busy ? "Signing in..." : "Sign in"}</button>
      </form>
      <div className="link">
        New here? <Link to="/register">Create an account</Link>
      </div>
    </div>
  );
}
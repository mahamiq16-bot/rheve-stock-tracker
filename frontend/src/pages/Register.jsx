import { useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import api from "../api.js";

export default function Register() {
  const navigate = useNavigate();
  const [form, setForm] = useState({ name: "", email: "", password: "" });
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setErrors({});
    try {
      const { data } = await api.post("/register", form);
      localStorage.setItem("token", data.token);
      navigate("/products");
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data.errors);
      else setErrors({ form: ["Something went wrong. Please try again."] });
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="card">
      <h1>Create your Rheve account</h1>
      {errors.form && <div className="banner">{errors.form[0]}</div>}
      <form onSubmit={submit} noValidate>
        <label>
          Name
          <input name="name" value={form.name} onChange={change} />
          {errors.name && <div className="error">{errors.name[0]}</div>}
        </label>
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
        <button disabled={busy}>{busy ? "Creating..." : "Register"}</button>
      </form>
      <div className="link">
        Already have an account? <Link to="/login">Sign in</Link>
      </div>
    </div>
  );
}
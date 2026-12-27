import { useState } from 'react';
import { useLocation, useNavigate } from 'react-router';
import api from '../../services/api';
import './login.css';

export default function LoginPage() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const navigate = useNavigate();
  const from = useLocation().state?.from;
  const destination = typeof from === 'string' && /^\/admin(?:\/|\?|$)/.test(from) ? from : '/admin';

  async function handleLogin(event) {
    event.preventDefault();

    setError('');
    setLoading(true);

    try {
      await api.get('/sanctum/csrf-cookie');

      await api.post('/login', {
        email,
        password,
      });

      await api.get('/api/admin/me');

      navigate(destination, { replace: true });

    } catch (error) {
      setError(
        error.response?.data?.message ||
        'Unable to sign in. Please try again.'
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="login-page">
      <section className="login-card" aria-labelledby="login-title">
        <p className="login-brand">Memo</p>
        <h1 id="login-title">Admin sign in</h1>

        {from && <p role="status">Sign in with your admin account to return to the requested page.</p>}
        <form className="login-form" onSubmit={handleLogin}>

          <label htmlFor="email">Email</label>
          <input
            id="email"
            name="email"
            type="email"
            autoComplete="username"
            maxLength={150}
            value={email}
            onChange={(event) => setEmail(event.target.value)}
            required
          />

          <label htmlFor="password">Password</label>
          <input
            id="password"
            name="password"
            type="password"
            autoComplete="current-password"
            maxLength={72}
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            required
          />

          <button type="submit" disabled={loading}>
            {loading ? 'Signing in...' : 'Sign in'}
          </button>

          {error && <p role="alert">{error}</p>}

        </form>
      </section>
    </main>
  );
}
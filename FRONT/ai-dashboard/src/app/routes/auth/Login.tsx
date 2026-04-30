import React, { useState, useEffect } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '../../store/authStore'
import './Login.css'

export const Login: React.FC = () => {
    const navigate = useNavigate()
    const { login, isLoading } = useAuthStore()

    const [email, setEmail] = useState('')
    const [password, setPassword] = useState('')
    const [error, setError] = useState('')
    const [showPassword, setShowPassword] = useState(false)
    const [isMobile, setIsMobile] = useState(false)

    useEffect(() => {
        const checkMobile = () => {
            setIsMobile(window.innerWidth <= 768)
        }
        checkMobile()
        window.addEventListener('resize', checkMobile)
        return () => window.removeEventListener('resize', checkMobile)
    }, [])

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError('')

        if (!email.trim()) {
            setError('Email requis')
            return
        }
        if (!password) {
            setError('Mot de passe requis')
            return
        }

        try {
            await login(email, password)
            navigate('/dashboard')
        } catch (err:any) {
            setError(err.message || 'Email ou mot de passe incorrect')
        }
    }

    const fillDemoAccount = () => {
        setEmail('demo@botintel.com')
        setPassword('password123')
        setError('')
    }

    const fillStarterAccount = () => {
        setEmail('starter@example.com')
        setPassword('starter123')
        setError('')
    }

    return (
        <div className="login-wrapper">
            {/* Partie gauche - Visuelle (cachée sur mobile) */}
            {!isMobile && (
                <section className="login-visual">
                    <div className="brand">
                        <div className="logo-icon">
                            <span className="material-symbols-outlined">smart_toy</span>
                        </div>
                        <div>
                            <h1>Bot AI</h1>
                            <span>Enterprise Tier</span>
                        </div>
                    </div>

                    <div className="visual-content">
                        <h2>Manage your AI bots with confidence.</h2>
                        <p>
                            Access your management console, monitor live sessions,
                            track analytics and control your AI assistant ecosystem.
                        </p>

                        <div className="status-box">
                            <div>
                                <strong>Welcome</strong>
                                <small>Choose a customized solution — the key to an AI that is both powerful and responsible</small>
                            </div>
                        </div>
                    </div>
                </section>
            )}

            {/* Partie droite - Formulaire */}
            <section className="login-form-section">
                {/* Logo mobile (visible uniquement sur mobile) */}
                {isMobile && (
                    <div className="mobile-logo">
                        <div className="mobile-logo-icon">
                            <span className="material-symbols-outlined">smart_toy</span>
                        </div>
                        <h1>Bot AI</h1>
                        <span>Enterprise Tier</span>
                    </div>
                )}

                <div className="form-header">
                    <h2>Welcome back</h2>
                    <p>Sign in to continue to your dashboard.</p>
                </div>

                {/* Affichage des erreurs */}
                {error && (
                    <div className="error-alert">
                        <span className="error-icon">⚠️</span>
                        <span className="error-text">{error}</span>
                    </div>
                )}

                <form onSubmit={handleSubmit}>
                    <div className="form-group">
                        <label>Email address</label>
                        <div className="input-box">
                            <span className="icons material-symbols-outlined">mail</span>
                            <input
                                type="email"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                placeholder="admin@botintel.ai"
                                disabled={isLoading}
                                autoComplete="email"
                                required
                            />
                        </div>
                    </div>

                    <div className="form-group">
                        <label>Password</label>
                        <div className="input-box">
                            <span className=" icons material-symbols-outlined">lock</span>
                            <input
                                type={showPassword ? 'text' : 'password'}
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                placeholder="••••••••"
                                disabled={isLoading}
                                autoComplete="current-password"
                                required
                            />
                            <button
                                type="button"
                                className="password-toggle"
                                onClick={() => setShowPassword(!showPassword)}
                            >
                                <span className=" lock material-symbols-outlined">
                                    {showPassword ? 'visibility_off' : 'visibility'}
                                </span>
                            </button>
                        </div>
                    </div>

                    <div className="form-options">
                        <label className="remember">
                            <input type="checkbox" />
                            <span>Remember me</span>
                        </label>
                        <Link to="/forgot-password">Forgot password?</Link>
                    </div>

                    <button
                        className="login-btn"
                        type="submit"
                        disabled={isLoading}
                    >
                        {isLoading ? (
                            <>
                                <span className="spinner"></span>
                                Connecting...
                            </>
                        ) : (
                            <>
                                Login to Dashboard
                                <span className="material-symbols-outlined">arrow_forward</span>
                            </>
                        )}
                    </button>

                    <p className="signup-text">
                        Don't have an account? <Link to="/register">Request access</Link>
                    </p>
                </form>

                {/* Comptes de démonstration */}
                <div className="demo-section">
                    <p className="demo-title">Comptes de démonstration</p>
                    <div className="demo-buttons">
                        <button type="button" onClick={fillDemoAccount} className="demo-btn">
                            Compte Pro
                        </button>
                        <button type="button" onClick={fillStarterAccount} className="demo-btn">
                            Compte Starter
                        </button>
                    </div>
                </div>
            </section>
        </div>
    )
}
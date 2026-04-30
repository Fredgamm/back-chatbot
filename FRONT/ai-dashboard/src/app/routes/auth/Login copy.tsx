import React, { useState, useEffect } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '../../store/authStore'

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
        } catch (err: any) {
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
        <div className="login-wrapper" style={styles.wrapper}>
            <div style={styles.loginContainer}>
                {/* Partie gauche - Visuelle (cachée sur mobile) */}
                {!isMobile && (
                    <section style={styles.loginVisual}>
                        <div style={styles.brand}>
                            <div style={styles.logoIcon}>
                                <span className="material-symbols-outlined">smart_toy</span>
                            </div>
                            <div>
                                <h1 style={styles.brandTitle}>Bot AI</h1>
                                <span style={styles.brandTier}>Enterprise Tier</span>
                            </div>
                        </div>

                        <div style={styles.visualContent}>
                            <h2 style={styles.visualTitle}>Manage your AI bots with confidence.</h2>
                            <p style={styles.visualText}>
                                Access your management console, monitor live sessions,
                                track analytics and control your AI assistant ecosystem.
                            </p>

                            <div style={styles.statusBox}>
                                <div style={styles.led}></div>
                                <div>
                                    <strong style={styles.statusStrong}>System operational</strong>
                                    <small style={styles.statusSmall}>All server clusters are running normally</small>
                                </div>
                            </div>
                        </div>
                    </section>
                )}

                {/* Partie droite - Formulaire */}
                <section style={isMobile ? styles.loginFormSectionMobile : styles.loginFormSection}>
                    {isMobile && (
                        <div style={styles.mobileLogo}>
                            <div style={styles.mobileLogoIcon}>
                                <span className="material-symbols-outlined" style={styles.mobileLogoIconSpan}>smart_toy</span>
                            </div>
                            <h1 style={styles.mobileBrandTitle}>Bot AI</h1>
                            <span style={styles.mobileBrandTier}>Enterprise Tier</span>
                        </div>
                    )}

                    <div style={styles.formHeader}>
                        <h2 style={styles.formTitle}>Welcome back</h2>
                        <p style={styles.formSubtitle}>Sign in to continue to your dashboard.</p>
                    </div>

                    {error && (
                        <div style={styles.errorAlert}>
                            <span style={styles.errorIcon}>⚠️</span>
                            <span style={styles.errorText}>{error}</span>
                        </div>
                    )}

                    <form onSubmit={handleSubmit} style={styles.form}>
                        <div style={styles.formGroup}>
                            <label style={styles.formLabel}>Email address</label>
                            <div style={styles.inputBox}>
                                <span className="material-symbols-outlined" style={styles.inputIcon}>mail</span>
                                <input
                                    type="email"
                                    value={email}
                                    onChange={(e) => setEmail(e.target.value)}
                                    placeholder="admin@botintel.ai"
                                    style={styles.input}
                                    disabled={isLoading}
                                    autoComplete="email"
                                />
                            </div>
                        </div>

                        <div style={styles.formGroup}>
                            <label style={styles.formLabel}>Password</label>
                            <div style={styles.inputBox}>
                                <span className="material-symbols-outlined" style={styles.inputIcon}>lock</span>
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    value={password}
                                    onChange={(e) => setPassword(e.target.value)}
                                    placeholder="••••••••"
                                    style={styles.input}
                                    disabled={isLoading}
                                    autoComplete="current-password"
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword(!showPassword)}
                                    style={styles.passwordToggle}
                                >
                                    <span className="material-symbols-outlined" style={styles.passwordToggleIcon}>
                                        {showPassword ? 'visibility_off' : 'visibility'}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div style={styles.formOptions}>
                            <label style={styles.remember}>
                                <input type="checkbox" style={styles.checkbox} />
                                <span style={styles.rememberText}>Remember me</span>
                            </label>
                            <Link to="/forgot-password" style={styles.forgotLink}>
                                Forgot password?
                            </Link>
                        </div>

                        <button
                            type="submit"
                            disabled={isLoading}
                            style={{
                                ...styles.loginBtn,
                                ...(isLoading ? styles.loginBtnDisabled : {})
                            }}
                        >
                            {isLoading ? (
                                <>
                                    <span style={styles.spinner}></span>
                                    Connecting...
                                </>
                            ) : (
                                <>
                                    Login to Dashboard
                                    <span className="material-symbols-outlined" style={styles.btnIcon}>arrow_forward</span>
                                </>
                            )}
                        </button>

                        <p style={styles.signupText}>
                            Don't have an account? <Link to="/register" style={styles.signupLink}>Request access</Link>
                        </p>
                    </form>

                    {/* Comptes de démonstration */}
                    <div style={styles.demoSection}>
                        <p style={styles.demoTitle}>Comptes de démonstration</p>
                        <div style={styles.demoButtons}>
                            <button onClick={fillDemoAccount} style={styles.demoButton}>
                                🤖 Compte Pro
                            </button>
                            <button onClick={fillStarterAccount} style={styles.demoButton}>
                                🚀 Compte Starter
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    )
}

const styles: Record<string, React.CSSProperties> = {
    wrapper: {
        minHeight: '100vh',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: 'var(--gutter)',
        background: 'radial-gradient(circle at top left, rgba(0, 88, 190, 0.18), transparent 32%), radial-gradient(circle at bottom right, rgba(70, 72, 212, 0.16), transparent 35%)',
    },
    loginContainer: {
        width: '100%',
        maxWidth: '1080px',
        minHeight: '640px',
        display: 'grid',
        gridTemplateColumns: '1.1fr 0.9fr',
        borderRadius: '28px',
        overflow: 'hidden',
        background: 'rgba(255, 255, 255, 0.72)',
        backdropFilter: 'blur(18px)',
        border: '1px solid rgba(226, 232, 240, 0.9)',
        boxShadow: '0 24px 80px rgba(15, 23, 42, 0.12)',
    },
    loginVisual: {
        padding: 'var(--2xl)',
        background: 'linear-gradient(135deg, #0f172a, #0058be)',
        color: 'white',
        position: 'relative',
        overflow: 'hidden',
        display: 'flex',
        flexDirection: 'column',
        justifyContent: 'space-between',
    },
    brand: {
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sm)',
        position: 'relative',
        zIndex: 2,
    },
    logoIcon: {
        width: '42px',
        height: '42px',
        borderRadius: 'var(--sm)',
        background: 'white',
        color: '#0058be',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
    },
    brandTitle: {
        fontSize: '24px',
        fontWeight: 900,
        letterSpacing: '-0.04em',
        margin: 0,
    },
    brandTier: {
        display: 'block',
        fontSize: '11px',
        fontWeight: 700,
        textTransform: 'uppercase',
        color: '#adc6ff',
        letterSpacing: '0.08em',
    },
    visualContent: {
        position: 'relative',
        zIndex: 2,
    },
    visualTitle: {
        fontSize: '42px',
        lineHeight: 1.08,
        letterSpacing: '-0.04em',
        marginBottom: 'var(--md)',
        margin: '0 0 var(--md) 0',
    },
    visualText: {
        maxWidth: '430px',
        color: '#dbeafe',
        fontSize: '15px',
        lineHeight: 1.7,
    },
    statusBox: {
        marginTop: '34px',
        padding: 'var(--md)',
        borderRadius: 'var(--md)',
        background: 'rgba(255,255,255,0.1)',
        border: '1px solid rgba(255,255,255,0.16)',
        display: 'flex',
        alignItems: 'center',
        gap: '14px',
        maxWidth: '360px',
    },
    led: {
        width: '10px',
        height: '10px',
        borderRadius: '50%',
        background: '#10b981',
        boxShadow: '0 0 0 8px rgba(16,185,129,0.14)',
    },
    statusStrong: {
        display: 'block',
        fontSize: '13px',
    },
    statusSmall: {
        color: '#cbd5e1',
        fontSize: '12px',
    },
    loginFormSection: {
        padding: '56px var(--2xl)',
        display: 'flex',
        flexDirection: 'column',
        justifyContent: 'center',
    },
    loginFormSectionMobile: {
        padding: '32px var(--gutter)',
        display: 'flex',
        flexDirection: 'column',
        justifyContent: 'center',
        alignItems: 'center',
        width: '100%',
    },
    mobileLogo: {
        textAlign: 'center',
        marginBottom: 'var(--xl)',
        width: '100%',
    },
    mobileLogoIcon: {
        width: '60px',
        height: '60px',
        margin: '0 auto var(--md) auto',
        background: 'var(--primary)',
        borderRadius: 'var(--md)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
    },
    mobileLogoIconSpan: {
        fontSize: '32px',
        color: 'white',
    },
    mobileBrandTitle: {
        fontSize: '28px',
        fontWeight: 900,
        letterSpacing: '-0.04em',
        color: 'var(--on-surface)',
        marginBottom: 'var(--xs)',
    },
    mobileBrandTier: {
        fontSize: '11px',
        fontWeight: 700,
        textTransform: 'uppercase',
        color: 'var(--primary)',
        letterSpacing: '0.08em',
    },
    form: {
        width: '100%',
    },
    formHeader: {
        marginBottom: 'var(--xl)',
    },
    formTitle: {
        fontSize: '32px',
        fontWeight: 800,
        letterSpacing: '-0.04em',
        color: 'var(--on-surface)',
        margin: 0,
    },
    formSubtitle: {
        marginTop: 'var(--sm)',
        color: 'var(--on-surface-variant)',
        fontSize: '14px',
    },
    errorAlert: {
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sm)',
        backgroundColor: 'var(--error-container)',
        color: 'var(--error)',
        padding: 'var(--sm) var(--md)',
        borderRadius: 'var(--sm)',
        marginBottom: 'var(--gutter)',
        fontSize: '14px',
    },
    errorIcon: {
        fontSize: '16px',
    },
    errorText: {
        flex: 1,
    },
    formGroup: {
        marginBottom: 'var(--md)',
    },
    formLabel: {
        display: 'block',
        fontSize: '12px',
        fontWeight: 700,
        textTransform: 'uppercase',
        letterSpacing: '0.06em',
        color: 'var(--on-surface-variant)',
        marginBottom: 'var(--sm)',
    },
    inputBox: {
        position: 'relative',
    },
    inputIcon: {
        position: 'absolute',
        left: '14px',
        top: '50%',
        transform: 'translateY(-50%)',
        color: 'var(--outline)',
        fontSize: '20px',
    },
    input: {
        width: '100%',
        height: '48px',
        border: '1px solid var(--outline-variant)',
        background: 'var(--surface-container-low)',
        borderRadius: 'var(--sm)',
        padding: '0 14px 0 46px',
        fontSize: '14px',
        outline: 'none',
        transition: '0.2s ease',
        fontFamily: 'var(--font-inter)',
    },
    passwordToggle: {
        position: 'absolute',
        right: '12px',
        top: '50%',
        transform: 'translateY(-50%)',
        background: 'none',
        border: 'none',
        cursor: 'pointer',
        padding: 'var(--xs)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        color: 'var(--outline)',
    },
    passwordToggleIcon: {
        fontSize: '20px',
    },
    formOptions: {
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'center',
        margin: '6px 0 var(--gutter)',
        fontSize: '13px',
        color: 'var(--on-surface-variant)',
    },
    remember: {
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sm)',
        cursor: 'pointer',
    },
    rememberText: {
        fontSize: '13px',
    },
    checkbox: {
        cursor: 'pointer',
        width: '16px',
        height: '16px',
    },
    forgotLink: {
        color: 'var(--primary)',
        textDecoration: 'none',
        fontWeight: 700,
        fontSize: '13px',
    },
    loginBtn: {
        width: '100%',
        height: '48px',
        border: 'none',
        borderRadius: 'var(--sm)',
        background: 'var(--primary)',
        color: 'white',
        fontSize: '14px',
        fontWeight: 700,
        cursor: 'pointer',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        gap: 'var(--sm)',
        transition: '0.2s ease',
    },
    loginBtnDisabled: {
        opacity: 0.7,
        cursor: 'not-allowed',
    },
    btnIcon: {
        fontSize: '20px',
    },
    spinner: {
        display: 'inline-block',
        width: '16px',
        height: '16px',
        border: '2px solid rgba(255,255,255,0.3)',
        borderTopColor: 'white',
        borderRadius: '50%',
        animation: 'spin 0.8s linear infinite',
        marginRight: 'var(--sm)',
    },
    signupText: {
        textAlign: 'center',
        marginTop: 'var(--gutter)',
        fontSize: '13px',
        color: 'var(--on-surface-variant)',
    },
    signupLink: {
        color: 'var(--primary)',
        fontWeight: 700,
        textDecoration: 'none',
    },
    demoSection: {
        marginTop: 'var(--xl)',
        paddingTop: 'var(--gutter)',
        borderTop: `1px solid var(--outline-variant)`,
    },
    demoTitle: {
        fontSize: '12px',
        color: 'var(--on-surface-variant)',
        textAlign: 'center',
        marginBottom: 'var(--sm)',
    },
    demoButtons: {
        display: 'flex',
        gap: 'var(--sm)',
        justifyContent: 'center',
    },
    demoButton: {
        padding: 'var(--sm) var(--md)',
        backgroundColor: 'var(--surface-container-low)',
        border: `1px solid var(--outline-variant)`,
        borderRadius: '20px',
        fontSize: '12px',
        cursor: 'pointer',
        transition: 'all 0.2s ease',
        fontFamily: 'var(--font-inter)',
    },
}

// Ajout de l'animation CSS
const styleSheet = document.createElement("style")
styleSheet.textContent = `
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    input:focus {
        border-color: var(--primary) !important;
        background: white !important;
        box-shadow: 0 0 0 4px rgba(0, 88, 190, 0.12) !important;
    }
    
    .login-btn:hover:not(:disabled) {
        background: #004a9e !important;
        transform: translateY(-1px);
    }
    
    @media (max-width: 860px) {
        .login-wrapper .login-container {
            grid-template-columns: 1fr;
        }
        .login-visual {
            min-height: 300px;
        }
    }
    
    @media (max-width: 768px) {
        .login-wrapper {
            padding: 0 !important;
        }
        .login-wrapper .login-container {
            grid-template-columns: 1fr;
            max-width: 100%;
            min-height: 100vh;
            border-radius: 0;
            backdrop-filter: blur(0);
            background: white;
        }
        .login-visual {
            display: none;
        }
    }
`
document.head.appendChild(styleSheet)
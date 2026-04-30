import React, { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { useAuthStore } from '../../store/authStore'

export const ResetPassword: React.FC = () => {
    const navigate = useNavigate()
    const { token } = useParams<{ token: string }>()
    const { resetPassword, isLoading } = useAuthStore()

    const [password, setPassword] = useState('')
    const [passwordConfirmation, setPasswordConfirmation] = useState('')
    const [showPassword, setShowPassword] = useState(false)
    const [error, setError] = useState('')
    const [submitted, setSubmitted] = useState(false)

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError('')

        if (!password) {
            setError('Mot de passe requis')
            return
        }

        if (password.length < 6) {
            setError('6 caractères minimum')
            return
        }

        if (password !== passwordConfirmation) {
            setError('Les mots de passe ne correspondent pas')
            return
        }

        if (!token) {
            setError('Lien invalide')
            return
        }

        try {
            await resetPassword(token, password)
            setSubmitted(true)
            setTimeout(() => {
                navigate('/login')
            }, 3000)
        } catch (err: any) {
            setError(err.message || 'Une erreur est survenue')
        }
    }

    if (submitted) {
        return (
            <div style={styles.container}>
                <div style={styles.successIcon}>✅</div>
                <h2 style={styles.title}>Mot de passe réinitialisé !</h2>
                <p style={styles.message}>
                    Votre mot de passe a été modifié avec succès.<br />
                    Vous allez être redirigé vers la page de connexion...
                </p>
                <Link to="/login" style={styles.backLink}>
                    ← Se connecter
                </Link>
            </div>
        )
    }

    return (
        <div style={styles.container}>
            <div style={styles.header}>
                <div style={styles.logoIcon}>🔒</div>
                <h2 style={styles.title}>Nouveau mot de passe</h2>
                <p style={styles.subtitle}>
                    Choisissez un mot de passe sécurisé
                </p>
            </div>

            {error && (
                <div style={styles.errorAlert}>
                    <span style={styles.errorIcon}>⚠️</span>
                    <span style={styles.errorText}>{error}</span>
                </div>
            )}

            <form onSubmit={handleSubmit} style={styles.form}>
                <div style={styles.inputGroup}>
                    <label style={styles.label}>Nouveau mot de passe</label>
                    <div style={styles.passwordWrapper}>
                        <input
                            type={showPassword ? 'text' : 'password'}
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            placeholder="••••••••"
                            style={styles.passwordInput}
                            disabled={isLoading}
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword(!showPassword)}
                            style={styles.passwordToggle}
                        >
                            {showPassword ? '👁️‍🗨️' : '👁️'}
                        </button>
                    </div>
                </div>

                <div style={styles.inputGroup}>
                    <label style={styles.label}>Confirmer le mot de passe</label>
                    <input
                        type={showPassword ? 'text' : 'password'}
                        value={passwordConfirmation}
                        onChange={(e) => setPasswordConfirmation(e.target.value)}
                        placeholder="••••••••"
                        style={styles.input}
                        disabled={isLoading}
                    />
                </div>

                <div style={styles.passwordHint}>
                    <p style={styles.hintText}>
                        💡 Astuce : Utilisez au moins 8 caractères avec une combinaison de lettres, chiffres et symboles.
                    </p>
                </div>

                <button
                    type="submit"
                    disabled={isLoading}
                    style={{
                        ...styles.submitButton,
                        ...(isLoading ? styles.submitButtonDisabled : {}),
                    }}
                >
                    {isLoading ? (
                        <>
                            <span style={styles.spinner}></span>
                            Réinitialisation...
                        </>
                    ) : (
                        'Réinitialiser le mot de passe'
                    )}
                </button>
            </form>

            <div style={styles.footer}>
                <Link to="/login" style={styles.backLink}>
                    ← Retour à la connexion
                </Link>
            </div>
        </div>
    )
}

const styles: Record<string, React.CSSProperties> = {
    container: {
        width: '100%',
        maxWidth: '440px',
        margin: '0 auto',
        textAlign: 'center',
    },
    header: {
        marginBottom: '32px',
    },
    logoIcon: {
        fontSize: '48px',
        marginBottom: '16px',
    },
    successIcon: {
        fontSize: '64px',
        marginBottom: '24px',
    },
    title: {
        fontSize: '24px',
        fontWeight: 700,
        color: 'var(--on-surface)',
        marginBottom: '12px',
    },
    subtitle: {
        fontSize: '14px',
        color: 'var(--on-surface-variant)',
    },
    message: {
        fontSize: '14px',
        color: 'var(--on-surface-variant)',
        lineHeight: 1.5,
        marginBottom: '24px',
    },
    errorAlert: {
        display: 'flex',
        alignItems: 'center',
        gap: '12px',
        backgroundColor: 'var(--error-container)',
        color: 'var(--error)',
        padding: '12px 16px',
        borderRadius: '8px',
        marginBottom: '24px',
        fontSize: '14px',
        textAlign: 'left',
    },
    errorIcon: {
        fontSize: '16px',
    },
    errorText: {
        flex: 1,
    },
    form: {
        display: 'flex',
        flexDirection: 'column',
        gap: '20px',
    },
    inputGroup: {
        display: 'flex',
        flexDirection: 'column',
        gap: '8px',
        textAlign: 'left',
    },
    label: {
        fontSize: '14px',
        fontWeight: 500,
        color: 'var(--on-surface)',
    },
    input: {
        width: '100%',
        padding: '12px 16px',
        border: '1px solid var(--outline-variant)',
        borderRadius: '8px',
        fontSize: '14px',
        outline: 'none',
    },
    passwordWrapper: {
        position: 'relative',
    },
    passwordInput: {
        width: '100%',
        padding: '12px 48px 12px 16px',
        border: '1px solid var(--outline-variant)',
        borderRadius: '8px',
        fontSize: '14px',
        outline: 'none',
    },
    passwordToggle: {
        position: 'absolute',
        right: '12px',
        top: '50%',
        transform: 'translateY(-50%)',
        background: 'none',
        border: 'none',
        cursor: 'pointer',
        fontSize: '18px',
        padding: '4px',
    },
    passwordHint: {
        marginTop: '8px',
        padding: '10px',
        backgroundColor: 'var(--surface-container-low)',
        borderRadius: '8px',
    },
    hintText: {
        fontSize: '12px',
        color: 'var(--on-surface-variant)',
        margin: 0,
    },
    submitButton: {
        width: '100%',
        padding: '14px',
        backgroundColor: 'var(--primary)',
        color: 'white',
        border: 'none',
        borderRadius: '8px',
        fontSize: '16px',
        fontWeight: 600,
        cursor: 'pointer',
        transition: 'all 0.2s ease',
        marginTop: '8px',
    },
    submitButtonDisabled: {
        opacity: 0.7,
        cursor: 'not-allowed',
    },
    spinner: {
        display: 'inline-block',
        width: '16px',
        height: '16px',
        border: '2px solid rgba(255,255,255,0.3)',
        borderTopColor: 'white',
        borderRadius: '50%',
        animation: 'spin 0.8s linear infinite',
        marginRight: '8px',
    },
    footer: {
        marginTop: '32px',
        textAlign: 'center',
    },
    backLink: {
        color: 'var(--primary)',
        textDecoration: 'none',
        fontSize: '14px',
    },
}
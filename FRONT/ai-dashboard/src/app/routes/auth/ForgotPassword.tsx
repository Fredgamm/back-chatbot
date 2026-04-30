import React, { useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuthStore } from '../../store/authStore'

export const ForgotPassword: React.FC = () => {
    const { forgotPassword, isLoading } = useAuthStore()

    const [email, setEmail] = useState('')
    const [submitted, setSubmitted] = useState(false)
    const [error, setError] = useState('')

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError('')

        if (!email.trim()) {
            setError('Email requis')
            return
        }

        if (!/\S+@\S+\.\S+/.test(email)) {
            setError('Email invalide')
            return
        }

        try {
            await forgotPassword(email)
            setSubmitted(true)
        } catch (err: any) {
            setError(err.message || 'Une erreur est survenue')
        }
    }

    if (submitted) {
        return (
            <div style={styles.container}>
                <div style={styles.successIcon}>📧</div>
                <h2 style={styles.title}>Email envoyé !</h2>
                <p style={styles.message}>
                    Si un compte existe avec l'adresse <strong>{email}</strong>,<br />
                    vous recevrez un email avec les instructions pour réinitialiser votre mot de passe.
                </p>
                <Link to="/login" style={styles.backLink}>
                    ← Retour à la connexion
                </Link>
            </div>
        )
    }

    return (
        <div style={styles.container}>
            <div style={styles.header}>
                <div style={styles.logoIcon}>🔐</div>
                <h2 style={styles.title}>Mot de passe oublié ?</h2>
                <p style={styles.subtitle}>
                    Entrez votre email et nous vous enverrons un lien de réinitialisation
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
                    <label style={styles.label}>Email professionnel</label>
                    <input
                        type="email"
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        placeholder="exemple@entreprise.com"
                        style={styles.input}
                        disabled={isLoading}
                        autoComplete="email"
                    />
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
                            Envoi en cours...
                        </>
                    ) : (
                        'Envoyer le lien'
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
        gap: '24px',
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
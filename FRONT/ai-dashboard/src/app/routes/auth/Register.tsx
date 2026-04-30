import React, { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '../../store/authStore'

export const Register: React.FC = () => {
    const navigate = useNavigate()
    const { register, isLoading } = useAuthStore()

    const [formData, setFormData] = useState({
        name: '',
        email: '',
        company: '',
        password: '',
        password_confirmation: '',
    })
    const [errors, setErrors] = useState<Record<string, string>>({})
    const [showPassword, setShowPassword] = useState(false)
    const [acceptTerms, setAcceptTerms] = useState(false)

    const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { name, value } = e.target
        setFormData(prev => ({ ...prev, [name]: value }))
        // Effacer l'erreur du champ modifié
        if (errors[name]) {
            setErrors(prev => ({ ...prev, [name]: '' }))
        }
    }

    const validateForm = (): boolean => {
        const newErrors: Record<string, string> = {}

        if (!formData.name.trim()) {
            newErrors.name = 'Nom requis'
        }
        if (!formData.email.trim()) {
            newErrors.email = 'Email requis'
        } else if (!/\S+@\S+\.\S+/.test(formData.email)) {
            newErrors.email = 'Email invalide'
        }
        if (!formData.company.trim()) {
            newErrors.company = 'Nom de l\'entreprise requis'
        }
        if (!formData.password) {
            newErrors.password = 'Mot de passe requis'
        } else if (formData.password.length < 6) {
            newErrors.password = '6 caractères minimum'
        }
        if (formData.password !== formData.password_confirmation) {
            newErrors.password_confirmation = 'Les mots de passe ne correspondent pas'
        }
        if (!acceptTerms) {
            newErrors.terms = 'Vous devez accepter les conditions'
        }

        setErrors(newErrors)
        return Object.keys(newErrors).length === 0
    }

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()

        if (!validateForm()) {
            return
        }

        try {
            const result = await register({
                email: formData.email,
                password: formData.password,
                name: formData.name,
                company: formData.company,
            })

            // Rediriger vers le dashboard après inscription réussie
            navigate('/dashboard')
        } catch (err: any) {
            setErrors({ general: err.message || 'Erreur lors de l\'inscription' })
        }
    }

    return (
        <div style={styles.container}>
            <div style={styles.header}>
                <div style={styles.logoIcon}>🚀</div>
                <h2 style={styles.title}>Créer un compte</h2>
                <p style={styles.subtitle}>Commencez votre essai gratuit de 14 jours</p>
            </div>

            {errors.general && (
                <div style={styles.errorAlert}>
                    <span style={styles.errorIcon}>⚠️</span>
                    <span style={styles.errorText}>{errors.general}</span>
                </div>
            )}

            <form onSubmit={handleSubmit} style={styles.form}>
                <div style={styles.twoColumns}>
                    <div style={styles.inputGroup}>
                        <label style={styles.label}>Nom complet</label>
                        <input
                            type="text"
                            name="name"
                            value={formData.name}
                            onChange={handleChange}
                            placeholder="Jean Dupont"
                            style={{ ...styles.input, ...(errors.name ? styles.inputError : {}) }}
                        />
                        {errors.name && <span style={styles.errorMsg}>{errors.name}</span>}
                    </div>

                    <div style={styles.inputGroup}>
                        <label style={styles.label}>Entreprise</label>
                        <input
                            type="text"
                            name="company"
                            value={formData.company}
                            onChange={handleChange}
                            placeholder="Ma Société SAS"
                            style={{ ...styles.input, ...(errors.company ? styles.inputError : {}) }}
                        />
                        {errors.company && <span style={styles.errorMsg}>{errors.company}</span>}
                    </div>
                </div>

                <div style={styles.inputGroup}>
                    <label style={styles.label}>Email professionnel</label>
                    <input
                        type="email"
                        name="email"
                        value={formData.email}
                        onChange={handleChange}
                        placeholder="contact@entreprise.com"
                        style={{ ...styles.input, ...(errors.email ? styles.inputError : {}) }}
                    />
                    {errors.email && <span style={styles.errorMsg}>{errors.email}</span>}
                </div>

                <div style={styles.twoColumns}>
                    <div style={styles.inputGroup}>
                        <label style={styles.label}>Mot de passe</label>
                        <div style={styles.passwordWrapper}>
                            <input
                                type={showPassword ? 'text' : 'password'}
                                name="password"
                                value={formData.password}
                                onChange={handleChange}
                                placeholder="••••••••"
                                style={{ ...styles.passwordInput, ...(errors.password ? styles.inputError : {}) }}
                            />
                            <button
                                type="button"
                                onClick={() => setShowPassword(!showPassword)}
                                style={styles.passwordToggle}
                            >
                                {showPassword ? '👁️‍🗨️' : '👁️'}
                            </button>
                        </div>
                        {errors.password && <span style={styles.errorMsg}>{errors.password}</span>}
                    </div>

                    <div style={styles.inputGroup}>
                        <label style={styles.label}>Confirmer le mot de passe</label>
                        <input
                            type={showPassword ? 'text' : 'password'}
                            name="password_confirmation"
                            value={formData.password_confirmation}
                            onChange={handleChange}
                            placeholder="••••••••"
                            style={{ ...styles.input, ...(errors.password_confirmation ? styles.inputError : {}) }}
                        />
                        {errors.password_confirmation && <span style={styles.errorMsg}>{errors.password_confirmation}</span>}
                    </div>
                </div>

                <div style={styles.termsSection}>
                    <label style={styles.checkboxLabel}>
                        <input
                            type="checkbox"
                            checked={acceptTerms}
                            onChange={(e) => setAcceptTerms(e.target.checked)}
                            style={styles.checkbox}
                        />
                        <span style={styles.checkboxText}>
                            J'accepte les{' '}
                            <Link to="/terms" style={styles.termsLink}>conditions d'utilisation</Link>
                            {' '}et la{' '}
                            <Link to="/privacy" style={styles.termsLink}>politique de confidentialité</Link>
                        </span>
                    </label>
                    {errors.terms && <span style={styles.errorMsg}>{errors.terms}</span>}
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
                            Création du compte...
                        </>
                    ) : (
                        'Créer mon compte'
                    )}
                </button>
            </form>

            <div style={styles.footer}>
                <span style={styles.footerText}>Déjà un compte ?</span>
                <Link to="/login" style={styles.loginLink}>
                    Se connecter
                </Link>
            </div>
        </div>
    )
}

const styles: Record<string, React.CSSProperties> = {
    container: {
        width: '100%',
        maxWidth: '560px',
        margin: '0 auto',
    },
    header: {
        textAlign: 'center',
        marginBottom: '32px',
    },
    logoIcon: {
        fontSize: '48px',
        marginBottom: '16px',
    },
    title: {
        fontSize: '28px',
        fontWeight: 700,
        color: 'var(--on-surface)',
        marginBottom: '8px',
    },
    subtitle: {
        fontSize: '14px',
        color: 'var(--on-surface-variant)',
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
    twoColumns: {
        display: 'grid',
        gridTemplateColumns: '1fr 1fr',
        gap: '16px',
    },
    inputGroup: {
        display: 'flex',
        flexDirection: 'column',
        gap: '6px',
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
        transition: 'all 0.2s ease',
    },
    inputError: {
        borderColor: 'var(--error)',
    },
    errorMsg: {
        fontSize: '12px',
        color: 'var(--error)',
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
    termsSection: {
        marginTop: '8px',
    },
    checkboxLabel: {
        display: 'flex',
        alignItems: 'flex-start',
        gap: '10px',
        cursor: 'pointer',
    },
    checkbox: {
        width: '18px',
        height: '18px',
        marginTop: '2px',
        cursor: 'pointer',
    },
    checkboxText: {
        fontSize: '13px',
        color: 'var(--on-surface-variant)',
        lineHeight: 1.4,
    },
    termsLink: {
        color: 'var(--primary)',
        textDecoration: 'none',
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
        paddingTop: '24px',
        borderTop: '1px solid var(--outline-variant)',
    },
    footerText: {
        color: 'var(--on-surface-variant)',
        fontSize: '14px',
    },
    loginLink: {
        color: 'var(--primary)',
        textDecoration: 'none',
        fontSize: '14px',
        fontWeight: 600,
        marginLeft: '8px',
    },
}
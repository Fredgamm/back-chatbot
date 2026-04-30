import React from 'react'
import { useAuthStore } from '../../store/authStore'
import './DashboardHome.css';

const DashboardHome: React.FC = () => {
    const { user, quota } = useAuthStore()

    return (
        <div className='dashoard-home'>
            <div style={{ marginBottom: '32px' }}>
                <h1 style={{ fontSize: '30px', fontWeight: 700, marginBottom: '8px' }}>
                    Bonjour, {user?.name || 'Utilisateur'}
                </h1>
                <p style={{ color: 'var(--on-surface-variant)' }}>
                    Bienvenue sur votre dashboard. Voici l'activité de vos bots.
                </p>
            </div>

            <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))',
                gap: '24px',
                marginBottom: '32px'
            }}>
                <div style={{
                    backgroundColor: 'white',
                    padding: '24px',
                    borderRadius: '16px',
                    border: '1px solid var(--outline-variant)'
                }}>
                    <p style={{ fontSize: '14px', color: 'var(--on-surface-variant)', marginBottom: '8px' }}>
                        Conversations
                    </p>
                    <p style={{ fontSize: '32px', fontWeight: 700 }}>
                        {quota?.used.conversations || 0}
                    </p>
                    <p style={{ fontSize: '12px', color: 'var(--on-surface-variant)', marginTop: '8px' }}>
                        Limite: {quota?.limits.conversations || 0}/mois
                    </p>
                </div>

                <div style={{
                    backgroundColor: 'white',
                    padding: '24px',
                    borderRadius: '16px',
                    border: '1px solid var(--outline-variant)'
                }}>
                    <p style={{ fontSize: '14px', color: 'var(--on-surface-variant)', marginBottom: '8px' }}>
                        Tokens IA
                    </p>
                    <p style={{ fontSize: '32px', fontWeight: 700 }}>
                        {(quota?.used.tokens || 0).toLocaleString()}
                    </p>
                    <p style={{ fontSize: '12px', color: 'var(--on-surface-variant)', marginTop: '8px' }}>
                        Limite: {(quota?.limits.tokens || 0).toLocaleString()}/mois
                    </p>
                </div>

                <div style={{
                    backgroundColor: 'white',
                    padding: '24px',
                    borderRadius: '16px',
                    border: '1px solid var(--outline-variant)'
                }}>
                    <p style={{ fontSize: '14px', color: 'var(--on-surface-variant)', marginBottom: '8px' }}>
                        Bots actifs
                    </p>
                    <p style={{ fontSize: '32px', fontWeight: 700 }}>
                        {quota?.used.bots || 0} / {quota?.limits.bots || 0}
                    </p>
                </div>
            </div>

            <div style={{
                backgroundColor: 'white',
                padding: '24px',
                borderRadius: '16px',
                background: 'linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%)',
                color: 'white'
            }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <div>
                        <p style={{ fontSize: '14px', opacity: 0.8 }}>Plan actuel</p>
                        <p style={{ fontSize: '24px', fontWeight: 700, marginTop: '4px' }}>
                            {user?.plan === 'starter' ? '🥉 Starter' :
                                user?.plan === 'pro' ? '🥈 Pro' : '🥇 Business'}
                        </p>
                    </div>
                    <button style={{
                        padding: '10px 20px',
                        backgroundColor: 'rgba(255,255,255,0.2)',
                        border: 'none',
                        borderRadius: '8px',
                        color: 'white',
                        fontWeight: 600,
                        cursor: 'pointer'
                    }}>
                        ↑ Upgrader
                    </button>
                </div>
            </div>
        </div>
    )
}

export default DashboardHome;
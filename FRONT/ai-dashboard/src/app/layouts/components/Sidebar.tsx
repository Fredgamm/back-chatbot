import React, { useState } from 'react'
import { NavLink, useNavigate } from 'react-router-dom'
import { useAuthStore } from '../../store/authStore'
import styles from './Sidebar.module.css'

export const Sidebar: React.FC = () => {
    const navigate = useNavigate()
    const { user, quota } = useAuthStore()
    const [isCreating, setIsCreating] = useState(false)

    const handleCreateBot = () => {
        if (quota && quota.used.bots >= quota.limits.bots) {
            alert(`Vous avez atteint votre limite de ${quota.limits.bots} bots. Veuillez passer à un plan supérieur.`)
            return
        }
        setIsCreating(true)
        navigate('/bots/new')
        setTimeout(() => setIsCreating(false), 500)
    }

    const planNames: Record<string, string> = {
        starter: 'Starter Tier',
        pro: 'Pro Tier',
        business: 'Enterprise Tier',
    }

    return (
        <aside className={styles.sidebar}>
            <div className={styles.sidebarHeader}>
                <div className={styles.logoIcon}>
                    <span className="material-symbols-outlined">smart_toy</span>
                </div>
                <div className={styles.logoText}>
                    <h1>Bot AI</h1>
                    <span>{planNames[user?.plan || 'starter']}</span>
                </div>
                <button className={styles.collapseBtn} title="Réduire la barre latérale">
                    <span className="material-symbols-outlined">chevron_left</span>
                </button>
            </div>

            <nav className={styles.navMenu}>
                <NavLink to="/dashboard" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">dashboard</span>
                    <span>Dashboard</span>
                </NavLink>

                <NavLink to="/bots" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">smart_toy</span>
                    <span>Bot Management</span>
                </NavLink>

                <NavLink to="/sites" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">language</span>
                    <span>Sites</span>
                </NavLink>

                <NavLink to="/knowledge" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">menu_book</span>
                    <span>Knowledge</span>
                </NavLink>

                <NavLink to="/conversations" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">chat</span>
                    <span>Conversations</span>
                </NavLink>

                <NavLink to="/leads" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">groups</span>
                    <span>Leads</span>
                </NavLink>

                <NavLink to="/analytics" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">monitoring</span>
                    <span>Analytics</span>
                </NavLink>

                <NavLink to="/settings" className={({ isActive }) => `${styles.navLink} ${isActive ? styles.active : ''}`}>
                    <span className="material-symbols-outlined">settings</span>
                    <span>Settings</span>
                </NavLink>
            </nav>

            <div className={styles.sidebarFooter}>
                <button className={styles.btnPrimary} onClick={handleCreateBot} disabled={isCreating}>
                    <span className="material-symbols-outlined">add</span>
                    Create New Bot
                </button>

                <NavLink to="/support" className={styles.navLink}>
                    <span className="material-symbols-outlined">contact_support</span>
                    <span>Support</span>
                </NavLink>

                <NavLink to="/help" className={styles.navLink}>
                    <span className="material-symbols-outlined">help</span>
                    <span>Help Center</span>
                </NavLink>
            </div>
        </aside>
    )
}
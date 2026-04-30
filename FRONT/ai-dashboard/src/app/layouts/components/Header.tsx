import React, { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuthStore } from '../../store/authStore'

// Styles CSS pour le header (comme dans le HTML)
const headerStyles = `
  .header {
    position: fixed;
    top: 0;
    right: 0;
    left: 256px;
    height: 64px;
    background-color: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 32px;
    z-index: 40;
  }

  .header-left {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 24px;
    flex: 1;
  }

  .header-title {
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
  }

  .search-bar {
    position: relative;
    width: 100%;
    max-width: 384px;
  }

  .search-bar span {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 14px;
  }

  .search-bar input {
    width: 100%;
    background-color: var(--surface-container-low);
    border: none;
    border-radius: 9999px;
    padding: 8px 12px 8px 36px;
    font-size: 14px;
    line-height: 20px;
    outline: none;
    transition: all 0.2s ease;
  }

  .search-bar input:focus {
    outline: 2px solid rgba(0, 88, 190, 0.2);
  }

  .header-actions {
    display: flex;
    align-items: center;
    gap: 16px;
  }

  .icon-btn {
    background: none;
    border: none;
    padding: 8px;
    cursor: pointer;
    color: #64748b;
    transition: color 0.2s ease;
    border-radius: 8px;
  }

  .icon-btn:hover {
    color: var(--primary);
  }

  .icon-btn span {
    font-size: 20px;
  }

  .divider {
    width: 1px;
    height: 32px;
    background-color: #e2e8f0;
  }

  .user-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-left: 16px;
    cursor: pointer;
    position: relative;
  }

  .user-text {
    text-align: right;
  }

  .user-text p:first-child {
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
  }

  .user-text p:last-child {
    font-size: 10px;
    color: #64748b;
  }

  .avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid rgba(0, 88, 190, 0.2);
    object-fit: cover;
  }

  .dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 8px;
    background-color: white;
    border-radius: 12px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
    border: 1px solid #e2e8f0;
    min-width: 240px;
    z-index: 50;
    overflow: hidden;
  }

  .dropdown-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    width: 100%;
    border: none;
    background: none;
    cursor: pointer;
    text-align: left;
    font-size: 14px;
    color: #0f172a;
    transition: background 0.2s ease;
  }

  .dropdown-item:hover {
    background-color: #f8fafc;
  }

  .dropdown-item span:first-child {
    font-size: 20px;
  }

  .dropdown-divider {
    height: 1px;
    background-color: #e2e8f0;
    margin: 4px 0;
  }

  .quota-warning {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    background-color: #ea580c;
    color: white;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
  }
`

// Injecter les styles dans le document
if (typeof document !== 'undefined') {
    const styleElement = document.createElement('style')
    styleElement.textContent = headerStyles
    document.head.appendChild(styleElement)
}

export const Header: React.FC = () => {
    const navigate = useNavigate()
    const { user, logout, quota } = useAuthStore()
    const [isDropdownOpen, setIsDropdownOpen] = useState(false)
    const [searchQuery, setSearchQuery] = useState('')

    const handleLogout = async () => {
        await logout()
        navigate('/login')
    }

    const handleSearch = (e: React.KeyboardEvent) => {
        if (e.key === 'Enter' && searchQuery) {
            navigate(`/conversations?search=${encodeURIComponent(searchQuery)}`)
            setSearchQuery('')
        }
    }

    // Calcul du pourcentage d'utilisation du quota
    const usagePercent = quota ? (quota.used.conversations / quota.limits.conversations) * 100 : 0
    const isNearLimit = usagePercent > 80

    return (
        <header className="header">
            <div className="header-left">
                <div className="search-bar">
                    <span className="material-symbols-outlined">search</span>
                    <input
                        type="text"
                        placeholder="Search bots, sessions, or logs..."
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                        onKeyPress={handleSearch}
                    />
                </div>
            </div>

            <div className="header-actions">
                {/* Indicateur de quota (si proche de la limite) */}
                {isNearLimit && (
                    <div className="quota-warning">
                        <span className="material-symbols-outlined" style={{ fontSize: '16px' }}>warning</span>
                        <span>{Math.round(usagePercent)}% utilisé</span>
                    </div>
                )}

                {/* Bouton notifications */}
                <button className="icon-btn" title="Notifications">
                    <span className="material-symbols-outlined">notifications</span>
                </button>

                <div className="divider"></div>

                {/* Menu utilisateur */}
                <div className="user-info" onClick={() => setIsDropdownOpen(!isDropdownOpen)}>
                    <div className="user-text">
                        <p>{user?.name || 'Admin User'}</p>
                        <p>{user?.company || 'System Administrator'}</p>
                    </div>
                    <img
                        className="avatar"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuDXs_n7SH_Py2HwUp38EotuxpxsDCxKA19tujJ2ZOUnY-ah93B0Ivmpd3hsKdt_rDGv2koIhPFCgO-szFmecfaedjboDrh_pil6Sy89NTqVoVAnYtbUdRmITb_Qm-duTHlRIbnvPmCE1ZaIIfayKYIvlIzKKj4aPkAD0xZ2zzk8fACK9p4BrRGqpF2P7uBoeXXynytYdwpQNXmHaJ4iB8PqTY0g_wi2xqjNjye97J6nukEdby1ORybDiby72FCS78hqLvjjHu9fzwbX"
                        alt="Profile"
                    />
                </div>

                {/* Dropdown menu */}
                {isDropdownOpen && (
                    <div className="dropdown-menu">
                        <div style={{ padding: '12px 16px', borderBottom: '1px solid #e2e8f0' }}>
                            <div style={{ fontSize: '12px', color: '#64748b' }}>Connecté en tant que</div>
                            <div style={{ fontSize: '14px', fontWeight: 600 }}>{user?.email || 'admin@botintel.com'}</div>
                        </div>

                        <button
                            className="dropdown-item"
                            onClick={() => {
                                navigate('/dashboard')
                                setIsDropdownOpen(false)
                            }}
                        >
                            <span className="material-symbols-outlined">dashboard</span>
                            <span>Dashboard</span>
                        </button>

                        <button
                            className="dropdown-item"
                            onClick={() => {
                                navigate('/settings')
                                setIsDropdownOpen(false)
                            }}
                        >
                            <span className="material-symbols-outlined">settings</span>
                            <span>Paramètres</span>
                        </button>

                        <button
                            className="dropdown-item"
                            onClick={() => {
                                navigate('/settings/billing')
                                setIsDropdownOpen(false)
                            }}
                        >
                            <span className="material-symbols-outlined">credit_card</span>
                            <span>Facturation</span>
                        </button>

                        <div className="dropdown-divider"></div>

                        <button
                            className="dropdown-item"
                            onClick={handleLogout}
                            style={{ color: '#ba1a1a' }}
                        >
                            <span className="material-symbols-outlined">logout</span>
                            <span>Déconnexion</span>
                        </button>
                    </div>
                )}
            </div>
        </header>
    )
}
import { NavLink } from 'react-router-dom'

export function MobileNav() {
    return (
        <nav style={{
            display: 'none',
            position: 'fixed',
            bottom: 0,
            left: 0,
            right: 0,
            backgroundColor: 'var(--surface)',
            borderTop: '1px solid var(--outline)',
            padding: '8px 0',
        }} className="mobile-nav">
            <div style={{ display: 'flex', justifyContent: 'space-around' }}>
                <NavLink to="/dashboard" className={({ isActive }) => `mobile-nav-link ${isActive ? 'active' : ''}`}>
                    Dashboard
                </NavLink>
                <NavLink to="/bots" className={({ isActive }) => `mobile-nav-link ${isActive ? 'active' : ''}`}>
                    Bots
                </NavLink>
                <NavLink to="/conversations" className={({ isActive }) => `mobile-nav-link ${isActive ? 'active' : ''}`}>
                    Chats
                </NavLink>
                <NavLink to="/leads" className={({ isActive }) => `mobile-nav-link ${isActive ? 'active' : ''}`}>
                    Leads
                </NavLink>
            </div>
        </nav>
    )
}

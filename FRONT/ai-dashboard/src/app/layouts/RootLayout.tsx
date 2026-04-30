import React from 'react'
import { Outlet } from 'react-router-dom'
import { Sidebar } from './components/Sidebar'
import { Header } from './components/Header'

const layoutStyle: React.CSSProperties = {
    display: 'flex',
    minHeight: '100vh',
    backgroundColor: 'var(--surface)',
}

const mainContentStyle: React.CSSProperties = {
    flex: 1,
    marginLeft: '256px',
    display: 'flex',
    flexDirection: 'column',
}

const outletStyle: React.CSSProperties = {
    flex: 1,
    padding: '24px',
    overflowY: 'auto',
    backgroundColor: 'var(--surface)',
}

export const RootLayout: React.FC = () => {
    return (
        <div style={layoutStyle}>
            <Sidebar />
            <div style={mainContentStyle}>
                <Header />
                <main style={outletStyle}>
                    <Outlet /> {/* Les pages enfants (Dashboard, Bots, etc.) s'affichent ici */}
                </main>
            </div>
        </div>
    )
}
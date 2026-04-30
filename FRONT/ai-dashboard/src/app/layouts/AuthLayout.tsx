import React from 'react'
import { Outlet } from 'react-router-dom'
import './AuthLayout.css' // Import du fichier CSS

export const AuthLayout: React.FC = () => {
    return (
        <div className="auth-layout-container">
            <div className="auth-layout-card">
                <Outlet />
            </div>
        </div>
    )
}
import React from 'react'
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import { useAuthStore } from './app/store/authStore'

// Layouts
import { RootLayout } from './app/layouts/RootLayout'
import { AuthLayout } from './app/layouts/AuthLayout'

// Auth Pages
import { Login } from './app/routes/auth/Login'
import { Register } from './app/routes/auth/Register'
import { ForgotPassword } from './app/routes/auth/ForgotPassword'
import { ResetPassword } from './app/routes/auth/ResetPassword'

// Dashboard Pages
import  DashboardHome from './app/routes/dashboard/DashboardHome'
// import { BotsList } from './app/routes/bots/BotsList'
// import { BotDetail } from './app/routes/bots/BotDetail'
// import { BotForm } from './app/routes/bots/BotForm'
// import { SitesList } from './app/routes/sites/SitesList'
// import { SiteForm } from './app/routes/sites/SiteForm'
// import { KnowledgeBase } from './app/routes/knowledge/KnowledgeBase'
// import { DocumentUpload } from './app/routes/knowledge/DocumentUpload'
// import { ConversationsList } from './app/routes/conversations/ConversationsList'
// import { ConversationDetail } from './app/routes/conversations/ConversationDetail'
// import { LeadsList } from './app/routes/leads/LeadsList'
// import { LeadDetail } from './app/routes/leads/LeadDetail'
// import { AnalyticsDashboard } from './app/routes/analytics/AnalyticsDashboard'
// import { ProfileSettings } from './app/routes/settings/ProfileSettings'
// import { ApiKeys } from './app/routes/settings/ApiKeys'
// import { Billing } from './app/routes/settings/Billing'

// Composant de protection des routes
const PrivateRoute: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { isAuthenticated } = useAuthStore()

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />
  }

  return <>{children}</>
}

// Composant de redirection si déjà connecté
const PublicRoute: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { isAuthenticated } = useAuthStore()

  if (isAuthenticated) {
    return <Navigate to="/dashboard" replace />
  }

  return <>{children}</>
}

function App() {
  return (
    <BrowserRouter>
      <Routes>
        {/* Routes publiques (non authentifiées) */}
        <Route element={<AuthLayout />}>
          <Route path="/login"
                      element={
                        <PublicRoute>
                          <Login />
                        </PublicRoute>
                      }
          />
          <Route
            path="/register"
            element={
              <PublicRoute>
                <Register />
              </PublicRoute>
            }
          />
          <Route
            path="/forgot-password"
            element={
              <PublicRoute>
                <ForgotPassword />
              </PublicRoute>
            }
          />
          <Route
            path="/reset-password/:token"
            element={
              <PublicRoute>
                <ResetPassword />
              </PublicRoute>
            }
          />
        </Route>

        {/* Routes privées (authentifiées) */}
        <Route
          element={
            <PrivateRoute>
              <RootLayout />
            </PrivateRoute>
          }
        >
          {/* Redirection racine */}
          <Route path="/" element={<Navigate to="/dashboard" replace />} />

          {/* Dashboard */}
          <Route path="/dashboard" element={<DashboardHome />} />

          {/* Bots */}
          {/* <Route path="/bots" element={<BotsList />} />
          <Route path="/bots/new" element={<BotForm />} />
          <Route path="/bots/:id" element={<BotDetail />} />
          <Route path="/bots/:id/edit" element={<BotForm />} /> */}

          {/* Sites */}
          {/* <Route path="/sites" element={<SitesList />} />
          <Route path="/sites/new" element={<SiteForm />} />
          <Route path="/sites/:id/edit" element={<SiteForm />} /> */}

          {/* Knowledge Base */}
          {/* <Route path="/knowledge" element={<KnowledgeBase />} />
          <Route path="/knowledge/upload" element={<DocumentUpload />} /> */}

          {/* Conversations */}
          {/* <Route path="/conversations" element={<ConversationsList />} />
          <Route path="/conversations/:id" element={<ConversationDetail />} /> */}

          {/* Leads */}
          {/* <Route path="/leads" element={<LeadsList />} />
          <Route path="/leads/:id" element={<LeadDetail />} /> */}

          {/* Analytics */}
          {/* <Route path="/analytics" element={<AnalyticsDashboard />} /> */}

          {/* Settings */}
          {/* <Route path="/settings" element={<ProfileSettings />} />
          <Route path="/settings/api-keys" element={<ApiKeys />} />
          <Route path="/settings/billing" element={<Billing />} /> */}
        </Route>

        {/* Route 404 - Not Found */}
        <Route path="*" element={<NotFound />} />
      </Routes>
    </BrowserRouter>
  )
}

// Composant 404
const NotFound: React.FC = () => {
  return (
    <div style={{
      display: 'flex',
      flexDirection: 'column',
      alignItems: 'center',
      justifyContent: 'center',
      minHeight: '100vh',
      textAlign: 'center'
    }}>
      <h1 style={{ fontSize: '72px', marginBottom: '16px' }}>404</h1>
      <p style={{ fontSize: '18px', color: 'var(--on-surface-variant)' }}>Page not found</p>
      <a href="/dashboard" style={{ marginTop: '24px', color: 'var(--primary)' }}>Go back to dashboard</a>
    </div>
  )
}

export default App
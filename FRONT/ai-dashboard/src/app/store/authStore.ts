import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import { mockAuth } from '../../mocks/auth.mock'

// Types
export interface User {
    id: string
    email: string
    name: string
    company: string
    plan: string
    createdAt: string
}

export interface Bot {
    id: string
    name: string
    description: string | null
    status: 'active' | 'inactive' | 'training'
    profile: {
        primaryColor: string
        avatar: string
        welcomeMessage: string
        position: 'bottom-right' | 'bottom-left' | 'top-right' | 'top-left'
    }
}

export interface Site {
    id: string
    url: string
    name: string
    status: 'active' | 'inactive' | 'pending'
}

export interface RegisterResult {
    user: User
    token: string
    bot: Bot
    site: Site
}

export interface Quota {
    used: {
        conversations: number
        tokens: number
        bots: number
        sites: number
    }
    limits: {
        conversations: number
        tokens: number
        bots: number
        sites: number
        documents: number
    }
}

interface AuthState {
    // État
    user: User | null
    token: string | null
    isAuthenticated: boolean
    isLoading: boolean
    quota: Quota | null

    // Actions
    setUser: (user: User | null) => void
    setToken: (token: string | null) => void
    login: (email: string, password: string) => Promise<void>
    register: (data: { email: string; password: string; name: string; company: string }) => Promise<RegisterResult>
    logout: () => Promise<void>
    forgotPassword: (email: string) => Promise<void>
    resetPassword: (token: string, password: string) => Promise<void>
    loadQuota: () => Promise<void>
    updateQuota: () => Promise<void>
}

export const useAuthStore = create<AuthState>()(
    persist(
        (set, get) => ({
            // État initial
            user: null,
            token: null,
            isAuthenticated: false,
            isLoading: false,
            quota: null,

            // Setters
            setUser: (user) => set({ user, isAuthenticated: !!user }),

            setToken: (token) => set({ token }),

            // Connexion
            login: async (email, password) => {
                set({ isLoading: true })
                try {
                    const { user, token } = await mockAuth.login(email, password)
                    set({
                        user,
                        token,
                        isAuthenticated: true,
                        isLoading: false
                    })
                    // Charger les quotas après connexion
                    await get().loadQuota()
                } catch (error) {
                    set({ isLoading: false })
                    throw error
                }
            },

            // Inscription
            register: async (data) => {
                set({ isLoading: true })
                try {
                    const result = await mockAuth.register(data)
                    set({
                        user: result.user,
                        token: result.token,
                        isAuthenticated: true,
                        isLoading: false
                    })
                    // Charger les quotas après inscription
                    await get().loadQuota()
                    return result
                } catch (error) {
                    set({ isLoading: false })
                    throw error
                }
            },

            // Déconnexion
            logout: async () => {
                set({ isLoading: true })
                const { token } = get()
                if (token) {
                    await mockAuth.logout(token)
                }
                set({
                    user: null,
                    token: null,
                    isAuthenticated: false,
                    isLoading: false,
                    quota: null
                })
                // Nettoyer le localStorage
                localStorage.removeItem('auth-storage')
            },

            // Mot de passe oublié
            forgotPassword: async (email) => {
                set({ isLoading: true })
                try {
                    await mockAuth.forgotPassword(email)
                    set({ isLoading: false })
                } catch (error) {
                    set({ isLoading: false })
                    throw error
                }
            },

            // Réinitialisation mot de passe
            resetPassword: async (token, password) => {
                set({ isLoading: true })
                try {
                    await mockAuth.resetPassword(token, password)
                    set({ isLoading: false })
                } catch (error) {
                    set({ isLoading: false })
                    throw error
                }
            },

            // Charger les quotas
            loadQuota: async () => {
                const { user, token } = get()
                if (!user || !token) return

                try {
                    const quota = await mockAuth.getQuota(user.id)
                    set({ quota })
                } catch (error) {
                    console.error('Erreur lors du chargement des quotas:', error)
                }
            },

            // Mettre à jour les quotas (après une action)
            updateQuota: async () => {
                await get().loadQuota()
            },
        }),
        {
            name: 'auth-storage', // Nom dans localStorage
            partialize: (state) => ({
                user: state.user,
                token: state.token,
                isAuthenticated: state.isAuthenticated,
                quota: state.quota,
            }), // Persister seulement ces champs
        }
    )
)
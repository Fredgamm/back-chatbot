import { mockUsers, mockBots, mockSites, mockSubscriptions, mockPlans, mockUsageLogs, type MockUser, type MockBot, type MockSite, type MockPlan } from './data/fixtures'

export interface User {
    id: string
    email: string
    name: string
    company: string
    plan: string
    createdAt: string
}

export interface Subscription {
    id: string
    planId: string
    status: 'active' | 'canceled' | 'past_due'
    currentPeriodEnd: string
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

export interface OnboardingResult {
    user: User
    token: string
    bot: MockBot
    site: MockSite
}

const STORAGE_KEY = 'mock_auth'
let activeSessions: Record<string, { user: User; token: string; expiresAt: number }> = {}

// Charger depuis localStorage
const loadStorage = () => {
    const stored = localStorage.getItem(STORAGE_KEY)
    if (stored) {
        try {
            const data = JSON.parse(stored) as { sessions?: typeof activeSessions }
            activeSessions = data.sessions || {}
        } catch { /* ignore invalid stored data */ }
    }
}

const saveStorage = () => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ sessions: activeSessions }))
}

loadStorage()

// Générer un ID unique
const generateId = (prefix: string) => `${prefix}_${Date.now()}_${Math.random().toString(36).substring(7)}`

export const mockAuth = {
    // Inscription avec création automatique du premier bot et site
    register: async (data: {
        email: string
        password: string
        name: string
        company: string
    }): Promise<OnboardingResult> => {
        await new Promise(resolve => setTimeout(resolve, 800))

        // Vérifier si l'email existe déjà
        const existingUser = mockUsers.find(u => u.email === data.email)
        if (existingUser) {
            throw new Error('Cet email est déjà utilisé')
        }

        // Créer l'utilisateur
        const newUser: MockUser = {
            id: generateId('user'),
            email: data.email,
            password: data.password,
            name: data.name,
            company: data.company,
            plan: 'starter',
            createdAt: new Date().toISOString(),
        }

        mockUsers.push(newUser)

        // Créer le premier bot automatiquement
        const newBot: MockBot = {
            id: generateId('bot'),
            userId: newUser.id,
            name: `${data.company} Bot`,
            description: 'Bot principal',
            status: 'active',
            settings: {
                model: 'gpt-4o',
                temperature: 0.7,
                maxTokens: 2000,
                systemPrompt: `Tu es un assistant professionnel pour ${data.company}. Tu réponds de manière courtoise et utile.`,
                openaiApiKey: null,
            },
            profile: {
                primaryColor: '#0058be',
                avatar: '🤖',
                welcomeMessage: `Bonjour ! Comment puis-je vous aider chez ${data.company} ?`,
                position: 'bottom-right',
            },
            stats: {
                conversationsCount: 0,
                leadsCount: 0,
                tokensUsedThisMonth: 0,
            },
            createdAt: new Date().toISOString(),
            updatedAt: new Date().toISOString(),
        }

        // Créer le premier site automatiquement
        const newSite: MockSite = {
            id: generateId('site'),
            userId: newUser.id,
            botId: newBot.id,
            url: `https://${data.company.toLowerCase().replace(/\s/g, '')}.com`,
            name: `${data.company} Website`,
            apiKey: `wp_${Math.random().toString(36).substring(7)}`,
            apiSecret: `sec_${Math.random().toString(36).substring(7)}`,
            status: 'pending',
            lastSyncAt: null,
            syncStatus: 'pending',
            pagesCount: 0,
            createdAt: new Date().toISOString(),
        }

        // Créer la souscription Starter
        const newSubscription = {
            id: generateId('sub'),
            userId: newUser.id,
            planId: 'plan_starter',
            status: 'active' as const,
            stripeSubscriptionId: null,
            currentPeriodStart: new Date().toISOString(),
            currentPeriodEnd: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString(),
            cancelAtPeriodEnd: false,
        }

        mockSubscriptions.push(newSubscription)

        const token = generateId('token')

        activeSessions[token] = {
            user: {
                id: newUser.id,
                email: newUser.email,
                name: newUser.name,
                company: newUser.company,
                plan: newUser.plan,
                createdAt: newUser.createdAt,
            },
            token,
            expiresAt: Date.now() + 7 * 24 * 60 * 60 * 1000,
        }
        saveStorage()

        return {
            user: activeSessions[token].user,
            token,
            bot: newBot,
            site: newSite,
        }
    },

    // Connexion
    login: async (email: string, password: string): Promise<{ user: User; token: string }> => {
        await new Promise(resolve => setTimeout(resolve, 800))

        const user = mockUsers.find(u => u.email === email && u.password === password)

        if (!user) {
            throw new Error('Email ou mot de passe incorrect')
        }

        const token = generateId('token')

        activeSessions[token] = {
            user: {
                id: user.id,
                email: user.email,
                name: user.name,
                company: user.company,
                plan: user.plan,
                createdAt: user.createdAt,
            },
            token,
            expiresAt: Date.now() + 7 * 24 * 60 * 60 * 1000,
        }
        saveStorage()

        return {
            user: activeSessions[token].user,
            token,
        }
    },

    // Vérifier token et récupérer l'utilisateur (tenant scoping)
    verifyToken: (token: string): { user: User | null; isValid: boolean } => {
        const session = activeSessions[token]
        if (!session || session.expiresAt < Date.now()) {
            return { user: null, isValid: false }
        }
        return { user: session.user, isValid: true }
    },

    // Récupérer l'utilisateur courant
    getCurrentUser: (token: string): User | null => {
        const session = activeSessions[token]
        return session?.user || null
    },

    // Récupérer les quotas du tenant
    getQuota: async (userId: string): Promise<Quota> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockUsers.find(u => u.id === userId)
        const plan = mockPlans.find(p => p.id === user?.plan || 'plan_starter')

        // Compter les bots et sites réels
        const userBots = mockBots.filter(b => b.userId === userId)
        const userSites = mockSites.filter(s => s.userId === userId)

        // Calculer l'usage du mois en cours
        const currentMonth = new Date().toISOString().slice(0, 7) // YYYY-MM
        const usage = mockUsageLogs.filter(l => l.userId === userId && l.date.startsWith(currentMonth))
        const totalTokens = usage.reduce((sum, l) => sum + l.tokensUsed, 0)
        const totalConversations = usage.reduce((sum, l) => sum + l.conversationsCount, 0)

        return {
            used: {
                conversations: totalConversations,
                tokens: totalTokens,
                bots: userBots.length,
                sites: userSites.length,
            },
            limits: {
                conversations: plan?.limits.conversationsPerMonth ?? mockPlans[0].limits.conversationsPerMonth,
                tokens: plan?.limits.tokensPerMonth ?? mockPlans[0].limits.tokensPerMonth,
                bots: plan?.limits.bots ?? mockPlans[0].limits.bots,
                sites: plan?.limits.sites ?? mockPlans[0].limits.sites,
                documents: plan?.limits.documents ?? mockPlans[0].limits.documents,
            },
        }
    },

    // Récupérer le plan actuel
    getCurrentPlan: async (userId: string): Promise<MockPlan | undefined> => {
        const user = mockUsers.find(u => u.id === userId)
        return mockPlans.find(p => p.id === user?.plan)
    },

    // Mettre à jour le plan
    updatePlan: async (userId: string, planId: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 500))
        const user = mockUsers.find(u => u.id === userId)
        if (user) {
            user.plan = planId as MockUser['plan']
            const subscription = mockSubscriptions.find(s => s.userId === userId)
            if (subscription) {
                subscription.planId = planId
            }
        }
    },

    // Déconnexion
    logout: async (token: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 300))
        delete activeSessions[token]
        saveStorage()
    },

    // Mot de passe oublié
    forgotPassword: async (email: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 800))
        const user = mockUsers.find(u => u.email === email)
        if (!user) {
            // Ne pas révéler si l'email existe (sécurité)
            console.log(`[MOCK] Password reset requested for: ${email}`)
        }
        console.log(`[MOCK] Reset link sent to: ${email}`)
    },

    // Réinitialisation mot de passe
    resetPassword: async (token: string, password: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 800))
        console.log(`[MOCK] Password reset with token: ${token}, new password: ${password}`)
    },
}
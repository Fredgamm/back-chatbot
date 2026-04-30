import { mockBots, type MockBot } from './data/fixtures'
import { mockAuth } from './auth.mock'

export interface CreateBotDto {
    name: string
    description?: string
    siteId?: string
}

export interface UpdateBotDto {
    name?: string
    description?: string
    status?: 'active' | 'inactive'
    settings?: {
        model?: string
        temperature?: number
        maxTokens?: number
        systemPrompt?: string
        openaiApiKey?: string | null
    }
    profile?: {
        primaryColor?: string
        avatar?: string
        welcomeMessage?: string
        position?: 'bottom-right' | 'bottom-left' | 'top-right' | 'top-left'
    }
}

// Stockage des bots modifiés (simule la base de données)
const botsData = [...mockBots]

const generateId = (prefix: string) => `${prefix}_${Date.now()}_${Math.random().toString(36).substring(7)}`

export const mockBotsApi = {
    // Récupérer tous les bots du tenant
    getBots: async (token: string): Promise<MockBot[]> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        return botsData.filter(bot => bot.userId === user.id)
    },

    // Récupérer un bot par ID
    getBotById: async (token: string, botId: string): Promise<MockBot> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const bot = botsData.find(b => b.id === botId && b.userId === user.id)
        if (!bot) {
            throw new Error('Bot non trouvé')
        }

        return bot
    },

    // Créer un nouveau bot
    createBot: async (token: string, data: CreateBotDto): Promise<MockBot> => {
        await new Promise(resolve => setTimeout(resolve, 500))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        // Vérifier le quota de bots
        const quota = await mockAuth.getQuota(user.id)
        const userBots = botsData.filter(b => b.userId === user.id)
        if (userBots.length >= quota.limits.bots) {
            throw new Error(`Limite de bots atteinte (${quota.limits.bots} maximum)`)
        }

        const newBot: MockBot = {
            id: generateId('bot'),
            userId: user.id,
            name: data.name,
            description: data.description || null,
            status: 'inactive',
            settings: {
                model: 'gpt-4o',
                temperature: 0.7,
                maxTokens: 2000,
                systemPrompt: 'Tu es un assistant professionnel.',
                openaiApiKey: null,
            },
            profile: {
                primaryColor: '#0058be',
                avatar: '🤖',
                welcomeMessage: 'Bonjour ! Comment puis-je vous aider ?',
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

        botsData.push(newBot)
        return newBot
    },

    // Mettre à jour un bot
    updateBot: async (token: string, botId: string, data: UpdateBotDto): Promise<MockBot> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const botIndex = botsData.findIndex(b => b.id === botId && b.userId === user.id)
        if (botIndex === -1) {
            throw new Error('Bot non trouvé')
        }

        botsData[botIndex] = {
            ...botsData[botIndex],
            ...data,
            settings: { ...botsData[botIndex].settings, ...data.settings },
            profile: { ...botsData[botIndex].profile, ...data.profile },
            updatedAt: new Date().toISOString(),
        }

        return botsData[botIndex]
    },

    // Supprimer un bot (soft delete)
    deleteBot: async (token: string, botId: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const botIndex = botsData.findIndex(b => b.id === botId && b.userId === user.id)
        if (botIndex === -1) {
            throw new Error('Bot non trouvé')
        }

        botsData.splice(botIndex, 1)
    },

    // Dupliquer un bot
    duplicateBot: async (token: string, botId: string): Promise<MockBot> => {
        await new Promise(resolve => setTimeout(resolve, 500))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const original = await mockBotsApi.getBotById(token, botId)

        const newBot: MockBot = {
            ...original,
            id: generateId('bot'),
            name: `${original.name} (copie)`,
            stats: {
                conversationsCount: 0,
                leadsCount: 0,
                tokensUsedThisMonth: 0,
            },
            createdAt: new Date().toISOString(),
            updatedAt: new Date().toISOString(),
        }

        botsData.push(newBot)
        return newBot
    },
}
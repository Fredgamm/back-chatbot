import { mockUsageLogs, mockAnalyticsOverview, type MockAnalyticsOverview } from './data/fixtures'
import { mockAuth } from './auth.mock'
import { mockConversationsApi } from './conversations.mock'
import { mockLeadsApi } from './leads.mock'
import { mockBotsApi } from './bots.mock'

export interface DailyStats {
    date: string
    conversations: number
    messages: number
    tokens: number
    leads: number
}

export interface IntentStats {
    intent: string
    count: number
    percentage: number
}

export interface TimeSeriesData {
    labels: string[]
    datasets: {
        label: string
        data: number[]
    }[]
}

// Stockage des logs
const usageLogsData = [...mockUsageLogs]

const generateId = (prefix: string) => `${prefix}_${Date.now()}_${Math.random().toString(36).substring(7)}`

export const mockAnalyticsApi = {
    // Vue d'ensemble des analytics
    getOverview: async (token: string, botId?: string): Promise<MockAnalyticsOverview> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        // Récupérer les leads et conversations pour le calcul
        const leads = await mockLeadsApi.getLeads(token, botId)
        const conversations = await mockConversationsApi.getConversations(token, botId)

        // Calculer les totaux
        const totalLeads = leads.length
        const totalConversations = conversations.length
        const convertedLeads = leads.filter(l => l.status === 'converted').length
        const conversionRate = totalLeads > 0 ? (convertedLeads / totalLeads) * 100 : 0

        // Compter les intents depuis les conversations
        const intentsMap: Record<string, number> = {}
        conversations.forEach(conv => {
            conv.messages.forEach(msg => {
                if (msg.metadata?.intent) {
                    intentsMap[msg.metadata.intent] = (intentsMap[msg.metadata.intent] || 0) + 1
                }
            })
        })

        const topIntents = Object.entries(intentsMap)
            .map(([intent, count]) => ({ intent, count }))
            .sort((a, b) => b.count - a.count)
            .slice(0, 5)

        // Calculer les tokens totaux
        const userLogs = usageLogsData.filter(l => l.userId === user.id)
        const totalTokens = userLogs.reduce((sum, l) => sum + l.tokensUsed, 0)

        // Si l'utilisateur a des données spécifiques dans mockAnalyticsOverview
        if (mockAnalyticsOverview[user.id] && !botId) {
            return mockAnalyticsOverview[user.id]
        }

        return {
            totalConversations,
            totalLeads,
            totalTokensUsed: totalTokens,
            averageResponseTime: 1.8,
            resolutionRate: conversionRate,
            topIntents,
        }
    },

    // Statistiques quotidiennes (30 derniers jours)
    getDailyStats: async (token: string, botId?: string, days: number = 30): Promise<DailyStats[]> => {
        await new Promise(resolve => setTimeout(resolve, 400))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const stats: DailyStats[] = []
        const now = new Date()

        for (let i = days - 1; i >= 0; i--) {
            const date = new Date(now)
            date.setDate(date.getDate() - i)
            const dateStr = date.toISOString().slice(0, 10)

            // Chercher les logs pour cette date
            const dayLogs = usageLogsData.filter(l =>
                l.userId === user.id &&
                l.date === dateStr &&
                (!botId || l.botId === botId)
            )

            // Récupérer les leads du jour depuis l'API leads
            const leads = await mockLeadsApi.getLeads(token, botId)
            const dayLeads = leads.filter(l => l.createdAt.startsWith(dateStr))

            stats.push({
                date: dateStr,
                conversations: dayLogs.reduce((sum, l) => sum + l.conversationsCount, 0),
                messages: dayLogs.reduce((sum, l) => sum + l.messagesCount, 0),
                tokens: dayLogs.reduce((sum, l) => sum + l.tokensUsed, 0),
                leads: dayLeads.length,
            })
        }

        return stats
    },

    // Top intents
    getTopIntents: async (token: string, botId?: string, limit: number = 10): Promise<IntentStats[]> => {
        await new Promise(resolve => setTimeout(resolve, 250))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const conversations = await mockConversationsApi.getConversations(token, botId)
        const intentsMap: Record<string, number> = {}
        let total = 0

        conversations.forEach(conv => {
            conv.messages.forEach(msg => {
                if (msg.metadata?.intent) {
                    intentsMap[msg.metadata.intent] = (intentsMap[msg.metadata.intent] || 0) + 1
                    total++
                }
            })
        })

        return Object.entries(intentsMap)
            .map(([intent, count]) => ({
                intent,
                count,
                percentage: (count / total) * 100,
            }))
            .sort((a, b) => b.count - a.count)
            .slice(0, limit)
    },

    // Données pour les graphiques temporels
    getTimeSeriesData: async (
        token: string,
        metric: 'conversations' | 'leads' | 'tokens',
        botId?: string,
        days: number = 30
    ): Promise<TimeSeriesData> => {
        const dailyStats = await mockAnalyticsApi.getDailyStats(token, botId, days)

        const labels = dailyStats.map(s => {
            const date = new Date(s.date)
            return date.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' })
        })

        const data = dailyStats.map(s => {
            switch (metric) {
                case 'conversations': return s.conversations
                case 'leads': return s.leads
                case 'tokens': return s.tokens
            }
        })

        const metricNames = {
            conversations: 'Conversations',
            leads: 'Leads',
            tokens: 'Tokens IA',
        }

        return {
            labels,
            datasets: [
                {
                    label: metricNames[metric],
                    data,
                },
            ],
        }
    },

    // Taux de résolution par bot
    getResolutionRates: async (token: string): Promise<{ botId: string; botName: string; rate: number }[]> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const conversations = await mockConversationsApi.getConversations(token)
        const leads = await mockLeadsApi.getLeads(token)

        // Grouper par bot
        const botConversations: Record<string, number> = {}
        const botResolved: Record<string, number> = {}
        const botNames: Record<string, string> = {}

        conversations.forEach(conv => {
            botConversations[conv.botId] = (botConversations[conv.botId] || 0) + 1
            if (conv.status === 'resolved' || conv.status === 'closed') {
                botResolved[conv.botId] = (botResolved[conv.botId] || 0) + 1
            }
        })

        leads.forEach(lead => {
            if (lead.status === 'converted') {
                botResolved[lead.botId] = (botResolved[lead.botId] || 0) + 1
            }
        })

        // Récupérer les noms des bots (simplifié)
        const bots = await mockBotsApi.getBots(token)
        bots.forEach(bot => {
            botNames[bot.id] = bot.name
        })

        return Object.keys(botConversations).map(botId => ({
            botId,
            botName: botNames[botId] || botId,
            rate: (botResolved[botId] || 0) / (botConversations[botId] || 1) * 100,
        }))
    },

    // Enregistrer un log d'usage
    logUsage: async (token: string, data: {
        botId: string
        tokensUsed: number
        conversationsCount?: number
        messagesCount?: number
    }): Promise<void> => {
        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const today = new Date().toISOString().slice(0, 10)
        const existingIndex = usageLogsData.findIndex(l =>
            l.userId === user.id &&
            l.botId === data.botId &&
            l.date === today
        )

        if (existingIndex !== -1) {
            usageLogsData[existingIndex] = {
                ...usageLogsData[existingIndex],
                tokensUsed: usageLogsData[existingIndex].tokensUsed + data.tokensUsed,
                conversationsCount: usageLogsData[existingIndex].conversationsCount + (data.conversationsCount || 0),
                messagesCount: usageLogsData[existingIndex].messagesCount + (data.messagesCount || 0),
            }
        } else {
            usageLogsData.push({
                id: generateId('usage'),
                userId: user.id,
                botId: data.botId,
                date: today,
                tokensUsed: data.tokensUsed,
                conversationsCount: data.conversationsCount || 0,
                messagesCount: data.messagesCount || 0,
            })
        }
    },
}
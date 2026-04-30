import { mockLeads, type MockLead } from './data/fixtures'
import { mockAuth } from './auth.mock'

export interface CreateLeadDto {
    botId: string
    fields: Record<string, string>
    source: 'conversation' | 'widget_form' | 'api'
    conversationId?: string
    notes?: string
}

export interface UpdateLeadDto {
    status?: 'new' | 'contacted' | 'qualified' | 'lost' | 'converted'
    notes?: string
    fields?: Record<string, string>
}

// Stockage des leads
const leadsData = [...mockLeads]

const generateId = (prefix: string) => `${prefix}_${Date.now()}_${Math.random().toString(36).substring(7)}`

export const mockLeadsApi = {
    // Récupérer tous les leads du tenant
    getLeads: async (token: string, botId?: string, status?: string): Promise<MockLead[]> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        let result = leadsData.filter(lead => lead.userId === user.id)

        if (botId) {
            result = result.filter(lead => lead.botId === botId)
        }

        if (status) {
            result = result.filter(lead => lead.status === status)
        }

        return result.sort((a, b) => new Date(b.createdAt).getTime() - new Date(a.createdAt).getTime())
    },

    // Récupérer un lead par ID
    getLeadById: async (token: string, leadId: string): Promise<MockLead> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const lead = leadsData.find(l => l.id === leadId && l.userId === user.id)
        if (!lead) {
            throw new Error('Lead non trouvé')
        }

        return lead
    },

    // Créer un lead
    createLead: async (token: string, data: CreateLeadDto): Promise<MockLead> => {
        await new Promise(resolve => setTimeout(resolve, 400))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const newLead: MockLead = {
            id: generateId('lead'),
            botId: data.botId,
            userId: user.id,
            conversationId: data.conversationId || null,
            fields: data.fields,
            source: data.source,
            status: 'new',
            notes: data.notes,
            createdAt: new Date().toISOString(),
        }

        leadsData.push(newLead)

        // Simuler l'envoi d'email (notification)
        console.log(`[MOCK] Email envoyé pour nouveau lead: ${JSON.stringify(newLead.fields)}`)

        return newLead
    },

    // Mettre à jour un lead
    updateLead: async (token: string, leadId: string, data: UpdateLeadDto): Promise<MockLead> => {
        await new Promise(resolve => setTimeout(resolve, 250))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const leadIndex = leadsData.findIndex(l => l.id === leadId && l.userId === user.id)
        if (leadIndex === -1) {
            throw new Error('Lead non trouvé')
        }

        leadsData[leadIndex] = {
            ...leadsData[leadIndex],
            ...data,
            fields: { ...leadsData[leadIndex].fields, ...data.fields },
        }

        return leadsData[leadIndex]
    },

    // Exporter les leads au format CSV
    exportLeads: async (token: string, botId?: string): Promise<string> => {
        await new Promise(resolve => setTimeout(resolve, 500))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        let leads = leadsData.filter(l => l.userId === user.id)
        if (botId) {
            leads = leads.filter(l => l.botId === botId)
        }

        // Construire le CSV
        const headers = ['ID', 'Date', 'Prénom', 'Nom', 'Email', 'Téléphone', 'Status', 'Source']
        const rows = leads.map(lead => [
            lead.id,
            lead.createdAt,
            lead.fields.firstName || '',
            lead.fields.lastName || '',
            lead.fields.email || '',
            lead.fields.phone || '',
            lead.status,
            lead.source,
        ])

        const csvContent = [headers, ...rows].map(row => row.join(',')).join('\n')
        return csvContent
    },

    // Statistiques des leads
    getLeadStats: async (token: string, botId?: string): Promise<{
        total: number
        byStatus: Record<string, number>
        bySource: Record<string, number>
        conversionRate: number
    }> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        let leads = leadsData.filter(l => l.userId === user.id)
        if (botId) {
            leads = leads.filter(l => l.botId === botId)
        }

        const byStatus: Record<string, number> = {}
        const bySource: Record<string, number> = {}

        leads.forEach(lead => {
            byStatus[lead.status] = (byStatus[lead.status] || 0) + 1
            bySource[lead.source] = (bySource[lead.source] || 0) + 1
        })

        const converted = byStatus['converted'] || 0
        const conversionRate = leads.length > 0 ? (converted / leads.length) * 100 : 0

        return {
            total: leads.length,
            byStatus,
            bySource,
            conversionRate,
        }
    },
}
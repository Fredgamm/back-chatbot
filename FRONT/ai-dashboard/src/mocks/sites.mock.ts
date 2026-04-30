import { mockSites, type MockSite } from './data/fixtures'
import { type MockBot } from './data/fixtures'
import { mockAuth } from './auth.mock'

export interface CreateSiteDto {
    url: string
    name: string
    botId: string
}

export interface UpdateSiteDto {
    url?: string
    name?: string
    status?: 'active' | 'inactive' | 'pending'
}

// Stockage des sites modifiés
const sitesData = [...mockSites]

const generateId = (prefix: string) => `${prefix}_${Date.now()}_${Math.random().toString(36).substring(7)}`

export const mockSitesApi = {
    // Récupérer tous les sites du tenant
    getSites: async (token: string): Promise<MockSite[]> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        return sitesData.filter(site => site.userId === user.id)
    },

    // Récupérer les sites d'un bot spécifique
    getSitesByBotId: async (token: string, botId: string): Promise<MockSite[]> => {
        await new Promise(resolve => setTimeout(resolve, 250))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        return sitesData.filter(site => site.userId === user.id && site.botId === botId)
    },

    // Récupérer un site par ID
    getSiteById: async (token: string, siteId: string): Promise<MockSite> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const site = sitesData.find(s => s.id === siteId && s.userId === user.id)
        if (!site) {
            throw new Error('Site non trouvé')
        }

        return site
    },

    // Créer un nouveau site
    createSite: async (token: string, data: CreateSiteDto): Promise<MockSite> => {
        await new Promise(resolve => setTimeout(resolve, 500))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        // Vérifier le quota de sites
        const quota = await mockAuth.getQuota(user.id)
        const userSites = sitesData.filter(s => s.userId === user.id)
        if (userSites.length >= quota.limits.sites) {
            throw new Error(`Limite de sites atteinte (${quota.limits.sites} maximum)`)
        }

        const newSite: MockSite = {
            id: generateId('site'),
            userId: user.id,
            botId: data.botId,
            url: data.url,
            name: data.name,
            apiKey: `wp_${Math.random().toString(36).substring(7)}`,
            apiSecret: `sec_${Math.random().toString(36).substring(7)}`,
            status: 'pending',
            lastSyncAt: null,
            syncStatus: 'pending',
            pagesCount: 0,
            createdAt: new Date().toISOString(),
        }

        sitesData.push(newSite)
        return newSite
    },

    // Mettre à jour un site
    updateSite: async (token: string, siteId: string, data: UpdateSiteDto): Promise<MockSite> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const siteIndex = sitesData.findIndex(s => s.id === siteId && s.userId === user.id)
        if (siteIndex === -1) {
            throw new Error('Site non trouvé')
        }

        sitesData[siteIndex] = {
            ...sitesData[siteIndex],
            ...data,
        }

        return sitesData[siteIndex]
    },

    // Supprimer un site
    deleteSite: async (token: string, siteId: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const siteIndex = sitesData.findIndex(s => s.id === siteId && s.userId === user.id)
        if (siteIndex === -1) {
            throw new Error('Site non trouvé')
        }

        sitesData.splice(siteIndex, 1)
    },

    // Synchroniser un site WordPress
    syncSite: async (token: string, siteId: string): Promise<{ status: string; pagesSynced: number }> => {
        await new Promise(resolve => setTimeout(resolve, 2000))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const siteIndex = sitesData.findIndex(s => s.id === siteId && s.userId === user.id)
        if (siteIndex === -1) {
            throw new Error('Site non trouvé')
        }

        // Simuler la synchronisation
        const newPagesCount = Math.floor(Math.random() * 100) + 10

        sitesData[siteIndex] = {
            ...sitesData[siteIndex],
            lastSyncAt: new Date().toISOString(),
            syncStatus: 'synced',
            pagesCount: newPagesCount,
            status: 'active',
        }

        return {
            status: 'success',
            pagesSynced: newPagesCount,
        }
    },

    // Régénérer la clé API
    regenerateApiKey: async (token: string, siteId: string): Promise<{ apiKey: string; apiSecret: string }> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const siteIndex = sitesData.findIndex(s => s.id === siteId && s.userId === user.id)
        if (siteIndex === -1) {
            throw new Error('Site non trouvé')
        }

        const newApiKey = `wp_${Math.random().toString(36).substring(7)}`
        const newApiSecret = `sec_${Math.random().toString(36).substring(7)}`

        sitesData[siteIndex] = {
            ...sitesData[siteIndex],
            apiKey: newApiKey,
            apiSecret: newApiSecret,
        }

        return {
            apiKey: newApiKey,
            apiSecret: newApiSecret,
        }
    },

    // Générer le snippet d'installation
    generateWidgetSnippet: (site: MockSite, bot: MockBot): string => {
        return `<script src="https://widget.botintel.ai/widget.js" 
        data-bot="${bot.id}" 
        data-key="${site.apiKey}"
        data-position="${bot.profile.position}"
        data-theme="${bot.profile.primaryColor}">
</script>`
    },
}
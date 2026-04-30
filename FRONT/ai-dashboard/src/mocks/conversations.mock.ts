import { mockConversations, type MockConversation, type MockMessage, type MockBot } from './data/fixtures'
import { mockAuth } from './auth.mock'
import { mockKnowledgeApi } from './knowledge.mock'

export interface SendMessageDto {
    content: string
}

// Stockage des conversations
const conversationsData = [...mockConversations]

const generateId = (prefix: string) => `${prefix}_${Date.now()}_${Math.random().toString(36).substring(7)}`

// Simulation de réponse IA
const simulateAIResponse = async (token: string, bot: MockBot, userMessage: string): Promise<string> => {
    await new Promise(resolve => setTimeout(resolve, 800))

    const lowerMessage = userMessage.toLowerCase()

    // Simulation de détection d'intention
    if (lowerMessage.includes('bonjour') || lowerMessage.includes('hello') || lowerMessage.includes('salut')) {
        return "Bonjour ! Comment puis-je vous aider aujourd'hui ?"
    }

    if (lowerMessage.includes('prix') || lowerMessage.includes('tarif') || lowerMessage.includes('coût')) {
        return "Nous avons plusieurs offres : Starter à 29€/mois, Pro à 79€/mois, et Business à 199€/mois. Voulez-vous plus de détails ?"
    }

    if (lowerMessage.includes('lead') || lowerMessage.includes('contact') || lowerMessage.includes('commercial')) {
        return "Je vais capturer votre demande. Un commercial vous contactera dans les 24 heures. Pouvez-vous me donner votre email ?"
    }

    if (lowerMessage.includes('configuration') || lowerMessage.includes('paramètre')) {
        return "Pour configurer votre bot, rendez-vous dans l'onglet 'Paramètres' de votre dashboard. Vous pouvez y modifier le prompt, la température et le modèle d'IA."
    }

    if (lowerMessage.includes('document') || lowerMessage.includes('knowledge') || lowerMessage.includes('base')) {
        return "Vous pouvez ajouter des documents à la base de connaissance dans l'onglet 'Knowledge'. Les formats supportés sont PDF, TXT, et DOCX."
    }

    if (lowerMessage.includes('aide') || lowerMessage.includes('help')) {
        return "Je peux vous aider avec : la configuration des bots, l'ajout de documents, la gestion des leads, ou les questions sur les tarifs. De quoi avez-vous besoin ?"
    }

    // Recherche dans la base de connaissance
    const searchResults = await mockKnowledgeApi.searchKnowledge(token, bot.id, userMessage)
    if (searchResults.length > 0) {
        return `D'après ma base de connaissance : ${searchResults[0].content.substring(0, 200)}...`
    }

    return "Merci pour votre message. Je vais analyser votre demande et vous répondre dans les plus brefs délais."
}

export const mockConversationsApi = {
    // Récupérer toutes les conversations du tenant
    getConversations: async (token: string, botId?: string, status?: string): Promise<MockConversation[]> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        let result = conversationsData.filter(conv => conv.userId === user.id)

        if (botId) {
            result = result.filter(conv => conv.botId === botId)
        }

        if (status) {
            result = result.filter(conv => conv.status === status)
        }

        return result.sort((a, b) => new Date(b.createdAt).getTime() - new Date(a.createdAt).getTime())
    },

    // Récupérer une conversation par ID
    getConversationById: async (token: string, conversationId: string): Promise<MockConversation> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const conversation = conversationsData.find(c => c.id === conversationId && c.userId === user.id)
        if (!conversation) {
            throw new Error('Conversation non trouvée')
        }

        return conversation
    },

    // Créer une nouvelle conversation
    createConversation: async (token: string, botId: string): Promise<MockConversation> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const newConversation: MockConversation = {
            id: generateId('conv'),
            botId,
            userId: user.id,
            visitId: generateId('visit'),
            status: 'active',
            leadId: null,
            messages: [],
            metadata: {},
            createdAt: new Date().toISOString(),
            updatedAt: new Date().toISOString(),
        }

        conversationsData.push(newConversation)
        return newConversation
    },

    // Envoyer un message
    sendMessage: async (token: string, conversationId: string, data: SendMessageDto): Promise<MockMessage> => {
        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const conversationIndex = conversationsData.findIndex(c => c.id === conversationId && c.userId === user.id)
        if (conversationIndex === -1) {
            throw new Error('Conversation non trouvée')
        }

        // Ajouter le message utilisateur
        const userMessage: MockMessage = {
            id: generateId('msg'),
            role: 'user',
            content: data.content,
            createdAt: new Date().toISOString(),
        }

        conversationsData[conversationIndex].messages.push(userMessage)

        // Simuler la réponse IA
        // Dans un vrai backend, on récupérerait le bot et son contexte
        const bot = { id: conversationsData[conversationIndex].botId, settings: {} } as MockBot
        const aiResponseContent = await simulateAIResponse(token, bot, data.content)

        const assistantMessage: MockMessage = {
            id: generateId('msg'),
            role: 'assistant',
            content: aiResponseContent,
            tokensUsed: Math.floor(Math.random() * 100) + 20,
            metadata: {
                intent: 'general',
                confidence: 0.85,
            },
            createdAt: new Date().toISOString(),
        }

        conversationsData[conversationIndex].messages.push(assistantMessage)
        conversationsData[conversationIndex].updatedAt = new Date().toISOString()

        return assistantMessage
    },

    // Fermer une conversation
    closeConversation: async (token: string, conversationId: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const conversationIndex = conversationsData.findIndex(c => c.id === conversationId && c.userId === user.id)
        if (conversationIndex === -1) {
            throw new Error('Conversation non trouvée')
        }

        conversationsData[conversationIndex] = {
            ...conversationsData[conversationIndex],
            status: 'closed',
            updatedAt: new Date().toISOString(),
        }
    },

    // Obtenir l'historique des messages
    getMessages: async (token: string, conversationId: string): Promise<MockMessage[]> => {
        await new Promise(resolve => setTimeout(resolve, 150))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const conversation = conversationsData.find(c => c.id === conversationId && c.userId === user.id)
        if (!conversation) {
            throw new Error('Conversation non trouvée')
        }

        return conversation.messages
    },
}
// Données de test pour les mocks
// Toutes ces données sont isolées par tenant (user_id)

export interface MockUser {
    id: string
    email: string
    password: string
    name: string
    company: string
    plan: 'starter' | 'pro' | 'business'
    createdAt: string
}

export interface MockBot {
    id: string
    userId: string
    name: string
    description: string | null
    status: 'active' | 'inactive' | 'training'
    settings: {
        model: string
        temperature: number
        maxTokens: number
        systemPrompt: string
        openaiApiKey: string | null // Chiffré en réel, mock en clair
    }
    profile: {
        primaryColor: string
        avatar: string
        welcomeMessage: string
        position: 'bottom-right' | 'bottom-left' | 'top-right' | 'top-left'
    }
    stats: {
        conversationsCount: number
        leadsCount: number
        tokensUsedThisMonth: number
    }
    createdAt: string
    updatedAt: string
}

export interface MockSite {
    id: string
    userId: string
    botId: string
    url: string
    name: string
    apiKey: string
    apiSecret: string
    status: 'active' | 'inactive' | 'pending'
    lastSyncAt: string | null
    syncStatus: 'synced' | 'pending' | 'failed'
    pagesCount: number
    createdAt: string
}

export interface MockKnowledgeDocument {
    id: string
    botId: string
    userId: string
    title: string
    type: 'pdf' | 'html' | 'txt' | 'docx'
    source: 'upload' | 'crawl' | 'api'
    status: 'pending' | 'processing' | 'processed' | 'failed'
    chunksCount: number
    size: number
    createdAt: string
}

export interface MockKnowledgeChunk {
    id: string
    documentId: string
    botId: string
    content: string
    embedding: number[] // Vector array (mock)
    metadata: Record<string, any>
    chunkIndex: number
}

export interface MockConversation {
    id: string
    botId: string
    userId: string
    visitId: string
    status: 'active' | 'resolved' | 'closed' | 'escalated'
    leadId: string | null
    messages: MockMessage[]
    metadata: {
        userAgent?: string
        ipAddress?: string
        referrer?: string
    }
    createdAt: string
    updatedAt: string
}

export interface MockMessage {
    id: string
    role: 'user' | 'assistant' | 'system'
    content: string
    tokensUsed?: number
    metadata?: {
        intent?: string
        confidence?: number
        sources?: string[]
    }
    createdAt: string
}

export interface MockLead {
    id: string
    botId: string
    userId: string
    conversationId: string | null
    fields: Record<string, string>
    source: 'conversation' | 'widget_form' | 'api'
    status: 'new' | 'contacted' | 'qualified' | 'lost' | 'converted'
    notes?: string
    createdAt: string
}

export interface MockPlan {
    id: string
    name: string
    price: number
    interval: 'month' | 'year'
    limits: {
        bots: number
        sites: number
        conversationsPerMonth: number
        tokensPerMonth: number
        documents: number
    }
    features: string[]
}

export interface MockSubscription {
    id: string
    userId: string
    planId: string
    status: 'active' | 'canceled' | 'past_due' | 'trialing'
    stripeSubscriptionId: string | null
    currentPeriodStart: string
    currentPeriodEnd: string
    cancelAtPeriodEnd: boolean
}

export interface MockUsageLog {
    id: string
    userId: string
    botId: string
    date: string
    tokensUsed: number
    conversationsCount: number
    messagesCount: number
}

export interface MockAnalyticsOverview {
    totalConversations: number
    totalLeads: number
    totalTokensUsed: number
    averageResponseTime: number
    resolutionRate: number
    topIntents: Array<{ intent: string; count: number }>
}

// ============= DONNÉES DE TEST =============

export const mockUsers: MockUser[] = [
    {
        id: 'user_1',
        email: 'demo@botintel.com',
        password: 'password123',
        name: 'John Doe',
        company: 'TechCorp',
        plan: 'pro',
        createdAt: '2025-01-15T10:00:00Z',
    },
    {
        id: 'user_2',
        email: 'starter@example.com',
        password: 'starter123',
        name: 'Jane Smith',
        company: 'StartupInc',
        plan: 'starter',
        createdAt: '2025-02-20T14:30:00Z',
    },
    {
        id: 'user_3',
        email: 'business@bigcorp.com',
        password: 'business123',
        name: 'Bob Johnson',
        company: 'BigCorp',
        plan: 'business',
        createdAt: '2025-03-01T09:00:00Z',
    },
]

export const mockBots: MockBot[] = [
    {
        id: 'bot_1',
        userId: 'user_1',
        name: 'Support Assistant',
        description: "Bot d'assistance technique pour support client",
        status: 'active',
        settings: {
            model: 'gpt-4o',
            temperature: 0.7,
            maxTokens: 2000,
            systemPrompt: 'Tu es un assistant technique expert. Tu réponds de manière précise et professionnelle.',
            openaiApiKey: null, // Utilise la clé globale
        },
        profile: {
            primaryColor: '#0058be',
            avatar: '🤖',
            welcomeMessage: 'Bonjour ! Comment puis-je vous aider avec nos produits ?',
            position: 'bottom-right',
        },
        stats: {
            conversationsCount: 1284,
            leadsCount: 342,
            tokensUsedThisMonth: 450000,
        },
        createdAt: '2025-01-15T10:30:00Z',
        updatedAt: '2025-04-10T14:20:00Z',
    },
    {
        id: 'bot_2',
        userId: 'user_1',
        name: 'Sales Bot',
        description: 'Bot commercial pour générer des leads',
        status: 'active',
        settings: {
            model: 'gpt-4o',
            temperature: 0.8,
            maxTokens: 1500,
            systemPrompt: "Tu es un commercial expert. Tu aides les clients à découvrir nos produits et services.",
            openaiApiKey: 'sk-proj-mock-key-12345', // Clé personnalisée
        },
        profile: {
            primaryColor: '#10b981',
            avatar: '💰',
            welcomeMessage: 'Bonjour ! Intéressé par nos solutions ? Je peux vous aider !',
            position: 'bottom-left',
        },
        stats: {
            conversationsCount: 856,
            leadsCount: 423,
            tokensUsedThisMonth: 320000,
        },
        createdAt: '2025-02-01T09:15:00Z',
        updatedAt: '2025-04-12T11:30:00Z',
    },
    {
        id: 'bot_3',
        userId: 'user_2',
        name: 'FAQ Bot',
        description: 'Bot FAQ simple pour réponses rapides',
        status: 'active',
        settings: {
            model: 'gpt-3.5-turbo',
            temperature: 0.5,
            maxTokens: 1000,
            systemPrompt: 'Tu réponds aux questions fréquentes de manière concise et utile.',
            openaiApiKey: null,
        },
        profile: {
            primaryColor: '#6366f1',
            avatar: '❓',
            welcomeMessage: 'Des questions ? Je suis là pour vous aider !',
            position: 'bottom-right',
        },
        stats: {
            conversationsCount: 342,
            leadsCount: 56,
            tokensUsedThisMonth: 98000,
        },
        createdAt: '2025-02-20T11:00:00Z',
        updatedAt: '2025-03-15T16:45:00Z',
    },
    {
        id: 'bot_4',
        userId: 'user_3',
        name: 'Enterprise Assistant',
        description: 'Bot pour support entreprise',
        status: 'active',
        settings: {
            model: 'gpt-4o',
            temperature: 0.6,
            maxTokens: 4000,
            systemPrompt: "Tu es un assistant d'entreprise haut de gamme. Tu gères des requêtes complexes.",
            openaiApiKey: 'sk-proj-enterprise-key',
        },
        profile: {
            primaryColor: '#8b5cf6',
            avatar: '🏢',
            welcomeMessage: 'Bonjour ! Comment puis-je vous aider aujourd\'hui ?',
            position: 'bottom-right',
        },
        stats: {
            conversationsCount: 2341,
            leadsCount: 892,
            tokensUsedThisMonth: 1250000,
        },
        createdAt: '2025-03-01T08:00:00Z',
        updatedAt: '2025-04-14T10:00:00Z',
    },
]

export const mockSites: MockSite[] = [
    {
        id: 'site_1',
        userId: 'user_1',
        botId: 'bot_1',
        url: 'https://techcorp.com',
        name: 'TechCorp Website',
        apiKey: 'wp_techcorp_12345',
        apiSecret: 'sec_techcorp_67890',
        status: 'active',
        lastSyncAt: '2025-04-15T08:00:00Z',
        syncStatus: 'synced',
        pagesCount: 45,
        createdAt: '2025-01-15T11:00:00Z',
    },
    {
        id: 'site_2',
        userId: 'user_1',
        botId: 'bot_2',
        url: 'https://shop.techcorp.com',
        name: 'TechCorp Shop',
        apiKey: 'wp_shop_54321',
        apiSecret: 'sec_shop_09876',
        status: 'active',
        lastSyncAt: '2025-04-14T16:30:00Z',
        syncStatus: 'synced',
        pagesCount: 23,
        createdAt: '2025-02-01T10:30:00Z',
    },
    {
        id: 'site_3',
        userId: 'user_2',
        botId: 'bot_3',
        url: 'https://startupinc.com',
        name: 'Startup Inc Site',
        apiKey: 'wp_startup_11111',
        apiSecret: 'sec_startup_22222',
        status: 'pending',
        lastSyncAt: null,
        syncStatus: 'pending',
        pagesCount: 0,
        createdAt: '2025-02-20T12:00:00Z',
    },
    {
        id: 'site_4',
        userId: 'user_3',
        botId: 'bot_4',
        url: 'https://bigcorp.com',
        name: 'BigCorp Main Site',
        apiKey: 'wp_bigcorp_33333',
        apiSecret: 'sec_bigcorp_44444',
        status: 'active',
        lastSyncAt: '2025-04-16T09:00:00Z',
        syncStatus: 'synced',
        pagesCount: 120,
        createdAt: '2025-03-01T09:30:00Z',
    },
]

export const mockKnowledgeDocuments: MockKnowledgeDocument[] = [
    {
        id: 'doc_1',
        botId: 'bot_1',
        userId: 'user_1',
        title: 'Guide de configuration.pdf',
        type: 'pdf',
        source: 'upload',
        status: 'processed',
        chunksCount: 25,
        size: 1024000,
        createdAt: '2025-03-10T14:20:00Z',
    },
    {
        id: 'doc_2',
        botId: 'bot_1',
        userId: 'user_1',
        title: 'FAQ Support Technique',
        type: 'html',
        source: 'crawl',
        status: 'processing',
        chunksCount: 12,
        size: 512000,
        createdAt: '2025-04-01T09:45:00Z',
    },
    {
        id: 'doc_3',
        botId: 'bot_2',
        userId: 'user_1',
        title: 'Catalogue Produits 2025',
        type: 'pdf',
        source: 'upload',
        status: 'processed',
        chunksCount: 48,
        size: 5120000,
        createdAt: '2025-03-15T11:30:00Z',
    },
    {
        id: 'doc_4',
        botId: 'bot_3',
        userId: 'user_2',
        title: 'FAQ Générale',
        type: 'txt',
        source: 'upload',
        status: 'processed',
        chunksCount: 8,
        size: 128000,
        createdAt: '2025-02-25T16:00:00Z',
    },
]

export const mockConversations: MockConversation[] = [
    {
        id: 'conv_1',
        botId: 'bot_1',
        userId: 'user_1',
        visitId: 'visit_abc123',
        status: 'active',
        leadId: null,
        messages: [
            {
                id: 'msg_1',
                role: 'user',
                content: 'Bonjour, comment configurer mon bot ?',
                createdAt: '2025-04-16T10:30:00Z',
            },
            {
                id: 'msg_2',
                role: 'assistant',
                content: "Bonjour ! Pour configurer votre bot, rendez-vous dans l'onglet 'Paramètres' de votre dashboard. Vous pourrez y modifier le prompt système, la température et les modèles d'IA.",
                tokensUsed: 45,
                metadata: { intent: 'configuration', confidence: 0.95 },
                createdAt: '2025-04-16T10:30:05Z',
            },
            {
                id: 'msg_3',
                role: 'user',
                content: 'Merci ! Et pour ajouter des documents ?',
                createdAt: '2025-04-16T10:31:00Z',
            },
            {
                id: 'msg_4',
                role: 'assistant',
                content: "Pour ajouter des documents à la base de connaissance, allez dans l'onglet 'Knowledge'. Vous pouvez y uploader des PDF, TXT ou DOCX.",
                tokensUsed: 32,
                metadata: { intent: 'knowledge', confidence: 0.92 },
                createdAt: '2025-04-16T10:31:08Z',
            },
        ],
        metadata: {
            userAgent: 'Mozilla/5.0...',
            referrer: 'https://techcorp.com/support',
        },
        createdAt: '2025-04-16T10:30:00Z',
        updatedAt: '2025-04-16T10:35:00Z',
    },
    {
        id: 'conv_2',
        botId: 'bot_1',
        userId: 'user_1',
        visitId: 'visit_def456',
        status: 'resolved',
        leadId: 'lead_1',
        messages: [
            {
                id: 'msg_5',
                role: 'user',
                content: 'Je veux acheter votre offre Pro',
                createdAt: '2025-04-15T15:20:00Z',
            },
            {
                id: 'msg_6',
                role: 'assistant',
                content: "Super ! L'offre Pro est à 79€/mois. Elle inclut 3 bots, 5 sites et 2000 conversations par mois. Je peux vous mettre en relation avec un commercial pour en discuter.",
                tokensUsed: 52,
                metadata: { intent: 'sales', confidence: 0.98 },
                createdAt: '2025-04-15T15:20:08Z',
            },
            {
                id: 'msg_7',
                role: 'user',
                content: 'Oui je veux être contacté',
                createdAt: '2025-04-15T15:21:00Z',
            },
            {
                id: 'msg_8',
                role: 'assistant',
                content: "Parfait ! J'ai capturé votre demande. Un commercial vous contactera dans les 24h.",
                tokensUsed: 18,
                createdAt: '2025-04-15T15:21:05Z',
            },
        ],
        metadata: {
            userAgent: 'Mozilla/5.0...',
        },
        createdAt: '2025-04-15T15:20:00Z',
        updatedAt: '2025-04-15T15:25:00Z',
    },
    {
        id: 'conv_3',
        botId: 'bot_2',
        userId: 'user_1',
        visitId: 'visit_ghi789',
        status: 'active',
        leadId: null,
        messages: [
            {
                id: 'msg_9',
                role: 'user',
                content: 'Quels sont vos tarifs ?',
                createdAt: '2025-04-16T09:00:00Z',
            },
            {
                id: 'msg_10',
                role: 'assistant',
                content: "Nous avons 3 offres : Starter à 29€/mois, Pro à 79€/mois, et Business à 199€/mois. Toutes les offres incluent une période d'essai de 14 jours.",
                tokensUsed: 48,
                metadata: { intent: 'pricing', confidence: 0.97 },
                createdAt: '2025-04-16T09:00:12Z',
            },
        ],
        metadata: {},
        createdAt: '2025-04-16T09:00:00Z',
        updatedAt: '2025-04-16T09:00:12Z',
    },
    {
        id: 'conv_4',
        botId: 'bot_3',
        userId: 'user_2',
        visitId: 'visit_jkl012',
        status: 'closed',
        leadId: null,
        messages: [
            {
                id: 'msg_11',
                role: 'user',
                content: 'Comment réinitialiser mon mot de passe ?',
                createdAt: '2025-04-14T14:00:00Z',
            },
            {
                id: 'msg_12',
                role: 'assistant',
                content: "Pour réinitialiser votre mot de passe, cliquez sur 'Mot de passe oublié' sur la page de connexion. Vous recevrez un email avec un lien de réinitialisation.",
                tokensUsed: 28,
                metadata: { intent: 'account', confidence: 0.99 },
                createdAt: '2025-04-14T14:00:10Z',
            },
        ],
        metadata: {},
        createdAt: '2025-04-14T14:00:00Z',
        updatedAt: '2025-04-14T14:01:00Z',
    },
]

export const mockLeads: MockLead[] = [
    {
        id: 'lead_1',
        botId: 'bot_1',
        userId: 'user_1',
        conversationId: 'conv_2',
        fields: {
            firstName: 'Jean',
            lastName: 'Martin',
            email: 'jean.martin@example.com',
            phone: '0612345678',
            company: 'Tech Solutions',
        },
        source: 'conversation',
        status: 'contacted',
        notes: 'Intéressé par offre Pro',
        createdAt: '2025-04-15T15:22:00Z',
    },
    {
        id: 'lead_2',
        botId: 'bot_2',
        userId: 'user_1',
        conversationId: null,
        fields: {
            firstName: 'Marie',
            lastName: 'Dubois',
            email: 'marie.dubois@example.com',
            phone: '0698765432',
            message: 'Je souhaite une démo',
        },
        source: 'widget_form',
        status: 'new',
        createdAt: '2025-04-16T09:15:00Z',
    },
    {
        id: 'lead_3',
        botId: 'bot_1',
        userId: 'user_1',
        conversationId: null,
        fields: {
            firstName: 'Pierre',
            lastName: 'Bernard',
            email: 'pierre.bernard@example.com',
            phone: '0678901234',
        },
        source: 'widget_form',
        status: 'qualified',
        notes: 'À rappeler pour offre Business',
        createdAt: '2025-04-14T11:30:00Z',
    },
    {
        id: 'lead_4',
        botId: 'bot_4',
        userId: 'user_3',
        conversationId: null,
        fields: {
            firstName: 'Sophie',
            lastName: 'Laurent',
            email: 'sophie.laurent@bigcorp.com',
            phone: '+33123456789',
            company: 'BigCorp',
        },
        source: 'api',
        status: 'converted',
        createdAt: '2025-04-10T08:00:00Z',
    },
]

export const mockPlans: MockPlan[] = [
    {
        id: 'plan_starter',
        name: 'Starter',
        price: 29,
        interval: 'month',
        limits: {
            bots: 1,
            sites: 1,
            conversationsPerMonth: 500,
            tokensPerMonth: 500000,
            documents: 10,
        },
        features: [
            '1 bot',
            '1 site WordPress',
            '500 conversations/mois',
            'Support email',
            'Base de connaissance jusqu\'à 10 documents',
        ],
    },
    {
        id: 'plan_pro',
        name: 'Pro',
        price: 79,
        interval: 'month',
        limits: {
            bots: 3,
            sites: 5,
            conversationsPerMonth: 2000,
            tokensPerMonth: 2000000,
            documents: 50,
        },
        features: [
            '3 bots',
            '5 sites',
            '2 000 conversations/mois',
            'Support prioritaire',
            'Base de connaissance jusqu\'à 50 documents',
            'Analytics avancés',
        ],
    },
    {
        id: 'plan_business',
        name: 'Business',
        price: 199,
        interval: 'month',
        limits: {
            bots: 10,
            sites: 20,
            conversationsPerMonth: 10000,
            tokensPerMonth: 10000000,
            documents: 200,
        },
        features: [
            '10 bots',
            '20 sites',
            '10 000 conversations/mois',
            'API dédiée',
            'Support 24/7',
            'Base de connaissance illimitée',
            'SLA personnalisé',
        ],
    },
]

export const mockSubscriptions: MockSubscription[] = [
    {
        id: 'sub_1',
        userId: 'user_1',
        planId: 'plan_pro',
        status: 'active',
        stripeSubscriptionId: 'sub_stripe_pro_123',
        currentPeriodStart: '2025-04-01T00:00:00Z',
        currentPeriodEnd: '2025-05-01T00:00:00Z',
        cancelAtPeriodEnd: false,
    },
    {
        id: 'sub_2',
        userId: 'user_2',
        planId: 'plan_starter',
        status: 'active',
        stripeSubscriptionId: 'sub_stripe_starter_456',
        currentPeriodStart: '2025-04-15T00:00:00Z',
        currentPeriodEnd: '2025-05-15T00:00:00Z',
        cancelAtPeriodEnd: false,
    },
    {
        id: 'sub_3',
        userId: 'user_3',
        planId: 'plan_business',
        status: 'active',
        stripeSubscriptionId: 'sub_stripe_business_789',
        currentPeriodStart: '2025-04-01T00:00:00Z',
        currentPeriodEnd: '2025-05-01T00:00:00Z',
        cancelAtPeriodEnd: false,
    },
]

export const mockUsageLogs: MockUsageLog[] = [
    {
        id: 'usage_1',
        userId: 'user_1',
        botId: 'bot_1',
        date: '2025-04-16',
        tokensUsed: 12500,
        conversationsCount: 45,
        messagesCount: 128,
    },
    {
        id: 'usage_2',
        userId: 'user_1',
        botId: 'bot_2',
        date: '2025-04-16',
        tokensUsed: 8900,
        conversationsCount: 32,
        messagesCount: 94,
    },
    {
        id: 'usage_3',
        userId: 'user_1',
        botId: 'bot_1',
        date: '2025-04-15',
        tokensUsed: 23400,
        conversationsCount: 78,
        messagesCount: 210,
    },
    {
        id: 'usage_4',
        userId: 'user_2',
        botId: 'bot_3',
        date: '2025-04-16',
        tokensUsed: 3200,
        conversationsCount: 12,
        messagesCount: 35,
    },
    {
        id: 'usage_5',
        userId: 'user_3',
        botId: 'bot_4',
        date: '2025-04-16',
        tokensUsed: 45200,
        conversationsCount: 156,
        messagesCount: 423,
    },
]

export const mockAnalyticsOverview: Record<string, MockAnalyticsOverview> = {
    user_1: {
        totalConversations: 2140,
        totalLeads: 765,
        totalTokensUsed: 770000,
        averageResponseTime: 1.8,
        resolutionRate: 89.5,
        topIntents: [
            { intent: 'support', count: 850 },
            { intent: 'sales', count: 620 },
            { intent: 'pricing', count: 340 },
            { intent: 'technical', count: 280 },
        ],
    },
    user_2: {
        totalConversations: 342,
        totalLeads: 56,
        totalTokensUsed: 98000,
        averageResponseTime: 2.1,
        resolutionRate: 92.3,
        topIntents: [
            { intent: 'faq', count: 180 },
            { intent: 'support', count: 120 },
            { intent: 'account', count: 42 },
        ],
    },
    user_3: {
        totalConversations: 2341,
        totalLeads: 892,
        totalTokensUsed: 1250000,
        averageResponseTime: 1.4,
        resolutionRate: 94.2,
        topIntents: [
            { intent: 'enterprise', count: 980 },
            { intent: 'support', count: 760 },
            { intent: 'sales', count: 601 },
        ],
    },
}

// Helpers pour filtrer par tenant
export const filterByTenant = <T extends { userId: string }>(
    items: T[],
    userId: string
): T[] => {
    return items.filter(item => item.userId === userId)
}

// Helpers pour les statistiques
export const getBotById = (botId: string, userId: string): MockBot | undefined => {
    return mockBots.find(b => b.id === botId && b.userId === userId)
}

export const getSiteByBotId = (botId: string, userId: string): MockSite | undefined => {
    return mockSites.find(s => s.botId === botId && s.userId === userId)
}

export const getConversationsByBotId = (botId: string, userId: string): MockConversation[] => {
    return mockConversations.filter(c => c.botId === botId && c.userId === userId)
}

export const getLeadsByBotId = (botId: string, userId: string): MockLead[] => {
    return mockLeads.filter(l => l.botId === botId && l.userId === userId)
}
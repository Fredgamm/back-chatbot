// Export centralisé de tous les mocks
export * from './auth.mock'
export * from './bots.mock'
export * from './sites.mock'
export * from './knowledge.mock'
export * from './conversations.mock'
export * from './leads.mock'
export * from './analytics.mock'
export * from './data/fixtures'

// Ré-export des types principaux
export type {
    MockUser,
    MockBot,
    MockSite,
    MockKnowledgeDocument,
    MockConversation,
    MockMessage,
    MockLead,
    MockPlan,
    MockSubscription,
    MockUsageLog,
    MockAnalyticsOverview
} from './data/fixtures'
import { mockKnowledgeDocuments, type MockKnowledgeDocument, type MockKnowledgeChunk } from './data/fixtures'
import { mockAuth } from './auth.mock'

export interface UploadDocumentDto {
    title: string
    type: 'pdf' | 'html' | 'txt' | 'docx'
    source: 'upload' | 'crawl' | 'api'
    content?: string
    url?: string
}

// Stockage des documents
const documentsData = [...mockKnowledgeDocuments]
let chunksData: MockKnowledgeChunk[] = []

const generateId = (prefix: string) => `${prefix}_${Date.now()}_${Math.random().toString(36).substring(7)}`

// Simuler le chunking d'un document
const simulateChunking = async (documentId: string, content: string): Promise<MockKnowledgeChunk[]> => {
    // Diviser le contenu en chunks (simulation)
    const chunkSize = 500
    const chunks: MockKnowledgeChunk[] = []

    for (let i = 0; i < content.length; i += chunkSize) {
        chunks.push({
            id: generateId('chunk'),
            documentId,
            botId: '',
            content: content.substring(i, i + chunkSize),
            embedding: Array(1536).fill(0).map(() => Math.random() - 0.5), // Vecteur mock
            metadata: { chunkIndex: Math.floor(i / chunkSize) },
            chunkIndex: Math.floor(i / chunkSize),
        })
    }

    return chunks
}

export const mockKnowledgeApi = {
    // Récupérer tous les documents du tenant pour un bot
    getDocuments: async (token: string, botId: string): Promise<MockKnowledgeDocument[]> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        return documentsData.filter(doc => doc.userId === user.id && doc.botId === botId)
    },

    // Récupérer un document par ID
    getDocumentById: async (token: string, documentId: string): Promise<MockKnowledgeDocument> => {
        await new Promise(resolve => setTimeout(resolve, 200))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const doc = documentsData.find(d => d.id === documentId && d.userId === user.id)
        if (!doc) {
            throw new Error('Document non trouvé')
        }

        return doc
    },

    // Uploader un document
    uploadDocument: async (token: string, botId: string, data: UploadDocumentDto): Promise<MockKnowledgeDocument> => {
        await new Promise(resolve => setTimeout(resolve, 500))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const quota = await mockAuth.getQuota(user.id)
        const userDocs = documentsData.filter(d => d.userId === user.id)
        if (userDocs.length >= quota.limits.documents) {
            throw new Error(`Limite de documents atteinte (${quota.limits.documents} maximum)`)
        }

        const newDocument: MockKnowledgeDocument = {
            id: generateId('doc'),
            botId,
            userId: user.id,
            title: data.title,
            type: data.type,
            source: data.source,
            status: 'pending',
            chunksCount: 0,
            size: data.content ? data.content.length : 102400,
            createdAt: new Date().toISOString(),
        }

        documentsData.push(newDocument)

        // Simuler le traitement asynchrone
        setTimeout(async () => {
            const docIndex = documentsData.findIndex(d => d.id === newDocument.id)
            if (docIndex !== -1) {
                documentsData[docIndex] = {
                    ...documentsData[docIndex],
                    status: 'processing',
                }

                // Simuler le chunking
                const content = data.content || "Contenu mock du document pour test. Ceci est un texte de démonstration pour simuler le contenu d'un document dans la base de connaissance du chatbot."
                const chunks = await simulateChunking(newDocument.id, content)
                chunksData.push(...chunks)

                documentsData[docIndex] = {
                    ...documentsData[docIndex],
                    status: 'processed',
                    chunksCount: chunks.length,
                }
            }
        }, 2000)

        return newDocument
    },

    // Crawler un site web
    crawlWebsite: async (token: string, botId: string, url: string): Promise<MockKnowledgeDocument> => {
        await new Promise(resolve => setTimeout(resolve, 1000))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const newDocument: MockKnowledgeDocument = {
            id: generateId('doc'),
            botId,
            userId: user.id,
            title: `Crawl: ${url}`,
            type: 'html',
            source: 'crawl',
            status: 'processing',
            chunksCount: 0,
            size: 0,
            createdAt: new Date().toISOString(),
        }

        documentsData.push(newDocument)

        // Simuler le crawl
        setTimeout(async () => {
            const docIndex = documentsData.findIndex(d => d.id === newDocument.id)
            if (docIndex !== -1) {
                const mockContent = `Contenu crawl de ${url}. Ceci est une simulation de contenu web récupéré automatiquement.`
                const chunks = await simulateChunking(newDocument.id, mockContent)
                chunksData.push(...chunks)

                documentsData[docIndex] = {
                    ...documentsData[docIndex],
                    status: 'processed',
                    chunksCount: chunks.length,
                    size: mockContent.length,
                }
            }
        }, 3000)

        return newDocument
    },

    // Supprimer un document
    deleteDocument: async (token: string, documentId: string): Promise<void> => {
        await new Promise(resolve => setTimeout(resolve, 300))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const docIndex = documentsData.findIndex(d => d.id === documentId && d.userId === user.id)
        if (docIndex === -1) {
            throw new Error('Document non trouvé')
        }

        // Supprimer aussi les chunks associés
        chunksData = chunksData.filter(c => c.documentId !== documentId)
        documentsData.splice(docIndex, 1)
    },

    // Rechercher dans la base de connaissance (RAG)
    searchKnowledge: async (token: string, botId: string, query: string): Promise<MockKnowledgeChunk[]> => {
        await new Promise(resolve => setTimeout(resolve, 400))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        // Récupérer les documents du bot
        const botDocs = documentsData.filter(d => d.userId === user.id && d.botId === botId && d.status === 'processed')
        const botChunks = chunksData.filter(c => botDocs.some(d => d.id === c.documentId))

        // Simulation de recherche par mots-clés
        const keywords = query.toLowerCase().split(' ')
        const relevantChunks = botChunks.filter(chunk => {
            const content = chunk.content.toLowerCase()
            return keywords.some(keyword => content.includes(keyword))
        })

        // Limiter à 5 résultats
        return relevantChunks.slice(0, 5)
    },

    // Obtenir le statut de traitement
    getProcessingStatus: async (token: string, documentId: string): Promise<{ status: string; progress: number }> => {
        await new Promise(resolve => setTimeout(resolve, 100))

        const user = mockAuth.getCurrentUser(token)
        if (!user) {
            throw new Error('Non authentifié')
        }

        const doc = documentsData.find(d => d.id === documentId && d.userId === user.id)
        if (!doc) {
            throw new Error('Document non trouvé')
        }

        const progressMap = {
            'pending': 10,
            'processing': 50,
            'processed': 100,
            'failed': 0,
        }

        return {
            status: doc.status,
            progress: progressMap[doc.status],
        }
    },
}
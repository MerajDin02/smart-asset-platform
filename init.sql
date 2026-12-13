CREATE EXTENSION IF NOT EXISTS vector;
CREATE TABLE IF NOT EXISTS assets (
 id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
 filename VARCHAR(255) NOT NULL,
 mime_type VARCHAR(100) NOT NULL,
 storage_uri TEXT UNIQUE NOT NULL,
 status VARCHAR(50) NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','PROCESSING','COMPLETED','FAILED')),
 summary TEXT,
 extracted_metadata JSONB,
 text_embedding vector(768),
 multimodal_embedding vector(1408),
 error_message TEXT,
 processing_started_at TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS assets_text_hnsw ON assets USING hnsw (text_embedding vector_cosine_ops);
CREATE INDEX IF NOT EXISTS assets_multi_hnsw ON assets USING hnsw (multimodal_embedding vector_cosine_ops);
CREATE INDEX IF NOT EXISTS assets_queue ON assets (status, created_at);

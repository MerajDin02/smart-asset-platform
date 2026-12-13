# Multimodal Smart Asset Management Platform

Student: [your name] | Course: [course] | Live URL: [your Cloud Run URL]

## Overview
PHP 8.3, Bootstrap, jQuery, PostgreSQL 16 with pgvector, Docker Compose, Google Cloud Storage, Pub/Sub, Vertex AI, Cloud SQL, Cloud Run and Cloud Build. An upload is queued, processed asynchronously, and displayed with a summary, JSON metadata and ranked search results.

## Local setup (Windows PowerShell)
1. Install Docker Desktop and start it in Linux-container mode.
2. From the repository root, run:
   ```powershell
   docker build --target composer-tool -f app-processor/Dockerfile -t smart-assets-composer .
   docker run --rm -v "${PWD}:/build" smart-assets-composer composer update --no-dev --no-interaction
   docker compose up -d --build
   docker compose ps
   ```
3. Open http://localhost:8080. Upload a JPEG/PNG, PDF or MP3/WAV (10 MB limit). Local mode uses simulated AI metadata and deterministic filename-based vectors; it does NOT perform real multimodal inference or image-query search. Text searches exercise pgvector with mock vectors.
4. Run `docker compose exec app-processor php /var/www/html/tests/test.php`. Check `docker compose logs ai-worker`. Stop with `docker compose down` (keeps database and files).

## Cloud deployment
Create a billing-enabled project, private GCS bucket, Cloud SQL PostgreSQL 16 database (run init.sql as admin, grant DML to assetapp), Artifact Registry, service accounts and Secret Manager secrets `asset-db-password` and `asset-demo-password`. Connect GitHub to Cloud Build; set `_BUCKET` and `_SQL_INSTANCE` trigger substitutions. A main-branch push builds, tests, pushes, and deploys both Cloud Run services. Configure an authenticated Pub/Sub push subscription to `ai-worker/worker.php` and GCS OBJECT_FINALIZE notifications. The app URL is public at the Cloud Run IAM layer but requires the demo Basic Auth password; share the password separately with the instructor, never commit it. Do not upload private information. See the project conversation for full provisioning commands.

## Data and search
The assets table stores status, summary, JSONB metadata, 768-dimensional text and 1408-dimensional multimodal embeddings. HNSW cosine indexes support ranking. Images use image embeddings; PDFs and audio use their generated text summaries for cross-modal matching. Cosine scores are similarity measures, not probabilities. Cloud uses Gemini 3.5 Flash-Lite (global endpoint), text-embedding-004 and multimodalembedding@001 (us-central1). PHP calls Vertex via authenticated REST and uses the Cloud Storage PHP SDK. The two embedding models are separate spaces and are never mixed.

## Security and limitations
Non-root runtime, MIME validation, upload size limits, prepared statements, escaped UI rendering, private worker, bucket-scoped IAM, Secret Manager, authenticated Pub/Sub push, no committed cloud credentials. Shared demo login is not a multi-user production authorization system. A public or shared demo may incur costs. Model summaries and transcription may be inaccurate. Retryable API failures requeue the asset; permanent failures set FAILED. Stale claims are recoverable. Local and cloud databases are separate. No real AI processing is claimed for LOCAL.

## Test evidence (fill in after running)
- Local Docker health: [result / screenshot]
- Upload and processing statuses: [result / screenshot]
- Unsupported file rejection: [result / screenshot]
- Cloud JPEG/PDF/audio processing: [result / screenshot]
- Semantic and cross-modal search: [result / screenshot]
- CI/CD build and live URL: [result / screenshot]
- AI chat log: [unedited shared link]

## AI use
ChatGPT assisted with the starter implementation and instructions. [Describe your own changes, tests and verification; do not claim tests you did not run.]

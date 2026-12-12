# Organization social links

Fresh installs use database/schema.sql. Existing installations must apply database/migrations/001_social_links.sql to the existing queuing_system database before deploying this version. Back up first. Each organization owns its links independently. Empty fields remove links. Only HTTPS URLs are accepted; named platforms use exact host allowlists. No external scripts or embeds are loaded.

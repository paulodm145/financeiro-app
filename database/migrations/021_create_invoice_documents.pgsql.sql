CREATE TABLE invoice_documents (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
 card_id BIGINT NOT NULL,
 file_path VARCHAR(255) NOT NULL UNIQUE,
 original_filename VARCHAR(255) NOT NULL,
 file_sha256 CHAR(64) NOT NULL CHECK(file_sha256 ~ '^[0-9a-f]{64}$'),
 file_size BIGINT NOT NULL CHECK(file_size BETWEEN 1 AND 10485760),
 status VARCHAR(20) NOT NULL DEFAULT 'uploaded' CHECK(status IN ('uploaded','review','imported','failed')),
 created_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(tenant_id,id),
 UNIQUE(tenant_id,card_id,file_sha256),
 FOREIGN KEY(tenant_id,card_id) REFERENCES credit_cards(tenant_id,id) ON DELETE RESTRICT
);
CREATE INDEX invoice_documents_tenant_date_idx ON invoice_documents(tenant_id,created_at DESC);

CREATE TABLE tenant_ai_settings (
 tenant_id BIGINT PRIMARY KEY,
 encrypted_api_key TEXT NOT NULL,
 key_last_four CHAR(4) NOT NULL,
 model VARCHAR(80) NOT NULL DEFAULT 'gpt-6.2-astra',
 enabled BOOLEAN NOT NULL DEFAULT FALSE,
 daily_request_limit SMALLINT NOT NULL DEFAULT 20 CHECK(daily_request_limit BETWEEN 1 AND 100),
 last_tested_at TIMESTAMP(0) NULL,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT tenant_ai_settings_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
CREATE TABLE ai_usage_daily (
 tenant_id BIGINT NOT NULL,
 usage_date DATE NOT NULL DEFAULT CURRENT_DATE,
 requests INTEGER NOT NULL DEFAULT 0 CHECK(requests >= 0),
 input_tokens BIGINT NOT NULL DEFAULT 0 CHECK(input_tokens >= 0),
 output_tokens BIGINT NOT NULL DEFAULT 0 CHECK(output_tokens >= 0),
 updated_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(tenant_id,usage_date),
 CONSTRAINT ai_usage_daily_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
CREATE TABLE ai_category_suggestions (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 transaction_id BIGINT NOT NULL,
 original_category_id BIGINT NULL,
 transaction_context_hash CHAR(64) NOT NULL CHECK(transaction_context_hash ~ '^[0-9a-f]{64}
 suggested_category_id BIGINT NULL,
 confidence NUMERIC(5,4) NOT NULL DEFAULT 0 CHECK(confidence BETWEEN 0 AND 1),
 explanation TEXT NOT NULL,
 model VARCHAR(80) NOT NULL,
 prompt_version VARCHAR(30) NOT NULL,
 status VARCHAR(20) NOT NULL CHECK(status IN ('pending','no_suggestion','applied','rejected')),
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at TIMESTAMP(0) NULL,
 reviewed_by BIGINT NULL,
 CONSTRAINT ai_category_suggestions_tenant_id_unique UNIQUE(tenant_id,id),
 CONSTRAINT ai_category_suggestions_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT ai_category_suggestions_transaction_fk FOREIGN KEY(tenant_id,transaction_id) REFERENCES financial_transactions(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT ai_category_suggestions_original_category_fk FOREIGN KEY(tenant_id,original_category_id) REFERENCES categories(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT ai_category_suggestions_category_fk FOREIGN KEY(tenant_id,suggested_category_id) REFERENCES categories(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT ai_category_suggestions_reviewer_fk FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT ai_category_suggestions_category_status_check CHECK((status='no_suggestion' AND suggested_category_id IS NULL) OR (status<>'no_suggestion' AND suggested_category_id IS NOT NULL))
);
CREATE INDEX ai_category_suggestions_tenant_status_idx ON ai_category_suggestions(tenant_id,status,created_at DESC);
CREATE UNIQUE INDEX ai_category_suggestions_one_pending_per_transaction ON ai_category_suggestions(tenant_id,transaction_id) WHERE status='pending';
),
 suggested_category_id BIGINT NULL,
 confidence NUMERIC(5,4) NOT NULL DEFAULT 0 CHECK(confidence BETWEEN 0 AND 1),
 explanation TEXT NOT NULL,
 model VARCHAR(80) NOT NULL,
 prompt_version VARCHAR(30) NOT NULL,
 status VARCHAR(20) NOT NULL CHECK(status IN ('pending','no_suggestion','applied','rejected')),
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at TIMESTAMP(0) NULL,
 reviewed_by BIGINT NULL,
 CONSTRAINT ai_category_suggestions_tenant_id_unique UNIQUE(tenant_id,id),
 CONSTRAINT ai_category_suggestions_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT ai_category_suggestions_transaction_fk FOREIGN KEY(tenant_id,transaction_id) REFERENCES financial_transactions(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT ai_category_suggestions_original_category_fk FOREIGN KEY(tenant_id,original_category_id) REFERENCES categories(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT ai_category_suggestions_category_fk FOREIGN KEY(tenant_id,suggested_category_id) REFERENCES categories(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT ai_category_suggestions_reviewer_fk FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT ai_category_suggestions_category_status_check CHECK((status='no_suggestion' AND suggested_category_id IS NULL) OR (status<>'no_suggestion' AND suggested_category_id IS NOT NULL))
);
CREATE INDEX ai_category_suggestions_tenant_status_idx ON ai_category_suggestions(tenant_id,status,created_at DESC);
CREATE UNIQUE INDEX ai_category_suggestions_one_pending_per_transaction ON ai_category_suggestions(tenant_id,transaction_id) WHERE status='pending';

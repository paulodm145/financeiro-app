CREATE TABLE bank_import_batches (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 account_id BIGINT NOT NULL,
 file_sha256 CHAR(64) NOT NULL CHECK(file_sha256 ~ '^[0-9a-f]{64}$'),
 original_filename VARCHAR(255) NOT NULL,
 file_size BIGINT NOT NULL CHECK(file_size > 0),
 file_format VARCHAR(10) NOT NULL CHECK(file_format IN ('csv','ofx')),
 status VARCHAR(20) NOT NULL DEFAULT 'preview' CHECK(status IN ('preview','completed','partial')),
 row_count INTEGER NOT NULL DEFAULT 0 CHECK(row_count >= 0),
 ready_count INTEGER NOT NULL DEFAULT 0 CHECK(ready_count >= 0),
 duplicate_count INTEGER NOT NULL DEFAULT 0 CHECK(duplicate_count >= 0),
 invalid_count INTEGER NOT NULL DEFAULT 0 CHECK(invalid_count >= 0),
 imported_count INTEGER NOT NULL DEFAULT 0 CHECK(imported_count >= 0),
 created_by BIGINT NULL,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 imported_at TIMESTAMP(0) NULL,
 CONSTRAINT bank_import_batches_tenant_id_unique UNIQUE(tenant_id,id),
 CONSTRAINT bank_import_batches_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT bank_import_batches_account_fk FOREIGN KEY(tenant_id,account_id) REFERENCES bank_accounts(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT bank_import_batches_creator_fk FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT bank_import_batches_file_unique UNIQUE(tenant_id,account_id,file_sha256)
);
CREATE INDEX bank_import_batches_tenant_date_idx ON bank_import_batches(tenant_id,created_at DESC);
ALTER TABLE financial_transactions ADD CONSTRAINT financial_transactions_tenant_id_unique UNIQUE(tenant_id,id);
ALTER TABLE financial_transactions ADD COLUMN source VARCHAR(20) NOT NULL DEFAULT 'manual' CHECK(source IN ('manual','import'));
ALTER TABLE financial_transactions ADD COLUMN external_id VARCHAR(180) NULL;
ALTER TABLE financial_transactions ADD COLUMN import_batch_id BIGINT NULL;
ALTER TABLE financial_transactions ADD CONSTRAINT financial_transactions_import_batch_fk FOREIGN KEY(tenant_id,import_batch_id) REFERENCES bank_import_batches(tenant_id,id) ON DELETE RESTRICT;
ALTER TABLE financial_transactions ADD CONSTRAINT financial_transactions_import_source_check CHECK (
 (source='manual' AND import_batch_id IS NULL AND external_id IS NULL)
 OR (source='import' AND account_id IS NOT NULL AND import_batch_id IS NOT NULL)
);
CREATE UNIQUE INDEX financial_transactions_external_id_unique ON financial_transactions(tenant_id,account_id,external_id) WHERE source='import' AND external_id IS NOT NULL;
CREATE TABLE bank_import_rows (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 batch_id BIGINT NOT NULL,
 row_number INTEGER NOT NULL CHECK(row_number > 0),
 external_id VARCHAR(180) NULL,
 transaction_type VARCHAR(20) NULL CHECK(transaction_type IS NULL OR transaction_type IN ('income','expense')),
 occurred_on DATE NULL,
 amount NUMERIC(19,4) NULL CHECK(amount IS NULL OR amount > 0),
 description VARCHAR(180) NULL,
 raw_data JSONB NOT NULL DEFAULT '{}'::jsonb,
 status VARCHAR(20) NOT NULL CHECK(status IN ('ready','duplicate','invalid','imported','ignored')),
 error_message VARCHAR(255) NULL,
 result_transaction_id BIGINT NULL,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT bank_import_rows_tenant_batch_row_unique UNIQUE(tenant_id,batch_id,row_number),
 CONSTRAINT bank_import_rows_batch_fk FOREIGN KEY(tenant_id,batch_id) REFERENCES bank_import_batches(tenant_id,id) ON DELETE CASCADE,
 CONSTRAINT bank_import_rows_transaction_fk FOREIGN KEY(tenant_id,result_transaction_id) REFERENCES financial_transactions(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT bank_import_rows_ready_data_check CHECK(status NOT IN ('ready','imported') OR (transaction_type IS NOT NULL AND occurred_on IS NOT NULL AND amount IS NOT NULL AND description IS NOT NULL)),
 CONSTRAINT bank_import_rows_imported_transaction_check CHECK(status <> 'imported' OR result_transaction_id IS NOT NULL)
);
CREATE INDEX bank_import_rows_batch_status_idx ON bank_import_rows(tenant_id,batch_id,status,row_number);
CREATE INDEX bank_import_rows_external_id_idx ON bank_import_rows(tenant_id,external_id) WHERE external_id IS NOT NULL;

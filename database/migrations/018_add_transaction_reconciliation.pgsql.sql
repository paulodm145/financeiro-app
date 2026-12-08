ALTER TABLE financial_transactions ADD COLUMN import_account_id BIGINT NULL;
ALTER TABLE financial_transactions ADD CONSTRAINT financial_transactions_import_account_fk FOREIGN KEY(tenant_id,import_account_id) REFERENCES bank_accounts(tenant_id,id) ON DELETE RESTRICT;
UPDATE financial_transactions SET import_account_id=account_id WHERE source='import';
ALTER TABLE financial_transactions DROP CONSTRAINT financial_transactions_import_source_check;
ALTER TABLE financial_transactions ADD CONSTRAINT financial_transactions_import_source_check CHECK (
 (source='manual' AND import_batch_id IS NULL AND external_id IS NULL AND import_account_id IS NULL)
 OR (source='import' AND account_id IS NOT NULL AND import_batch_id IS NOT NULL AND import_account_id IS NOT NULL)
);
DROP INDEX financial_transactions_external_id_unique;
CREATE UNIQUE INDEX financial_transactions_external_id_unique ON financial_transactions(tenant_id,import_account_id,external_id) WHERE source='import' AND external_id IS NOT NULL;
ALTER TABLE financial_transactions ADD COLUMN reconciliation_status VARCHAR(20) NOT NULL DEFAULT 'not_applicable' CHECK(reconciliation_status IN ('not_applicable','pending','reconciled','ignored'));
ALTER TABLE financial_transactions ADD COLUMN reviewed_at TIMESTAMP(0) NULL;
ALTER TABLE financial_transactions ADD COLUMN reviewed_by BIGINT NULL;
ALTER TABLE financial_transactions ADD CONSTRAINT financial_transactions_reviewer_fk FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL;
UPDATE financial_transactions SET reconciliation_status='pending' WHERE source='import' AND status <> 'cancelled';
CREATE INDEX financial_transactions_reconciliation_idx ON financial_transactions(tenant_id,reconciliation_status,occurred_on DESC) WHERE source='import';

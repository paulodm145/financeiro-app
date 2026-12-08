ALTER TABLE financial_transactions ADD COLUMN reconciliation_status VARCHAR(20) NOT NULL DEFAULT 'not_applicable' CHECK(reconciliation_status IN ('not_applicable','pending','reconciled','ignored'));
ALTER TABLE financial_transactions ADD COLUMN reviewed_at TIMESTAMP(0) NULL;
ALTER TABLE financial_transactions ADD COLUMN reviewed_by BIGINT NULL;
ALTER TABLE financial_transactions ADD CONSTRAINT financial_transactions_reviewer_fk FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL;
UPDATE financial_transactions SET reconciliation_status='pending' WHERE source='import' AND status <> 'cancelled';
CREATE INDEX financial_transactions_reconciliation_idx ON financial_transactions(tenant_id,reconciliation_status,occurred_on DESC) WHERE source='import';

CREATE TABLE financial_transactions (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 transaction_type VARCHAR(20) NOT NULL CHECK (transaction_type IN ('income','expense','transfer')),
 status VARCHAR(20) NOT NULL DEFAULT 'posted' CHECK (status IN ('pending','posted','cancelled')),
 description VARCHAR(180) NOT NULL,
 amount NUMERIC(19,4) NOT NULL CHECK (amount > 0),
 occurred_on DATE NOT NULL,
 due_on DATE NULL,
 paid_on DATE NULL,
 category_id BIGINT NULL,
 account_id BIGINT NULL,
 destination_account_id BIGINT NULL,
 credit_card_id BIGINT NULL,
 notes TEXT NULL,
 created_by BIGINT NULL,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT financial_transactions_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT financial_transactions_category_fk FOREIGN KEY(tenant_id,category_id) REFERENCES categories(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT financial_transactions_account_fk FOREIGN KEY(tenant_id,account_id) REFERENCES bank_accounts(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT financial_transactions_destination_fk FOREIGN KEY(tenant_id,destination_account_id) REFERENCES bank_accounts(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT financial_transactions_card_fk FOREIGN KEY(tenant_id,credit_card_id) REFERENCES credit_cards(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT financial_transactions_creator_fk FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT financial_transactions_shape_check CHECK (
  (transaction_type='income' AND category_id IS NOT NULL AND account_id IS NOT NULL AND destination_account_id IS NULL AND credit_card_id IS NULL)
  OR (transaction_type='expense' AND category_id IS NOT NULL AND destination_account_id IS NULL AND ((account_id IS NOT NULL AND credit_card_id IS NULL) OR (account_id IS NULL AND credit_card_id IS NOT NULL)))
  OR (transaction_type='transfer' AND category_id IS NULL AND account_id IS NOT NULL AND destination_account_id IS NOT NULL AND account_id <> destination_account_id AND credit_card_id IS NULL)
 )
);
CREATE INDEX financial_transactions_tenant_date_idx ON financial_transactions(tenant_id,occurred_on DESC,id DESC);
CREATE INDEX financial_transactions_tenant_status_date_idx ON financial_transactions(tenant_id,status,occurred_on);
CREATE INDEX financial_transactions_account_date_idx ON financial_transactions(tenant_id,account_id,occurred_on);
CREATE INDEX financial_transactions_card_date_idx ON financial_transactions(tenant_id,credit_card_id,occurred_on);

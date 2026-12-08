CREATE TABLE credit_card_invoices (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 credit_card_id BIGINT NOT NULL,
 period_start DATE NOT NULL,
 period_end DATE NOT NULL,
 closing_on DATE NOT NULL,
 due_on DATE NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'open' CHECK(status IN ('open','closed','paid')),
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT credit_card_invoices_period_check CHECK(period_start <= period_end AND period_end=closing_on),
 CONSTRAINT credit_card_invoices_tenant_id_unique UNIQUE(tenant_id,id),
 CONSTRAINT credit_card_invoices_period_unique UNIQUE(tenant_id,credit_card_id,period_start,period_end),
 CONSTRAINT credit_card_invoices_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT credit_card_invoices_card_fk FOREIGN KEY(tenant_id,credit_card_id) REFERENCES credit_cards(tenant_id,id) ON DELETE RESTRICT
);
CREATE INDEX credit_card_invoices_tenant_due_idx ON credit_card_invoices(tenant_id,due_on,status);
CREATE INDEX credit_card_invoices_card_period_idx ON credit_card_invoices(tenant_id,credit_card_id,period_end DESC);
CREATE TABLE credit_card_invoice_payments (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 invoice_id BIGINT NOT NULL,
 account_id BIGINT NOT NULL,
 amount NUMERIC(19,4) NOT NULL CHECK(amount > 0),
 paid_on DATE NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'posted' CHECK(status IN ('posted','cancelled')),
 notes TEXT NULL,
 created_by BIGINT NULL,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT credit_card_invoice_payments_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT credit_card_invoice_payments_invoice_fk FOREIGN KEY(tenant_id,invoice_id) REFERENCES credit_card_invoices(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT credit_card_invoice_payments_account_fk FOREIGN KEY(tenant_id,account_id) REFERENCES bank_accounts(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT credit_card_invoice_payments_creator_fk FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE INDEX credit_card_invoice_payments_invoice_idx ON credit_card_invoice_payments(tenant_id,invoice_id,status);
CREATE INDEX credit_card_invoice_payments_account_date_idx ON credit_card_invoice_payments(tenant_id,account_id,paid_on);

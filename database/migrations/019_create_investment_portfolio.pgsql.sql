CREATE TABLE investment_assets (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 name VARCHAR(160) NOT NULL,
 ticker VARCHAR(30) NULL,
 asset_type VARCHAR(30) NOT NULL CHECK(asset_type IN ('fixed_income','stock','fund','treasury','crypto','private_pension','other')),
 currency CHAR(3) NOT NULL DEFAULT 'BRL' CHECK(currency ~ '^[A-Z]{3}$'),
 active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT investment_assets_tenant_id_unique UNIQUE(tenant_id,id),
 CONSTRAINT investment_assets_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
CREATE INDEX investment_assets_tenant_active_idx ON investment_assets(tenant_id,active,name);
CREATE UNIQUE INDEX investment_assets_ticker_unique ON investment_assets(tenant_id,UPPER(ticker),currency) WHERE ticker IS NOT NULL;
CREATE TABLE investment_positions (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 asset_id BIGINT NOT NULL,
 custodian VARCHAR(120) NOT NULL,
 units NUMERIC(19,8) NOT NULL CHECK(units > 0),
 average_cost NUMERIC(19,8) NOT NULL CHECK(average_cost >= 0),
 current_price NUMERIC(19,8) NOT NULL CHECK(current_price >= 0),
 cost_basis NUMERIC(19,4) NOT NULL CHECK(cost_basis >= 0),
 market_value NUMERIC(19,4) NOT NULL CHECK(market_value >= 0),
 as_of_date DATE NOT NULL,
 notes TEXT NULL,
 active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT investment_positions_tenant_id_unique UNIQUE(tenant_id,id),
 CONSTRAINT investment_positions_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT investment_positions_asset_fk FOREIGN KEY(tenant_id,asset_id) REFERENCES investment_assets(tenant_id,id) ON DELETE RESTRICT
);
CREATE UNIQUE INDEX investment_positions_asset_custodian_unique ON investment_positions(tenant_id,asset_id,LOWER(custodian));
CREATE INDEX investment_positions_tenant_active_idx ON investment_positions(tenant_id,active,asset_id);
CREATE TABLE investment_valuations (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
 tenant_id BIGINT NOT NULL,
 position_id BIGINT NOT NULL,
 units NUMERIC(19,8) NOT NULL CHECK(units > 0),
 average_cost NUMERIC(19,8) NOT NULL CHECK(average_cost >= 0),
 current_price NUMERIC(19,8) NOT NULL CHECK(current_price >= 0),
 cost_basis NUMERIC(19,4) NOT NULL CHECK(cost_basis >= 0),
 market_value NUMERIC(19,4) NOT NULL CHECK(market_value >= 0),
 as_of_date DATE NOT NULL,
 notes TEXT NULL,
 created_by BIGINT NULL,
 created_at TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT investment_valuations_tenant_fk FOREIGN KEY(tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
 CONSTRAINT investment_valuations_position_fk FOREIGN KEY(tenant_id,position_id) REFERENCES investment_positions(tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT investment_valuations_creator_fk FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE INDEX investment_valuations_position_date_idx ON investment_valuations(tenant_id,position_id,as_of_date DESC,id DESC);

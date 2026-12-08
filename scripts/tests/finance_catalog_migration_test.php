<?php

declare(strict_types=1);

echo "\nFinanceCatalog migration\n";

it('cria catálogo de instituições e tabelas tenant-scoped com FKs de isolamento', function (): void {
    $db = testDatabase();
    if ($db->driver() !== 'pgsql') {
        return;
    }

    $db->pdo()->exec("CREATE TABLE tenants (id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY, uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE, name VARCHAR(160) NOT NULL)");
    $db->pdo()->exec("INSERT INTO tenants(name) VALUES ('Conta A'),('Conta B')");
    runMigrationFixture($db, '014_create_financial_catalogs.pgsql.sql');

    assertSame(5, (int) $db->fetch('SELECT COUNT(*) AS total FROM financial_institutions')['total']);
    $tenants = $db->fetchAll('SELECT id FROM tenants ORDER BY id');
    $a = (int) $tenants[0]['id'];
    $b = (int) $tenants[1]['id'];
    $db->execute("INSERT INTO categories(tenant_id,name,category_type) VALUES(:tenant,'Alimentação','expense')", ['tenant' => $a]);
    $categoryId = (int) $db->fetch("SELECT id FROM categories WHERE tenant_id=:tenant", ['tenant' => $a])['id'];

    assertThrows(function () use ($db, $b, $categoryId): void {
        $db->execute("INSERT INTO categories(tenant_id,parent_id,name,category_type) VALUES(:tenant,:parent,'Filha','expense')", ['tenant' => $b, 'parent' => $categoryId]);
    }, 'FK composta não deve permitir categoria pai de outro tenant');

    assertThrows(function () use ($db, $a): void {
        $db->execute("INSERT INTO credit_cards(tenant_id,name,closing_day,due_day) VALUES(:tenant,'Cartão inválido',32,10)", ['tenant' => $a]);
    }, 'dia de fechamento deve respeitar limite de 1 a 31');

    $db->execute("INSERT INTO bank_accounts(tenant_id,name,opening_balance) VALUES(:tenant,'Conta corrente','1250.75')", ['tenant' => $a]);
    assertSame('1250.7500', (string) $db->fetch("SELECT opening_balance FROM bank_accounts WHERE tenant_id=:tenant", ['tenant' => $a])['opening_balance']);
});

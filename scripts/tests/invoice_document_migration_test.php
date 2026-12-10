<?php
declare(strict_types=1);

it('documentos de fatura isolam cartões e rejeitam hash duplicado', function (): void {
    $db = testDatabase();
    if ($db->driver() !== 'pgsql') return;
    $db->pdo()->exec('CREATE TABLE tenants(id BIGINT PRIMARY KEY)');
    $db->pdo()->exec('CREATE TABLE users(id BIGINT PRIMARY KEY)');
    $db->pdo()->exec('CREATE TABLE credit_cards(id BIGINT PRIMARY KEY, tenant_id BIGINT REFERENCES tenants(id), UNIQUE(tenant_id,id))');
    $db->pdo()->exec('INSERT INTO tenants VALUES (1),(2)');
    $db->pdo()->exec('INSERT INTO credit_cards VALUES (10,1),(20,2)');
    runMigrationFixture($db,'021_create_invoice_documents.pgsql.sql');
    $repo = new App\Repositories\InvoiceDocumentRepository($db);
    $file = ['path'=>'test/one.pdf','original_name'=>'fatura.pdf','sha256'=>str_repeat('a',64),'size'=>100];
    $doc = $repo->create(1,10,null,$file);
    assertTrue(isset($doc['uuid']));
    assertSame(null,$repo->find(2,$doc['uuid']));
    $file['path']='test/two.pdf';
    assertSame(null,$repo->create(1,10,null,$file));
    assertThrowsClass(PDOException::class,fn()=> $repo->create(2,10,null,$file));
});

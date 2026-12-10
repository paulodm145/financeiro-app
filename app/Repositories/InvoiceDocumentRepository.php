<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Models\Tenant;

final class InvoiceDocumentRepository extends Repository
{
    protected string $model = Tenant::class;

    public function card(int $tenant, string $uuid): ?array
    {
        return $this->database->fetch('SELECT id FROM credit_cards WHERE tenant_id=:tenant AND uuid=:uuid AND active=TRUE', ['tenant'=>$tenant,'uuid'=>$uuid]);
    }

    public function create(int $tenant, int $card, ?int $user, array $file): ?array
    {
        return $this->database->fetch(
            'INSERT INTO invoice_documents(tenant_id,card_id,created_by,file_path,original_filename,file_sha256,file_size)
             VALUES(:tenant,:card,:creator,:path,:name,:hash,:size)
             ON CONFLICT(tenant_id,card_id,file_sha256) DO NOTHING RETURNING uuid,status',
            ['tenant'=>$tenant,'card'=>$card,'creator'=>$user,'path'=>$file['path'],'name'=>mb_substr($file['original_name'],0,255),'hash'=>$file['sha256'],'size'=>$file['size']]
        );
    }

    public function find(int $tenant, string $uuid): ?array
    {
        return $this->database->fetch('SELECT * FROM invoice_documents WHERE tenant_id=:tenant AND uuid=:uuid', ['tenant'=>$tenant,'uuid'=>$uuid]);
    }
}

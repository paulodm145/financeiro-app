<?php
declare(strict_types=1);
namespace App\Services\Finance;

use App\Repositories\InvoiceDocumentRepository;
use App\Services\ServiceResult;
use App\Storage\StoredFile;

final class InvoiceDocumentService
{
    public function __construct(
        private int $tenant,
        private ?int $user,
        private InvoiceDocumentRepository $repo = new InvoiceDocumentRepository(),
        private InvoiceDocumentStorage $storage = new InvoiceDocumentStorage()
    ) {}

    public function indexData(): array
    {
        return ['cards'=>$this->tenant>0?$this->repo->cards($this->tenant):[], 'documents'=>$this->tenant>0?$this->repo->documents($this->tenant):[]];
    }
    public function preview(string $uuid): ?array
    {
        if ($this->tenant<1 || !$this->validUuid($uuid)) return null;
        $doc=$this->repo->find($this->tenant,$uuid);
        if (!$doc) return null;
        $path=$this->storage->localPath($this->tenant,$doc['file_path']);
        if (!$path) throw new \RuntimeException('Documento indisponível.');
        return ['filename'=>$doc['original_filename']] + (new BradescoInvoiceParser())->parse((new \App\Services\Pdf\PdfTextExtractor())->extract($path));
    }
    public function upload(string $cardUuid, ?array $file): ServiceResult
    {
        if ($this->tenant < 1 || !$this->validUuid($cardUuid)) {
            return ServiceResult::fail('invalid_card','Selecione um cartão válido.');
        }
        $card = $this->repo->card($this->tenant,$cardUuid);
        if ($card === null) {
            return ServiceResult::fail('invalid_card','Selecione um cartão ativo.');
        }
        $stored = $this->storage->store($this->tenant,$file);
        if (!$stored->isOk()) {
            return $stored;
        }
        $data = $stored->data();
        try {
            $document = $this->repo->create($this->tenant,(int)$card['id'],$this->user,$data);
        } catch (\Throwable $error) {
            // Falha de conexão pode deixar o resultado do INSERT indeterminado.
            // Preservar arquivo para reconciliação de órfãos, evitando registro sem PDF.
            return ServiceResult::fail('save_failed','Não foi possível registrar o documento.');
        }
        if ($document === null) {
            $this->storage->discard($this->tenant,$data['path']);
            return ServiceResult::fail('duplicate_file','Esta fatura já foi enviada para este cartão.');
        }
        return ServiceResult::ok($document);
    }

    public function download(string $uuid): ?StoredFile
    {
        if ($this->tenant < 1 || !$this->validUuid($uuid)) {
            return null;
        }
        $document = $this->repo->find($this->tenant,$uuid);
        return $document === null ? null : $this->storage->download($this->tenant,$document['file_path']);
    }

    private function validUuid(string $uuid): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$uuid) === 1;
    }
}

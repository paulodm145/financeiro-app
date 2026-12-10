<?php
declare(strict_types=1);

namespace App\Services\Finance;

use App\Services\ServiceResult;
use App\Services\Storage\UploadService;
use App\Storage\LocalDisk;
use App\Storage\Storage;
use App\Storage\StoredFile;

final class InvoiceDocumentStorage
{
    private LocalDisk $disk;
    private UploadService $uploads;

    public function __construct(?LocalDisk $disk = null, ?UploadService $uploads = null)
    {
        $disk ??= Storage::disk('local');
        if (!$disk instanceof LocalDisk) {
            throw new \RuntimeException('Disco local privado obrigatório para faturas.');
        }
        $this->disk = $disk;
        $this->uploads = $uploads ?? new UploadService($disk);
    }

    /** Tenant deve vir da sessão autorizada, nunca do formulário. */
    public function store(int $tenant, ?array $file): ServiceResult
    {
        if ($tenant < 1) {
            return ServiceResult::fail('tenant_required', 'Selecione uma conta.');
        }
        $result = $this->uploads->store($file, $this->prefix($tenant), 10485760, ['application/pdf' => 'pdf']);
        if (!$result->isOk()) {
            return $result;
        }
        $data = $result->data();
        $path = $data['path'];
        $local = $this->localPath($tenant, $path);
        if ($local === null || file_get_contents($local, false, null, 0, 5) !== '%PDF-') {
            $this->discard($tenant, $path);
            return ServiceResult::fail('invalid_type', 'PDF inválido.');
        }
        $hash = hash_file('sha256', $local);
        if ($hash === false) {
            $this->discard($tenant, $path);
            return ServiceResult::fail('could_not_save', 'Não foi possível verificar o documento.');
        }
        return ServiceResult::ok($data + ['sha256' => $hash]);
    }

    /** Caminho deve vir de registro autorizado e filtrado por tenant no banco. */
    public function localPath(int $tenant, string $path): ?string
    {
        if (!$this->ownsPath($tenant, $path)) {
            return null;
        }
        $root = realpath($this->disk->absolutePath($this->prefix($tenant)));
        $file = realpath($this->disk->absolutePath($path));
        if ($root === false || $file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
            return null;
        }
        return $file;
    }

    public function download(int $tenant, string $path): ?StoredFile
    {
        if ($this->localPath($tenant, $path) === null) {
            return null;
        }
        return new StoredFile($this->disk, $path, 'application/pdf', 'fatura.pdf', false, $this->disk->size($path));
    }

    public function discard(int $tenant, string $path): void
    {
        if ($this->localPath($tenant, $path) !== null) {
            $this->disk->delete($path);
        }
    }

    private function prefix(int $tenant): string
    {
        return 'tenants/' . $tenant . '/invoice-pdfs';
    }

    private function ownsPath(int $tenant, string $path): bool
    {
        return $tenant > 0 && preg_match('~^' . $this->prefix($tenant) . '/[0-9]{4}/(?:0[1-9]|1[0-2])/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\\.pdf$~D', $path) === 1;
    }
}

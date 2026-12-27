<?php

namespace Modules\Sign\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Modules\Sign\Exceptions\SignDomainException;
use Modules\Sign\Models\SignDocument;

class SignFileStorageService
{
    public function storeUploadedFile(UploadedFile $file): array
    {
        $subdir = trim((string) config('sign_options.storage_subdir', 'sign/documents'), '/');
        $directory = storage_path('app/private/'.$subdir);

        if (! is_dir($directory) && ! mkdir($directory, 0770, true) && ! is_dir($directory)) {
            throw new SignDomainException('STORAGE_ERROR', 'Unable to initialize private document storage.', 500);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $storedName = Str::uuid().($extension !== '' ? '.'.$extension : '');
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType();
        $size = (int) $file->getSize();
        $originalName = $file->getClientOriginalName();

        $file->move($directory, $storedName);

        $relativePath = $subdir.'/'.$storedName;
        $fullPath = $this->absolutePath($relativePath);
        $checksum = hash_file('sha256', $fullPath);

        if ($checksum === false) {
            $this->delete($relativePath);
            throw new SignDomainException('STORAGE_ERROR', 'Unable to compute SHA-256 checksum for uploaded file.', 500);
        }

        return [
            'file_path' => $relativePath,
            'original_filename' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $size,
            'checksum' => $checksum,
        ];
    }

    public function verifyIntegrity(SignDocument $document): void
    {
        $fullPath = $this->absolutePath($document->file_path);

        if (! is_file($fullPath)) {
            throw new SignDomainException(
                'FILE_INTEGRITY_MISMATCH',
                'Document source file is missing from private storage.',
                409
            );
        }

        $actualChecksum = hash_file('sha256', $fullPath);

        if ($actualChecksum === false || ! hash_equals(strtolower($document->checksum), strtolower($actualChecksum))) {
            throw new SignDomainException(
                'FILE_INTEGRITY_MISMATCH',
                'Document file checksum does not match the locked SHA-256 digest.',
                409
            );
        }
    }

    public function delete(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $fullPath = $this->absolutePath($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public function absolutePath(string $relativePath): string
    {
        return storage_path('app/private/'.ltrim($relativePath, '/'));
    }
}

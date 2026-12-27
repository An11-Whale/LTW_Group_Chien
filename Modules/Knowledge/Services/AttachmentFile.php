<?php

namespace Modules\Knowledge\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class AttachmentFile
{
    public function inspect(UploadedFile $file): array
    {
        $name = $file->getClientOriginalName();
        if (!$file->isValid() || !$file->getSize() || $file->getSize() > 1048576
            || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 160
            || preg_match('/[\pC\/\\\\":*?<>|]|^\.|[. ]$/u', $name)) {
            throw ValidationException::withMessages(['file'=>'Kiểm tra tên tệp và dung lượng từ 1 byte đến 1 MiB.']);
        }
        $bytes = $file->get();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $type = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'txt', 'md' => in_array($mime, ['text/plain', 'text/markdown'], true)
                && mb_check_encoding($bytes, 'UTF-8') && !str_contains($bytes, "\0") ? 'text/plain' : null,
            'pdf' => $mime === 'application/pdf' && str_starts_with($bytes, '%PDF-')
                && str_contains(substr($bytes, -1024), '%%EOF') ? 'application/pdf' : null,
            'jpg', 'jpeg' => $mime === 'image/jpeg' && @getimagesizefromstring($bytes) !== false ? 'image/jpeg' : null,
            'png' => $mime === 'image/png' && @getimagesizefromstring($bytes) !== false ? 'image/png' : null,
            'docx' => $this->isWordDocument($file)
                ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : null,
            default => null,
        };
        if (!$type) {
            throw ValidationException::withMessages(['file'=>'Chọn đúng định dạng TXT/MD UTF-8, PDF, DOCX, JPEG hoặc PNG.']);
        }

        return [$name, $type, $bytes];
    }

    private function isWordDocument(UploadedFile $file): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath(), ZipArchive::RDONLY) !== true) {
            return false;
        }
        try {
            // Chỉ đọc phần đầu, không giải nén tài liệu vào hệ thống tệp.
            $types = $zip->getFromName('[Content_Types].xml', 65536);
            $body = $zip->getFromName('word/document.xml', 4096);

            return is_string($types) && is_string($body)
                && str_contains($types, 'wordprocessingml.document.main+xml')
                && str_contains($body, '<w:document')
                && $zip->locateName('word/vbaProject.bin', ZipArchive::FL_NOCASE) === false;
        } finally {
            $zip->close();
        }
    }
}

<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

final class Receipts
{
    public const DISK = 'local';

    public const DIRECTORY = 'receipts';

    public const MAX_KILOBYTES = 10240;

    public const TYPES = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
    ];

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    public static function mimeType(string $path): ?string
    {
        return self::TYPES[pathinfo($path, PATHINFO_EXTENSION)] ?? null;
    }

    public static function extension(string $mimeType): string
    {
        return (string) array_search($mimeType, self::TYPES, true);
    }
}

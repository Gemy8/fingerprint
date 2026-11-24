<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait DeletesUploadedFiles
{
    protected static function bootDeletesUploadedFiles(): void
    {
        static::updated(function ($model): void {
            foreach ($model->uploadedFileAttributes() as $attribute) {
                if (! $model->wasChanged($attribute)) {
                    continue;
                }

                $originalPath = $model->getOriginal($attribute);
                $currentPath = $model->getAttribute($attribute);

                if ($originalPath && $originalPath !== $currentPath) {
                    static::deleteStoredFile($originalPath);
                }
            }
        });

        static::deleted(function ($model): void {
            foreach ($model->uploadedFileAttributes() as $attribute) {
                $path = $model->getAttribute($attribute);

                if ($path) {
                    static::deleteStoredFile($path);
                }
            }
        });
    }

    protected function uploadedFileAttributes(): array
    {
        return property_exists($this, 'uploadedFileAttributes')
            ? $this->uploadedFileAttributes
            : [];
    }

    protected static function deleteStoredFile(string $path): void
    {
        if ($path === '' || str_contains($path, '://') || str_starts_with($path, '/')) {
            return;
        }

        $disk = config('filament.default_filesystem_disk', config('filesystems.default'));

        Storage::disk($disk)->delete($path);
    }
}

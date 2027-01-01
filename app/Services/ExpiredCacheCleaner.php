<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/** Laravel süresi dolan önbellek dosyalarını silmez; ziyaretçi başına dosya açıldığı için disk dolmasın. */
class ExpiredCacheCleaner
{
    public function clean(): int
    {
        $path = config('cache.stores.file.path');
        $deleted = 0;

        if (! is_dir($path)) {
            return 0;
        }

        foreach (File::allFiles($path) as $file) {
            // Dosya, 10 haneli bitiş zamanıyla başlar.
            $expires = (string) @file_get_contents($file->getPathname(), length: 10);

            if (preg_match('/^\d{10}$/', $expires) && (int) $expires < now()->getTimestamp()) {
                $deleted += (int) @unlink($file->getPathname());
            }
        }

        return $deleted;
    }
}

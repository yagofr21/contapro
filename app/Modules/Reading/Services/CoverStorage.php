<?php

namespace App\Modules\Reading\Services;

use App\Models\User;
use App\Modules\Reading\Models\Book;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/** Guarda as capas no disco privado, separadas por pessoa. */
class CoverStorage
{
    private const array EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function put(Book $book, string $contents): void
    {
        $image = @getimagesizefromstring($contents);
        $extension = self::EXTENSIONS[$image === false ? '' : $image['mime']] ?? throw new InvalidArgumentException('Escolha uma imagem JPG, PNG ou WebP.');
        $path = self::folder($book->user_id)."/{$book->id}-".substr(sha1($contents), 0, 16).".$extension";
        $previous = $book->cover_path;
        if (! Storage::put($path, $contents)) {
            throw new InvalidArgumentException('Não foi possível guardar a capa. Tente novamente.');
        }
        $book->update(['cover_path' => $path]);
        if ($previous !== null && $previous !== $path) {
            Storage::delete($previous);
        }
    }

    public function delete(Book $book): void
    {
        if ($book->cover_path !== null) {
            Storage::delete($book->cover_path);
        }
    }

    public function deleteAll(User $user): void
    {
        Storage::deleteDirectory(self::folder($user->id));
    }

    private static function folder(int $userId): string
    {
        return "reading/covers/$userId";
    }
}

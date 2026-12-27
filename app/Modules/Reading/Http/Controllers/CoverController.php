<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Modules\Reading\Services\CoverStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoverController extends ReadingController
{
    public function show(Request $request, int $book): StreamedResponse
    {
        $path = $this->findBook($request->user(), $book)->cover_path;
        abort_unless($path !== null && Storage::exists($path), 404);

        return Storage::response($path, headers: ['Cache-Control' => 'private, max-age=604800']);
    }

    public function store(Request $request, int $book, CoverStorage $covers): RedirectResponse
    {
        $model = $this->findBook($request->user(), $book);
        $message = 'Escolha uma imagem JPG, PNG ou WebP de até 2 MB e 6.000 pixels por lado.';
        $request->validate(['cover' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000']], ['cover.*' => $message]);
        $covers->put($model, (string) $request->file('cover')->get());

        return back()->with('success', 'Capa atualizada.');
    }
}

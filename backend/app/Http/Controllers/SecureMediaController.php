<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\URL;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SecureMediaController extends Controller
{
    public function show(Media $media): BinaryFileResponse
    {
        abort_unless(str_ends_with($media->collection_name, '_pending'), 404);

        return response()->file($media->getPath());
    }

    public static function url(Media $media): string
    {
        return URL::temporarySignedRoute('mediji.pregled', now()->addHours(6), ['media' => $media->id]);
    }
}

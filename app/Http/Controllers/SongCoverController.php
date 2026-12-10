<?php

namespace App\Http\Controllers;

use App\Models\Song;
use App\Services\SongCover;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The cover art behind the player. A song without one answers 204: the card stays flat. */
class SongCoverController extends Controller
{
    public function __invoke(Song $song, SongCover $covers): BinaryFileResponse|Response
    {
        abort_unless(is_file($song->localPath()), 404);

        $cover = $covers->find($song);

        if ($cover === null) {
            return response()->noContent();
        }

        return response()->file($cover['path'], [
            'Content-Type' => $cover['mime'],
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}

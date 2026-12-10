<?php

namespace App\Http\Controllers;

use App\Exceptions\AudioNotPlayable;
use App\Models\Song;
use App\Services\WaveformPeaks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** The waveform the player draws. Without one (no ffmpeg, a file it cannot decode) it answers 204. */
class SongPeaksController extends Controller
{
    public function __invoke(Song $song, WaveformPeaks $waveform): JsonResponse|Response
    {
        abort_unless(is_file($song->localPath()), 404);

        try {
            return response()->json($waveform->peaks($song))->setCache(['private' => true, 'max_age' => 86400]);
        } catch (AudioNotPlayable $exception) {
            report($exception);

            return response()->noContent();
        }
    }
}

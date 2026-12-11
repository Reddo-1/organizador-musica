<?php

namespace App\Models;

use Database\Factories\CueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A memory cue, hot cue or loop of a song, as rekordbox has it. Times are in seconds. */
#[Fillable(['hot_cue', 'type', 'name', 'start', 'end', 'color'])]
class Cue extends Model
{
    /** @use HasFactory<CueFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['hot_cue' => 'integer', 'start' => 'float', 'end' => 'float'];
    }

    /** @return BelongsTo<Song, $this> */
    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    /** "A" to "H" for a hot cue, null for a memory cue. */
    public function letter(): ?string
    {
        return $this->hot_cue === null ? null : chr(ord('A') + $this->hot_cue);
    }
}

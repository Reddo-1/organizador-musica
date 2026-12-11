/*
 * The audio player (SPEC §8, Fase 11), shared by the song card and Biblioteca's dock: an <audio>
 * element drawn by wavesurfer.js over the peaks the server computes. wavesurfer is only downloaded
 * on the pages that have a player.
 */

const VOLUME_KEY = 'app.player.volume';
const AUTOPLAY_KEY = 'app.player.autoplay';

// Where the slider stands the first time. The volume is its square, so the low end has finer steps.
const FIRST_VOLUME = 0.25;

// Bars of the flat line drawn while there is no waveform.
const FLAT = 400;

// Space is left to these: it is how they are ticked.
const TICKABLE = 'input[type=checkbox], [role=switch]';

// While the focus is in one of these, no shortcut acts.
const TYPING = [
    'textarea',
    'select',
    '[contenteditable=true]',
    '[role=combobox]',
    '[role=listbox]',
    '[role=slider]',
    'input:not([type=radio]):not([type=checkbox]):not([type=button]):not([type=submit])',
].join(',');

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

// Black or white, whichever reads better on the colour of a cue (WCAG relative luminance).
const inkOn = (hex) => {
    const [r, g, b] = [1, 3, 5].map((start) => {
        const channel = Number.parseInt(hex.slice(start, start + 2), 16) / 255;

        return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.179 ? '#000000' : '#ffffff';
};

const storedVolume = () => {
    const stored = Number.parseFloat(localStorage.getItem(VOLUME_KEY));

    return Number.isFinite(stored) ? clamp(stored, 0, 1) : FIRST_VOLUME;
};

const clock = (seconds) => {
    const total = Math.max(0, Math.floor(seconds || 0));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const rest = String(total % 60).padStart(2, '0');

    return hours > 0 ? `${hours}:${String(minutes).padStart(2, '0')}:${rest}` : `${minutes}:${rest}`;
};

const player = ({ compact = false } = {}) => {
    // Kept out of Alpine's reactive data: a proxy around these instances would break them.
    let audio = null;
    let wave = null;
    let themeWatcher = null;
    let destroyed = false;
    let wantsPlay = false;
    let retried = false;
    let drawn = null; // what the waveform shows: { peaks, duration }

    return {
        compact,
        song: null,
        playing: false,
        failed: false, // neither the file nor its ffmpeg version can be played
        time: 0,
        length: 0,
        volume: storedVolume(),
        autoplay: localStorage.getItem(AUTOPLAY_KEY) !== '0',

        init() {
            audio = this.$refs.audio ?? null;

            // The card says why a song cannot be played instead of drawing the controls.
            if (!audio) {
                return;
            }

            audio.volume = this.volume ** 2;

            audio.addEventListener('play', () => this.setPlaying(true));
            audio.addEventListener('pause', () => this.setPlaying(false));
            audio.addEventListener('ended', () => this.setPlaying(false));
            audio.addEventListener('timeupdate', () => (this.time = audio.currentTime));
            audio.addEventListener('durationchange', () => this.readLength());
            audio.addEventListener('error', () => this.retry());

            if (this.compact) {
                Alpine.store('appDock', { id: null, playing: false });
            } else {
                const root = this.$root;
                this.open(JSON.parse(root.dataset.song), root.dataset.autoplay === '1' && this.autoplay);
            }

            this.draw();
        },

        destroy() {
            destroyed = true;
            themeWatcher?.disconnect();
            wave?.destroy();
            this.stop();
        },

        // Load a song and, if asked, start it.
        open(song, play) {
            this.song = song;
            this.$refs.wave.classList.remove('is-late');
            this.failed = false;
            this.time = 0;
            this.length = song.duration ?? 0;
            retried = false;
            drawn = { peaks: null, duration: song.duration };

            // A converted file is not transcoded until it is asked for.
            audio.preload = song.status === 'native' ? 'metadata' : 'none';
            audio.src = song.src;

            this.render();

            if (play) {
                this.play();
            }

            this.fetchPeaks(song);
        },

        // Biblioteca's ▶: the song that is already loaded toggles, any other one starts.
        show(song) {
            if (this.song?.id === song.id) {
                this.toggle();

                return;
            }

            Alpine.store('appDock').id = song.id;
            this.open(song, true);
        },

        close() {
            this.stop();
            this.song = null;
            Alpine.store('appDock').id = null;
        },

        stop() {
            wantsPlay = false;

            if (audio) {
                audio.pause();
                audio.removeAttribute('src');
                audio.load();
            }
        },

        play() {
            wantsPlay = true;

            // Rejected when the browser blocks it or the source fails; the error event retries.
            audio.play().catch(() => {});
        },

        toggle() {
            if (audio.paused) {
                this.play();

                return;
            }

            wantsPlay = false;
            audio.pause();
        },

        // A browser may know the container but not the codec (ALAC in .m4a): retry through ffmpeg.
        retry() {
            if (!audio.getAttribute('src')) {
                return;
            }

            if (retried || !this.song?.retry) {
                this.failed = true;

                return;
            }

            retried = true;
            audio.src = this.song.retry;
            audio.load();

            if (wantsPlay) {
                this.play();
            }
        },

        setPlaying(playing) {
            this.playing = playing;

            if (this.compact) {
                Alpine.store('appDock').playing = playing;
            }
        },

        readLength() {
            if (Number.isFinite(audio.duration) && audio.duration > 0) {
                this.length = audio.duration;
            }
        },

        setVolume(value) {
            this.volume = clamp(Number(value), 0, 1);
            audio.volume = this.volume ** 2;
            localStorage.setItem(VOLUME_KEY, String(this.volume));
        },

        toggleAutoplay() {
            this.autoplay = !this.autoplay;
            localStorage.setItem(AUTOPLAY_KEY, this.autoplay ? '1' : '0');
        },

        // ← and →: the card keeps its figure up to date, as the BPM can be edited under it.
        jump(direction) {
            const seconds = Number(this.$root.dataset.skip) || this.song?.skip || 10;

            this.seek(audio.currentTime + direction * seconds);
        },

        seek(position) {
            const end = this.length || audio.duration || 0;
            const target = clamp(position, 0, end > 0 ? end : Infinity);

            wave ? wave.setTime(target) : (audio.currentTime = target);
            this.time = target;
        },

        // Shift+← and Shift+→: the cue after, or before, where it is. Going back leaves half a second
        // of margin, so a second press right after landing on a cue reaches the one before it.
        jumpToCue(direction) {
            const now = audio.currentTime;
            const starts = this.song.cues.map((cue) => cue.at);
            const target =
                direction > 0 ? starts.find((at) => at > now + 0.05) : starts.filter((at) => at < now - 0.5).pop();

            if (target !== undefined) {
                this.seek(target);
            }
        },

        // Where a cue goes, as shares of the song's length, and its colour from rekordbox.
        cueStyle(cue) {
            const share = (seconds) => clamp((seconds / this.length) * 100, 0, 100);
            const at = share(cue.at);

            return [
                `--at: ${at}%`,
                cue.end ? `--span: ${share(cue.end) - at}%` : '',
                cue.color ? `--cue: ${cue.color}; --cue-ink: ${inkOn(cue.color)}` : '',
            ].join('; ');
        },

        listens(event) {
            return (
                this.song !== null &&
                audio !== null &&
                this.$root.getClientRects().length > 0 &&
                !event.target.closest?.(TYPING) &&
                !document.querySelector('.fi-modal.fi-modal-open')
            );
        },

        // Space plays and pauses; ← → jump, with Shift from cue to cue. They act wherever the focus
        // is, except while typing.
        key(event) {
            const space = event.code === 'Space';

            if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            if ((!space && event.code !== 'ArrowLeft' && event.code !== 'ArrowRight') || !this.listens(event)) {
                return;
            }

            if (space && event.target.closest?.(TICKABLE)) {
                return;
            }

            const toCue = !space && event.shiftKey;

            if (toCue && !this.song.cues?.length) {
                return;
            }

            event.preventDefault();

            if (space) {
                if (!event.repeat) {
                    this.toggle();
                }

                return;
            }

            const direction = event.code === 'ArrowRight' ? 1 : -1;

            toCue ? this.jumpToCue(direction) : this.jump(direction);
        },

        // A focused button is "clicked" when Space is released: keep that from happening too.
        keyup(event) {
            if (event.code === 'Space' && this.listens(event) && !event.target.closest?.(TICKABLE)) {
                event.preventDefault();
            }
        },

        clock,

        async draw() {
            const { default: WaveSurfer } = await import('wavesurfer.js');

            if (destroyed) {
                return;
            }

            // The peaks go with the song from the start: without them wavesurfer would download the
            // whole file to decode it, and swap the audio element's source for a copy.
            wave = WaveSurfer.create({
                ...(this.song ? { url: audio.src, peaks: this.bars(), duration: drawn.duration || undefined } : {}),
                container: this.$refs.wave,
                media: audio,
                height: this.compact ? 32 : 72,
                barWidth: 2,
                barGap: 1,
                barRadius: 2,
                cursorWidth: 0,
                dragToSeek: true,
                normalize: true,
                ...this.colours(),
            });

            themeWatcher = new MutationObserver(() => wave.setOptions(this.colours()));
            themeWatcher.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },

        colours() {
            const styles = getComputedStyle(this.$root);

            return {
                waveColor: styles.getPropertyValue('--app-wave').trim(),
                progressColor: styles.getPropertyValue('--primary-500').trim(),
            };
        },

        // The peaks once they are here; a flat line, which can be clicked too, until then.
        bars() {
            return [drawn.peaks ?? new Array(FLAT).fill(0)];
        },

        // Always with the element's current source (it may be the ffmpeg retry), so it is not reset.
        render() {
            if (!wave || !this.song) {
                return;
            }

            wave.load(audio.src, this.bars(), drawn.duration || undefined).catch(() => {});
        },

        async fetchPeaks(song) {
            if (!song.peaks) {
                return;
            }

            const asked = performance.now();

            // 204 when they cannot be computed (no ffmpeg): the flat line stays.
            const response = await fetch(song.peaks).catch(() => null);

            if (response?.status !== 200) {
                return;
            }

            const { duration, peaks } = await response.json();

            if (destroyed || this.song?.id !== song.id) {
                return;
            }

            drawn = { peaks: peaks.map((peak) => peak / 255), duration };
            this.render();

            // Fade in only a waveform that kept you waiting: a stored one is there at once, as it
            // should be when songs change with the keyboard.
            this.$refs.wave.classList.toggle('is-late', performance.now() - asked > 200);
        },
    };
};

const register = () => window.Alpine.data('appPlayer', player);

window.Alpine ? register() : document.addEventListener('alpine:init', register, { once: true });

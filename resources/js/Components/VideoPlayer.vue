<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import videojs from 'video.js';
import 'video.js/dist/video-js.css';

const props = defineProps({
    source: { type: String, default: 'direct' },
    url: { type: String, default: '' },
    controls: { type: Boolean, default: true },
    playbackState: { type: Object, default: null },
});
const emit = defineEmits(['playback-change', 'sync-blocked', 'sync-started']);

const videoElement = ref(null);
let player = null;
let setupToken = 0;
let applyingRemoteState = false;
let lastPositionReport = 0;

function reportPlayback() {
    if (!player || applyingRemoteState || !props.controls || player.isDisposed()) return;
    emit('playback-change', {
        status: player.paused() ? 'paused' : 'playing',
        position: Number(player.currentTime()) || 0,
    });
}

function reportPosition() {
    if (!player || applyingRemoteState || !props.controls || player.isDisposed()) return;
    const now = Date.now();
    if (now - lastPositionReport < 4000) return;
    lastPositionReport = now;
    reportPlayback();
}

async function applyPlaybackState(state) {
    if (!player || !state || props.controls || player.isDisposed()) return;
    // A pause should take effect immediately. For play, wait until the source
    // can decode media before seeking; repeated seeks while a file is buffering
    // can keep resetting the browser's loading position forever.
    if (state.status !== 'playing') {
        if (player.readyState() >= 1 && !player.paused()) player.pause();
        return;
    }
    if (player.readyState() < 2 || player.seeking()) return;

    applyingRemoteState = true;
    try {
        const duration = player.duration();
        let target = Math.max(0, Number(state.position) || 0);
        if (Number.isFinite(duration) && duration > 0) {
            target = Math.min(target, Math.max(0, duration - 0.25));
            if (Math.abs(player.currentTime() - target) > 1.5) {
                player.currentTime(target);
                return;
            }
        }
        if (player.paused()) await player.play();
    } catch {
        emit('sync-blocked');
    } finally {
        window.setTimeout(() => { applyingRemoteState = false; }, 100);
    }
}

function retryRemotePlayback() {
    if (props.controls || !props.playbackState || props.playbackState.status !== 'playing') return;
    applyPlaybackState(props.playbackState);
}

function reportRemotePlaybackStarted() {
    if (!props.controls) emit('sync-started');
}

function bindPlaybackEvents() {
    if (!player) return;
    player.off('play', reportPlayback);
    player.off('pause', reportPlayback);
    player.off('seeked', reportPlayback);
    player.off('timeupdate', reportPosition);
    player.on('play', reportPlayback);
    player.on('pause', reportPlayback);
    player.on('seeked', reportPlayback);
    player.on('timeupdate', reportPosition);
    player.on('loadedmetadata', retryRemotePlayback);
    player.on('canplay', retryRemotePlayback);
    player.on('seeked', retryRemotePlayback);
    player.on('playing', reportRemotePlaybackStarted);
}

const isNativeSource = computed(() => ['direct', 'hls'].includes(props.source));

const embedUrl = computed(() => {
    if (!props.url || isNativeSource.value) return '';

    try {
        const parsed = new URL(props.url.trim());
        if (!['http:', 'https:'].includes(parsed.protocol)) return '';

        const host = parsed.hostname.replace(/^www\./, '');

        if (props.source === 'youtube') {
            if (!['youtube.com', 'm.youtube.com', 'youtu.be'].includes(host)) return '';
            const id = host === 'youtu.be'
                ? parsed.pathname.slice(1).split('/')[0]
                : parsed.searchParams.get('v') || parsed.pathname.split('/embed/')[1]?.split('/')[0];
            return id ? `https://www.youtube.com/embed/${encodeURIComponent(id)}` : '';
        }

        if (props.source === 'vimeo') {
            if (!['vimeo.com', 'player.vimeo.com'].includes(host)) return '';
            const id = parsed.pathname.match(/\d+/)?.[0];
            return id ? `https://player.vimeo.com/video/${id}` : '';
        }

        if (props.source === 'embed') {
            return parsed.href;
        }

        return '';
    } catch {
        return '';
    }
});

function getMimeType(rawUrl) {
    if (props.source === 'hls') return 'application/x-mpegURL';
    const cleanPath = rawUrl.split('?')[0].toLowerCase();
    return cleanPath.endsWith('.webm') ? 'video/webm' : 'video/mp4';
}

function destroyPlayer() {
    if (player && !player.isDisposed()) {
        player.dispose();
    }
    player = null;
}

async function setupPlayer() {
    const token = ++setupToken;

    if (!isNativeSource.value) {
        destroyPlayer();
        return;
    }

    await nextTick();
    if (token !== setupToken || !videoElement.value) return;

    if (!player || player.isDisposed()) {
        player = videojs(videoElement.value, {
            controls: props.controls,
            responsive: true,
            fluid: true,
            preload: 'metadata',
            autoplay: false,
            playbackRates: [1, 1.25, 1.5, 1.75, 2],
        });
        bindPlaybackEvents();
    }

    player.controls(props.controls);

    const trimmedUrl = props.url?.trim();
    if (!trimmedUrl) {
        player.reset();
        return;
    }

    try {
        const parsed = new URL(trimmedUrl);
        if (!['http:', 'https:'].includes(parsed.protocol)) {
            player.reset();
            return;
        }
        player.src({
            src: trimmedUrl,
            type: getMimeType(trimmedUrl),
        });
        if (!props.controls) {
            player.one('loadedmetadata', () => applyPlaybackState(props.playbackState));
            applyPlaybackState(props.playbackState);
        }
    } catch {
        player.reset();
    }
}

function resumePlayback() {
    if (!player || player.isDisposed()) return Promise.resolve(false);
    try {
        // Call play directly from the click handler so the browser recognizes
        // the guest's gesture and does not block playback as autoplay.
        const playRequest = player.play();
        return new Promise((resolve) => {
            const timer = window.setTimeout(() => resolve(false), 8000);
            Promise.resolve(playRequest).then((started) => {
                window.clearTimeout(timer);
                resolve(started !== false);
            }).catch(() => {
                window.clearTimeout(timer);
                resolve(false);
            });
        });
    } catch {
        return Promise.resolve(false);
    }
}

defineExpose({ resumePlayback });

watch(() => [props.source, props.url, props.controls], setupPlayer);
watch(() => props.playbackState, (state) => applyPlaybackState(state), { deep: true });
onMounted(setupPlayer);
onBeforeUnmount(() => {
    setupToken++;
    destroyPlayer();
});
</script>

<template>
    <div class="cine-player" :class="{ 'guest-player': !controls }">
        <video v-if="isNativeSource" ref="videoElement" class="video-js vjs-big-play-centered" playsinline />

        <iframe v-else-if="embedUrl" :src="embedUrl" class="player-frame"
            allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen />

        <div v-else class="player-placeholder">
            <span>▶</span>
            <p>Enter a valid video URL to preview</p>
        </div>
    </div>
</template>

<style scoped>
.cine-player {
    width: 100%;
    aspect-ratio: 16 / 9;
    background: #050509;
    overflow: hidden;
    border-radius: 12px;
}

.cine-player :deep(.video-js),
.player-frame {
    width: 100%;
    height: 100%;
}

.guest-player :deep(.vjs-big-play-button) {
    display: none;
}

.player-frame {
    border: 0;
}

.player-placeholder {
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    color: #999;
    font-size: 13px;
}

.player-placeholder p {
    margin: 0;
}
</style>

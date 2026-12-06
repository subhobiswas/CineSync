<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import VideoPlayer from '@/Components/VideoPlayer.vue';
import { toast } from 'vue-sonner';

defineOptions({ layout: AppLayout });

const props = defineProps({
    room: { type: Object, required: true },
    isHost: { type: Boolean, default: false },
    authUser: { type: Object, default: null },
    participants: { type: Array, default: () => [] },
    pendingParticipants: { type: Array, default: () => [] },
});

const activeTab = ref('people');
const copied = ref(false);
const localRequests = ref([...props.pendingParticipants]);
const localParticipants = ref([...props.participants]);
const videoPlayer = ref(null);
const needsPlaybackGesture = ref(false);
const playbackStarting = ref(false);
const playback = ref({
    status: props.room.playback_status || 'paused',
    position: Number(props.room.current_position) || 0,
});
const videoSource = computed(() => props.room.video_source || 'direct');
const roomCode = props.room.room_unique_id;
const roomUrl = typeof window === 'undefined' ? '' : window.location.href;
const supportsPlaybackSync = computed(() => ['direct', 'hls'].includes(videoSource.value));
const playbackLabel = computed(() => playback.value.status === 'playing' ? 'Playing together' : 'Paused by host');

let playbackTimer = null;
let playbackWriteQueue = Promise.resolve();
let playbackRequestPending = false;

async function copyInvite() {
    try {
        await navigator.clipboard.writeText(roomUrl);
        copied.value = true;
        toast.success('Room link copied');
        window.setTimeout(() => { copied.value = false; }, 1600);
    } catch {
        toast.error('Copy the link from your browser address bar.');
    }
}

function decideRequest(request, approved) {
    localRequests.value = localRequests.value.filter((item) => item.id !== request.id);
    if (approved) localParticipants.value.push({ ...request, status: 'approved' });
}

async function refreshPlayback() {
    if (props.isHost || playbackRequestPending) return;
    playbackRequestPending = true;
    try {
        const { data } = await axios.get(`/rooms/${roomCode}/playback`);
        playback.value = data;
    } catch {
        // Keep the last known playback state if the connection drops briefly.
    } finally {
        playbackRequestPending = false;
    }
}

async function publishPlayback(state) {
    if (!props.isHost || !supportsPlaybackSync.value) return;
    playback.value = state;
    playbackWriteQueue = playbackWriteQueue
        .then(() => axios.post(`/rooms/${roomCode}/playback`, state))
        .catch(() => toast.error('Playback could not sync. Check your connection.'));
    await playbackWriteQueue;
}

async function resumeGuestPlayback() {
    playbackStarting.value = true;
    const started = await videoPlayer.value?.resumePlayback();
    playbackStarting.value = false;
    if (started) needsPlaybackGesture.value = false;
    else toast('The video is still loading. Try again when it is ready.');
}

onMounted(() => {
    if (!props.isHost) {
        refreshPlayback();
        playbackTimer = window.setInterval(refreshPlayback, 1200);
    }
});

onBeforeUnmount(() => {
    if (playbackTimer) window.clearInterval(playbackTimer);
});
</script>

<template>
    <main class="watch-page">
        <div class="watch-shell">
            <header class="room-heading">
                <div>
                    <Link href="/" class="back-link">← Back to rooms</Link>
                    <span class="eyebrow">CINESYNC WATCH PARTY</span>
                    <h1>{{ room.name }}</h1>
                </div>
                <button class="invite-button" type="button" @click="copyInvite">
                    {{ copied ? 'Copied!' : '↗ Invite friends' }}
                </button>
            </header>

            <div class="watch-grid">
                <section class="main-column">
                    <div class="player-card">
                        <VideoPlayer ref="videoPlayer" :source="videoSource" :url="room.video_url || ''"
                            :controls="props.isHost" :playback-state="playback"
                            @playback-change="publishPlayback"
                            @sync-blocked="needsPlaybackGesture = true"
                            @sync-started="needsPlaybackGesture = false" />
                        <div v-if="needsPlaybackGesture && !props.isHost" class="playback-overlay">
                            <strong>Ready to watch?</strong>
                            <span>Tap to start the video in your browser.</span>
                            <button class="primary-button" type="button" :disabled="playbackStarting" @click="resumeGuestPlayback">
                                {{ playbackStarting ? 'Loading video…' : 'Join playback' }}
                            </button>
                        </div>
                        <div class="player-info">
                            <div>
                                <span>{{ props.isHost ? 'HOST CONTROLS' : 'NOW PLAYING' }}</span>
                                <strong>{{ playbackLabel }}</strong>
                            </div>
                            <small>{{ props.isHost ? 'You control playback' : 'Synced with host' }}</small>
                        </div>
                    </div>

                    <div class="hint-card">
                        <strong>{{ props.isHost ? 'You’re hosting this room.' : 'Watching together' }}</strong>
                        <p v-if="supportsPlaybackSync">{{ props.isHost ? 'Use the player controls to start, pause, or seek for everyone.' : 'Playback follows the host so everyone stays in sync.' }}</p>
                        <p v-else>Shared playback controls are available for direct MP4/WebM and HLS video sources.</p>
                    </div>

                    <div class="invite-card">
                        <div><strong>Bring everyone together</strong><p>Share this public room link with your friends.</p></div>
                        <button class="copy-button" type="button" @click="copyInvite">{{ copied ? 'Copied' : 'Copy link' }}</button>
                    </div>
                </section>

                <aside class="side-card">
                    <div class="side-heading">
                        <div><h2>Room activity</h2><p>Hang out while you watch</p></div>
                        <span class="live-tag">LIVE</span>
                    </div>
                    <div class="tabs">
                        <button type="button" :class="{ active: activeTab === 'people' }" @click="activeTab = 'people'">
                            People <span>{{ localParticipants.length + (props.isHost ? 1 : 0) }}</span>
                        </button>
                        <button v-if="props.isHost" type="button" :class="{ active: activeTab === 'requests' }" @click="activeTab = 'requests'">
                            Requests <span>{{ localRequests.length }}</span>
                        </button>
                        <button type="button" :class="{ active: activeTab === 'chat' }" @click="activeTab = 'chat'">Chat</button>
                    </div>

                    <div v-if="activeTab === 'people'" class="activity-list">
                        <div v-if="props.isHost" class="person-row">
                            <span class="avatar">{{ authUser?.name?.charAt(0)?.toUpperCase() || 'H' }}</span>
                            <span>{{ authUser?.name || 'You' }}</span><small>HOST</small>
                        </div>
                        <div v-for="(person, index) in localParticipants" :key="person.id || index" class="person-row">
                            <span class="avatar">{{ (person.display_name || person.name || 'G').charAt(0).toUpperCase() }}</span>
                            <span>{{ person.display_name || person.name || 'Guest' }}</span>
                        </div>
                        <p v-if="!localParticipants.length" class="empty-message">Your guests will appear here.</p>
                    </div>

                    <div v-else-if="activeTab === 'requests'" class="activity-list">
                        <div v-for="(request, index) in localRequests" :key="request.id || index" class="request-row">
                            <span class="avatar">{{ (request.display_name || request.name || 'G').charAt(0).toUpperCase() }}</span>
                            <span>{{ request.display_name || request.name || 'Guest' }}</span>
                            <button type="button" @click="decideRequest(request, true)">Accept</button>
                            <button class="decline" type="button" @click="decideRequest(request, false)">Decline</button>
                        </div>
                        <p v-if="!localRequests.length" class="empty-message">No pending requests.</p>
                    </div>

                    <div v-else class="empty-message chat-message">Chat will be available here.</div>
                </aside>
            </div>

            <footer class="room-footer">ROOM CODE <strong>{{ roomCode }}</strong></footer>
        </div>
    </main>
</template>

<style scoped>
.watch-page { min-height: 70vh; padding: 34px 0 54px; color: #f5f3ff; background: #0b0b12; }
.watch-shell { width: min(1180px, calc(100% - 32px)); margin: auto; }
.room-heading { display: flex; align-items: end; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
.back-link { display: block; margin-bottom: 16px; color: #aaa7bc; text-decoration: none; font-size: 13px; }
.eyebrow { display: block; margin-bottom: 6px; color: #a78bfa; font-size: 10px; font-weight: 700; letter-spacing: 1.4px; }
h1 { margin: 0; font-size: clamp(24px, 4vw, 34px); }
h2 { margin: 0 0 5px; font-size: 17px; }
p { color: #aaa7bc; }
.invite-button, .copy-button { padding: 10px 14px; border: 0; border-radius: 8px; color: white; background: #7c4ee4; font-weight: 650; cursor: pointer; }
.watch-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 18px; }
.player-card, .side-card, .invite-card, .hint-card { overflow: hidden; border: 1px solid #ffffff14; border-radius: 12px; background: #15141e; }
.player-card { padding: 10px; }
.player-card :deep(.cine-player) { border-radius: 8px; }
.player-info { display: flex; justify-content: space-between; align-items: center; padding: 12px 4px 2px; }
.player-info div { display: flex; flex-direction: column; gap: 4px; }
.player-info span { color: #aaa7bc; font-size: 9px; font-weight: 700; letter-spacing: 1px; }
.player-info strong { font-size: 13px; }
.player-info small { color: #c4b5fd; font-size: 11px; }
.playback-overlay { position: absolute; inset: 10px 10px 48px; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 10px; border-radius: 8px; background: #090811df; text-align: center; }
.playback-overlay span { color: #aaa7bc; font-size: 12px; }
.hint-card, .invite-card { margin-top: 14px; padding: 15px; }
.hint-card strong, .invite-card strong { font-size: 13px; }
.hint-card p, .invite-card p { margin: 5px 0 0; font-size: 12px; }
.invite-card { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.copy-button { white-space: nowrap; }
.side-card { align-self: start; }
.side-heading { display: flex; justify-content: space-between; padding: 17px; }
.side-heading p { margin: 0; font-size: 11px; }
.live-tag { align-self: start; padding: 5px 7px; border-radius: 99px; color: #86efac; background: #14532d55; font-size: 9px; font-weight: 700; }
.tabs { display: flex; gap: 15px; padding: 0 16px; border-bottom: 1px solid #ffffff12; }
.tabs button { padding: 11px 0; border: 0; border-bottom: 2px solid transparent; color: #aaa7bc; background: none; font-size: 11px; cursor: pointer; }
.tabs button.active { border-color: #a78bfa; color: white; }
.tabs span { margin-left: 4px; }
.activity-list { padding: 7px 15px; }
.person-row, .request-row { display: flex; align-items: center; gap: 9px; min-height: 48px; border-bottom: 1px solid #ffffff0d; font-size: 12px; }
.person-row:last-child, .request-row:last-child { border-bottom: 0; }
.avatar { display: grid; place-items: center; width: 30px; height: 30px; flex: 0 0 30px; border-radius: 50%; color: #e9ddff; background: #59427d; font-weight: 700; }
.person-row small { margin-left: auto; color: #c4b5fd; font-size: 9px; }
.request-row span:nth-child(2) { flex: 1; }
.request-row button { padding: 6px 7px; border: 0; border-radius: 6px; color: white; background: #6240a6; font-size: 10px; cursor: pointer; }
.request-row .decline { color: #ffc2c8; background: #49252d; }
.empty-message { padding: 16px 4px; margin: 0; color: #aaa7bc; font-size: 12px; text-align: center; }
.chat-message { min-height: 180px; display: grid; place-items: center; }
.room-footer { margin-top: 18px; color: #8e8b9e; font-size: 10px; letter-spacing: .8px; }
.room-footer strong { margin-left: 6px; color: #c4b5fd; }
@media (max-width: 760px) { .watch-grid { grid-template-columns: 1fr; } }
@media (max-width: 480px) { .room-heading { align-items: start; } .room-heading .invite-button { margin-top: 32px; } .invite-card { align-items: start; } }
</style>

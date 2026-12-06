<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import axios from "axios";
import echo from "@/echo";
import AppLayout from "@/Layouts/AppLayout.vue";
import VideoPlayer from "@/Components/VideoPlayer.vue";
import { toast } from "vue-sonner";

defineOptions({ layout: AppLayout });

const props = defineProps({
    room: { type: Object, required: true },
    isHost: { type: Boolean, default: false },
    authUser: { type: Object, default: null },
    participants: { type: Array, default: () => [] },
    pendingParticipants: { type: Array, default: () => [] },
    myParticipant: { type: Object, default: null },
});

const activeTab = ref("people");
const copied = ref(false);
const localRequests = ref([...props.pendingParticipants]);
const localParticipants = ref([...props.participants]);
const myParticipant = ref(props.myParticipant);
const displayName = ref(props.authUser?.name || "");
const joinError = ref("");
const joining = ref(false);
const roomEnded = ref(props.room.status === "ended");
const chatMessages = ref([]);
const chatText = ref("");
const chatError = ref("");
const sendingMessage = ref(false);
const videoPlayer = ref(null);
const needsPlaybackGesture = ref(false);
const playbackStarting = ref(false);
const playback = ref({
    status: props.room.playback_status || "paused",
    position: Number(props.room.current_position) || 0,
});
const videoSource = computed(() => props.room.video_source || "direct");
const roomCode = props.room.room_unique_id;
const roomUrl = typeof window === "undefined" ? "" : window.location.href;
const supportsPlaybackSync = computed(() =>
    ["direct", "hls"].includes(videoSource.value)
);
const playbackLabel = computed(() =>
    playback.value.status === "playing" ? "Playing together" : "Paused by host"
);
const hasRoomAccess = computed(
    () => props.isHost || myParticipant.value?.status === "approved"
);
const waitingForApproval = computed(() => myParticipant.value?.status === "pending");
const isMuted = computed(() => !props.isHost && myParticipant.value?.is_muted);

let playbackTimer = null;
let playbackWriteQueue = Promise.resolve();
let playbackRequestPending = false;
let roomPollTimer = null;
let roomRequestPending = false;
let chatRequestPending = false;
let chatChannel = null;

async function requestToJoin() {
    joining.value = true;
    joinError.value = "";
    try {
        const { data } = await axios.post(`/rooms/${roomCode}/join`, {
            display_name: displayName.value,
        });
        myParticipant.value = data;
        await refreshRoomPeople();
    } catch (error) {
        joinError.value =
            error.response?.data?.errors?.display_name?.[0] ||
            error.response?.data?.message ||
            "Could not join the room. Try again.";
    } finally {
        joining.value = false;
    }
}

async function refreshRoomPeople() {
    if (roomEnded.value) return;
    if (roomRequestPending) return;
    roomRequestPending = true;
    try {
        const { data } = await axios.get(`/rooms/${roomCode}/participants`);
        if (data.room_status === "ended") {
            roomEnded.value = true;
            stopRoomPolling();
            return;
        }
        localParticipants.value = data.participants || [];
        if (props.isHost) localRequests.value = data.pending || [];
        if (!props.isHost && data.me) myParticipant.value = data.me;
    } catch {
        // Keep the last room state during a temporary connection problem.
    } finally {
        roomRequestPending = false;
    }
}

async function copyInvite() {
    try {
        await navigator.clipboard.writeText(roomUrl);
        copied.value = true;
        toast.success("Room link copied");
        window.setTimeout(() => {
            copied.value = false;
        }, 1600);
    } catch {
        toast.error("Copy the link from your browser address bar.");
    }
}

async function decideRequest(request, status) {
    try {
        await axios.post(`/rooms/${roomCode}/participants/${request.id}`, { status });
        await refreshRoomPeople();
        toast.success(
            status === "approved" ? `${request.display_name} accepted` : "Request declined"
        );
    } catch {
        toast.error("Could not update this request.");
    }
}

async function refreshMessages() {
    if (
        roomEnded.value ||
        !hasRoomAccess.value ||
        !props.room.chat_enabled ||
        chatRequestPending
    )
        return;
    chatRequestPending = true;
    try {
        const { data } = await axios.get(`/rooms/${roomCode}/messages`);
        mergeMessages(data);
    } catch {
        // Keep the current messages if the connection drops briefly.
    } finally {
        chatRequestPending = false;
    }
}

function mergeMessages(messages) {
    const merged = new Map();
    [...messages, ...chatMessages.value].forEach((message) => merged.set(message.id, message));
    chatMessages.value = [...merged.values()]
        .sort((a, b) => a.id - b.id)
        .slice(-100);
}

function startChat() {
    if (chatChannel || typeof window === "undefined" || !hasRoomAccess.value || !props.room.chat_enabled || roomEnded.value) return;

    chatChannel = echo.private(`rooms.${roomCode}`)
        .listen(".chat.message.sent", ({ message }) => mergeMessages([message]))
        .listen(".chat.message.deleted", ({ message_id: messageId }) => {
            chatMessages.value = chatMessages.value.filter((message) => message.id !== messageId);
        });

    refreshMessages();
}

function stopChat() {
    if (!chatChannel || typeof window === "undefined") return;
    echo.leave(`rooms.${roomCode}`);
    chatChannel = null;
}

async function sendChatMessage() {
    const message = chatText.value.trim();
    if (!message || sendingMessage.value || isMuted.value) return;

    sendingMessage.value = true;
    chatError.value = "";
    try {
        const { data } = await axios.post(`/rooms/${roomCode}/messages`, { message });
        mergeMessages([data]);
        chatText.value = "";
    } catch (error) {
        chatError.value = error.response?.data?.message || "Message could not be sent.";
    } finally {
        sendingMessage.value = false;
    }
}

async function deleteChatMessage(message) {
    try {
        await axios.delete(`/rooms/${roomCode}/messages/${message.id}`);
        chatMessages.value = chatMessages.value.filter((item) => item.id !== message.id);
    } catch {
        toast.error("Could not remove this message.");
    }
}

async function toggleMute(participant) {
    const muted = !participant.is_muted;
    try {
        await axios.post(`/rooms/${roomCode}/participants/${participant.id}/mute`, { muted });
        await refreshRoomPeople();
        toast.success(
            muted ? `${participant.display_name} muted` : `${participant.display_name} unmuted`
        );
    } catch {
        toast.error("Could not update this participant.");
    }
}

async function endRoom() {
    if (
        !window.confirm(
            "End this watch party for everyone? Guests will no longer be able to watch or chat."
        )
    )
        return;

    try {
        await axios.post(`/rooms/${roomCode}/end`);
        roomEnded.value = true;
        stopRoomPolling();
        toast.success("The room has ended.");
    } catch {
        toast.error("Could not end the room.");
    }
}

function stopRoomPolling() {
    if (roomPollTimer) window.clearInterval(roomPollTimer);
    if (playbackTimer) window.clearInterval(playbackTimer);
    roomPollTimer = null;
    playbackTimer = null;
}

function isOwnMessage(message) {
    return message.participant_id === myParticipant.value?.id;
}

function formatMessageTime(timestamp) {
    return new Date(timestamp).toLocaleTimeString([], {
        hour: "numeric",
        minute: "2-digit",
    });
}

async function refreshPlayback() {
    if (roomEnded.value || props.isHost || playbackRequestPending) return;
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
        .catch(() => toast.error("Playback could not sync. Check your connection."));
    await playbackWriteQueue;
}

async function resumeGuestPlayback() {
    playbackStarting.value = true;
    const started = await videoPlayer.value?.resumePlayback();
    playbackStarting.value = false;
    if (started) needsPlaybackGesture.value = false;
    else toast("The video is still loading. Try again when it is ready.");
}

onMounted(() => {
    if (roomEnded.value) return;
    refreshRoomPeople();
    startChat();
    roomPollTimer = window.setInterval(() => {
        refreshRoomPeople();
    }, 1800);
    if (!props.isHost) {
        refreshPlayback();
        playbackTimer = window.setInterval(refreshPlayback, 1200);
    }
});

watch(
    () => hasRoomAccess.value && props.room.chat_enabled && !roomEnded.value,
    (canChat) => canChat ? startChat() : stopChat(),
);

onBeforeUnmount(() => {
    if (playbackTimer) window.clearInterval(playbackTimer);
    if (roomPollTimer) window.clearInterval(roomPollTimer);
    stopChat();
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
                <button v-if="props.isHost && !roomEnded" class="end-room-button" type="button" @click="endRoom">
                    End room
                </button>
            </header>

            <div v-if="roomEnded" class="ended-card">
                <span class="ended-icon">■</span>
                <span class="join-eyebrow">WATCH PARTY ENDED</span>
                <h2>This room is closed</h2>
                <p>The host ended this room. The video and chat are no longer available.</p>
                <Link href="/" class="ended-link">Back to CineSync</Link>
            </div>
            <div v-else-if="!hasRoomAccess && !waitingForApproval" class="join-card">
                <div class="join-card-heading">
                    <span class="join-room-icon">▶</span>
                    <div>
                        <span class="join-eyebrow">ROOM INVITATION</span>
                        <h2>Join the watch party</h2>
                    </div>
                </div>
                <p class="join-description">
                    Choose the name your friends will see in {{ room.name }}.
                </p>
                <p v-if="myParticipant?.status === 'rejected'" class="error-message">
                    Your last request was declined. You can send a new request.
                </p>
                <form @submit.prevent="requestToJoin">
                    <label for="participant-name">DISPLAY NAME</label>
                    <input id="participant-name" v-model="displayName" minlength="2" maxlength="50" required
                        autocomplete="name" placeholder="e.g. Alex" />
                    <p v-if="joinError" class="error-message">{{ joinError }}</p>
                    <button class="primary-button" type="submit" :disabled="joining">
                        {{
                            joining
                                ? "Sending…"
                                : room.join_mode === "automatic"
                                    ? "Join room"
                        : "Request to join"
                        }}
                    </button>
                </form>
                <div class="approval-note">
                    <span>⌑</span>
                    {{
                        room.join_mode === "automatic"
                            ? "You’ll enter the room right away."
                            : "The host will approve your request before you enter."
                    }}
                </div>
            </div>
            <div v-else-if="waitingForApproval && !props.isHost" class="waiting-card">
                <span class="waiting-icon">…</span>
                <span class="join-eyebrow">REQUEST SENT</span>
                <h2>Waiting for the host</h2>
                <p>
                    {{ displayName }}, your request to join {{ room.name }} is waiting for approval.
                </p>
                <div class="waiting-status">
                    <span></span> The host will see your request in the room
                </div>
            </div>

            <div v-else class="watch-grid">
                <section class="main-column">
                    <div class="player-card">
                        <VideoPlayer ref="videoPlayer" :source="videoSource" :url="room.video_url || ''"
                            :controls="props.isHost" :playback-state="playback" @playback-change="publishPlayback"
                            @sync-blocked="needsPlaybackGesture = true" @sync-started="needsPlaybackGesture = false" />
                        <div v-if="needsPlaybackGesture && !props.isHost" class="playback-overlay">
                            <strong>Ready to watch?</strong>
                            <span>Tap to start the video in your browser.</span>
                            <button class="primary-button" type="button" :disabled="playbackStarting"
                                @click="resumeGuestPlayback">
                                {{ playbackStarting ? "Loading video…" : "Join playback" }}
                            </button>
                        </div>
                        <div class="player-info">
                            <div>
                                <span>{{ props.isHost ? "HOST CONTROLS" : "NOW PLAYING" }}</span>
                                <strong>{{ playbackLabel }}</strong>
                            </div>
                            <small>{{
                                props.isHost ? "You control playback" : "Synced with host"
                                }}</small>
                        </div>
                    </div>

                    <div class="invite-card">
                        <div>
                            <strong>Bring everyone together</strong>
                            <p>Share this public room link with your friends.</p>
                        </div>
                        <button class="copy-button" type="button" @click="copyInvite">
                            {{ copied ? "Copied" : "Copy link" }}
                        </button>
                    </div>
                </section>

                <aside class="side-card">
                    <div class="side-heading">
                        <div>
                            <h2>{{ activeTab === "chat" ? "Room chat" : "Room activity" }}</h2>
                            <p>
                                {{
                                    activeTab === "chat"
                                        ? "Messages for everyone in the room"
                                        : "Hang out while you watch"
                                }}
                            </p>
                        </div>
                        <span class="live-tag">LIVE</span>
                    </div>
                    <div class="tabs">
                        <button type="button" :class="{ active: activeTab === 'people' }" @click="activeTab = 'people'">
                            People <span>{{ localParticipants.length }}</span>
                        </button>
                        <button v-if="props.isHost" type="button" :class="{ active: activeTab === 'requests' }"
                            @click="activeTab = 'requests'">
                            Requests <span>{{ localRequests.length }}</span>
                        </button>
                        <button type="button" :class="{ active: activeTab === 'chat' }" @click="activeTab = 'chat'">
                            Chat
                        </button>
                    </div>

                    <div v-if="activeTab === 'people'" class="activity-list">
                        <div v-for="(person, index) in localParticipants" :key="person.id || index" class="person-row">
                            <span class="avatar">{{
                                (person.display_name || person.name || "G").charAt(0).toUpperCase()
                                }}</span>
                            <span class="person-name">{{
                                person.display_name || person.name || "Guest"
                                }}</span>
                            <small v-if="person.is_host">HOST</small>
                            <span v-else-if="person.is_muted" class="muted-label">MUTED</span>
                            <button v-if="props.isHost && !person.is_host" class="mute-button" type="button"
                                @click="toggleMute(person)">
                                {{ person.is_muted ? "Unmute" : "Mute" }}
                            </button>
                        </div>
                        <p v-if="!localParticipants.length" class="empty-message">
                            Your guests will appear here.
                        </p>
                    </div>

                    <div v-else-if="activeTab === 'requests'" class="activity-list">
                        <div v-for="(request, index) in localRequests" :key="request.id || index" class="request-row">
                            <span class="avatar">{{
                                (request.display_name || request.name || "G").charAt(0).toUpperCase()
                                }}</span>
                            <span>{{ request.display_name || request.name || "Guest" }}</span>
                            <button type="button" @click="decideRequest(request, 'approved')">
                                Accept
                            </button>
                            <button class="decline" type="button" @click="decideRequest(request, 'rejected')">
                                Decline
                            </button>
                        </div>
                        <p v-if="!localRequests.length" class="empty-message">No pending requests.</p>
                    </div>

                    <div v-else class="chat-panel">
                        <div v-if="!room.chat_enabled" class="empty-message chat-message">
                            Chat is disabled.
                        </div>
                        <template v-else>
                            <div class="chat-messages">
                                <div v-for="message in chatMessages" :key="message.id" class="message-row"
                                    :class="{ mine: isOwnMessage(message) }">
                                    <div class="message-header">
                                        <strong>{{ message.sender_name }}</strong>
                                        <time :datetime="message.timestamp">{{
                                            formatMessageTime(message.timestamp)
                                            }}</time>
                                        <button v-if="props.isHost" type="button" class="delete-message"
                                            :aria-label="`Delete message from ${message.sender_name}`"
                                            @click="deleteChatMessage(message)">
                                            ×
                                        </button>
                                    </div>
                                    <p>{{ message.message }}</p>
                                </div>
                                <p v-if="!chatMessages.length" class="empty-message">
                                    No messages yet. Say hello.
                                </p>
                            </div>

                            <p v-if="isMuted" class="muted-notice">You have been muted by the host.</p>
                            <form v-else class="chat-form" @submit.prevent="sendChatMessage">
                                <input v-model="chatText" maxlength="1000" placeholder="Write a message…"
                                    aria-label="Chat message" />
                                <button type="submit" :disabled="sendingMessage || !chatText.trim()">
                                    {{ sendingMessage ? "Sending" : "Send" }}
                                </button>
                            </form>
                            <p v-if="chatError" class="error-message">{{ chatError }}</p>
                        </template>
                    </div>
                </aside>
            </div>

            <footer class="room-footer">
                ROOM CODE <strong>{{ roomCode }}</strong>
            </footer>
        </div>
    </main>
</template>

<style scoped>
.watch-page {
    min-height: 88vh;
    padding: 34px 0 54px;
    color: #f5f3ff;
    background: #0b0b12;
}

.watch-shell {
    width: min(1280px, calc(100% - 32px));
    margin: auto;
}

.room-heading {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
}

.back-link {
    display: block;
    margin-bottom: 16px;
    color: #aaa7bc;
    text-decoration: none;
    font-size: 13px;
}

.eyebrow {
    display: block;
    margin-bottom: 6px;
    color: #a78bfa;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.4px;
}

h1 {
    margin: 0;
    font-size: clamp(24px, 4vw, 34px);
}

h2 {
    margin: 0 0 5px;
    font-size: 17px;
}

p {
    color: #aaa7bc;
}

.invite-button,
.copy-button {
    padding: 10px 14px;
    border: 0;
    border-radius: 8px;
    color: white;
    background: #7c4ee4;
    font-weight: 650;
    cursor: pointer;
}

.end-room-button {
    padding: 9px 12px;
    border: 1px solid #f8717140;
    border-radius: 8px;
    color: #fca5a5;
    background: #7f1d1d22;
    font-size: 12px;
    font-weight: 650;
    cursor: pointer;
}

.end-room-button:hover {
    background: #7f1d1d55;
}

.end-room-button:focus-visible,
.chat-form input:focus-visible,
.chat-form button:focus-visible,
.delete-message:focus-visible {
    outline: 2px solid #a78bfa;
    outline-offset: 2px;
}

.primary-button {
    padding: 10px 14px;
    border: 0;
    border-radius: 8px;
    color: white;
    background: #7c4ee4;
    font-weight: 650;
    cursor: pointer;
}

.primary-button:disabled {
    opacity: 0.6;
    cursor: wait;
}

.watch-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    gap: 18px;
}

.player-card,
.side-card,
.invite-card,
.hint-card {
    overflow: hidden;
    border: 1px solid #ffffff14;
    border-radius: 12px;
    background: #15141e;
}

.join-card,
.waiting-card {
    width: min(480px, 100%);
    margin: 48px auto;
    padding: 30px;
    border: 1px solid #a78bfa30;
    border-radius: 16px;
    background: radial-gradient(ellipse at 50% 0%, #8b5cf61c, transparent 55%), #15141e;
    box-shadow: 0 20px 60px #0004;
}

.join-card form {
    display: grid;
    gap: 10px;
}

.join-card label {
    color: #b9b5c8;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
}

.join-card input {
    min-width: 0;
    padding: 13px 14px;
    border: 1px solid #ffffff24;
    border-radius: 9px;
    outline: none;
    color: white;
    background: #0e0d15cc;
    transition: border-color 0.18s, box-shadow 0.18s;
}

.join-card input:focus {
    border-color: #9b72f6;
    box-shadow: 0 0 0 3px #8b5cf622;
}

.join-card button {
    width: 100%;
    margin-top: 5px;
}

.join-card-heading {
    display: flex;
    align-items: center;
    gap: 13px;
}

.join-room-icon,
.waiting-icon {
    display: grid;
    place-items: center;
    flex: 0 0 46px;
    height: 46px;
    border: 1px solid #a78bfa35;
    border-radius: 12px;
    color: #c4b5fd;
    background: #8b5cf622;
    font-size: 15px;
}

.join-eyebrow {
    display: block;
    margin-bottom: 5px;
    color: #a78bfa;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.4px;
}

.join-card-heading h2,
.waiting-card h2 {
    margin: 0;
    color: #f5f3ff;
    font-size: 20px;
}

.join-description {
    margin: 17px 0 20px;
    font-size: 13px;
    line-height: 1.6;
}

.approval-note {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 17px;
    color: #aaa7bc;
    font-size: 11px;
    line-height: 1.5;
}

.approval-note span {
    color: #a78bfa;
    font-size: 15px;
}

.waiting-card {
    text-align: center;
}

.waiting-icon {
    margin: 0 auto 16px;
    font-size: 22px;
}

.waiting-card h2 {
    margin-top: 4px;
}

.waiting-card>p {
    margin: 10px auto 18px;
    max-width: 340px;
    font-size: 13px;
    line-height: 1.6;
}

.waiting-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 12px;
    border: 1px solid #ffffff12;
    border-radius: 99px;
    color: #c5c1d2;
    background: #ffffff06;
    font-size: 10px;
}

.waiting-status span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #fbbf24;
}

.error-message {
    margin: 0;
    color: #fda4af;
    font-size: 12px;
}

.player-card {
    position: relative;
    padding: 10px;
}

.player-card :deep(.cine-player) {
    border-radius: 8px;
}

.player-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 4px 2px;
}

.player-info div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.player-info span {
    color: #aaa7bc;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1px;
}

.player-info strong {
    font-size: 13px;
}

.player-info small {
    color: #c4b5fd;
    font-size: 11px;
}

.playback-overlay {
    position: absolute;
    z-index: 5;
    inset: 10px 10px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 10px;
    border-radius: 8px;
    background: #090811df;
    text-align: center;
}

.playback-overlay span {
    color: #aaa7bc;
    font-size: 12px;
}

.hint-card,
.invite-card {
    margin-top: 14px;
    padding: 15px;
}

.hint-card strong,
.invite-card strong {
    font-size: 13px;
}

.hint-card p,
.invite-card p {
    margin: 5px 0 0;
    font-size: 12px;
}

.invite-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.copy-button {
    white-space: nowrap;
}

.side-card {
    align-self: start;
}

.side-heading {
    display: flex;
    justify-content: space-between;
    padding: 17px;
}

.side-heading p {
    margin: 0;
    font-size: 11px;
}

.live-tag {
    align-self: start;
    padding: 5px 7px;
    border-radius: 99px;
    color: #86efac;
    background: #14532d55;
    font-size: 9px;
    font-weight: 700;
}

.tabs {
    display: flex;
    gap: 15px;
    padding: 0 16px;
    border-bottom: 1px solid #ffffff12;
}

.tabs button {
    padding: 11px 0;
    border: 0;
    border-bottom: 2px solid transparent;
    color: #aaa7bc;
    background: none;
    font-size: 11px;
    cursor: pointer;
}

.tabs button.active {
    border-color: #a78bfa;
    color: white;
}

.tabs span {
    margin-left: 4px;
}

.activity-list {
    padding: 7px 15px;
}

.person-row,
.request-row {
    display: flex;
    align-items: center;
    gap: 9px;
    min-height: 48px;
    border-bottom: 1px solid #ffffff0d;
    font-size: 12px;
}

.person-row:last-child,
.request-row:last-child {
    border-bottom: 0;
}

.avatar {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    flex: 0 0 30px;
    border-radius: 50%;
    color: #e9ddff;
    background: #59427d;
    font-weight: 700;
}

.person-row small {
    margin-left: auto;
    color: #c4b5fd;
    font-size: 9px;
}

.person-name {
    flex: 1;
}

.muted-label {
    color: #fbbf24 !important;
}

.mute-button,
.chat-form button {
    padding: 6px 9px;
    border: 1px solid #ffffff18;
    border-radius: 6px;
    color: #e9e6f2;
    background: #242230;
    font-size: 10px;
    cursor: pointer;
}

.request-row span:nth-child(2) {
    flex: 1;
}

.request-row button {
    padding: 6px 7px;
    border: 0;
    border-radius: 6px;
    color: white;
    background: #6240a6;
    font-size: 10px;
    cursor: pointer;
}

.request-row .decline {
    color: #ffc2c8;
    background: #49252d;
}

.empty-message {
    padding: 16px 4px;
    margin: 0;
    color: #aaa7bc;
    font-size: 12px;
    text-align: center;
}

.chat-message {
    min-height: 180px;
    display: grid;
    place-items: center;
}

.chat-panel {
    display: flex;
    flex-direction: column;
    min-height: 356px;
    padding: 12px 14px 14px;
}

.chat-messages {
    display: flex;
    flex-direction: column;
    gap: 9px;
    height: 300px;
    overflow-y: auto;
    padding: 4px 3px 12px;
    scrollbar-color: #494456 transparent;
    scrollbar-width: thin;
}

.message-row {
    align-self: flex-start;
    max-width: 90%;
    padding: 9px 11px 10px;
    border: 1px solid #ffffff12;
    border-radius: 10px 10px 10px 3px;
    background: #ffffff08;
}

.message-row.mine {
    align-self: flex-end;
    border-color: #a78bfa30;
    border-radius: 10px 10px 3px 10px;
    background: #6d45b32b;
}

.message-header {
    display: flex;
    align-items: center;
    gap: 8px;
}

.message-header strong {
    color: #c4b5fd;
    font-size: 11px;
}

.message-row.mine .message-header strong {
    color: #e9ddff;
}

.message-header time {
    color: #8e8b9e;
    font-size: 10px;
    white-space: nowrap;
}

.message-row p {
    margin: 3px 0 0;
    overflow-wrap: anywhere;
    font-size: 12px;
    line-height: 1.5;
}

.delete-message {
    margin-left: auto;
    padding: 0 2px;
    border: 0;
    color: #fda4af;
    background: transparent;
    font-size: 17px;
    cursor: pointer;
}

.delete-message:hover {
    color: #fecdd3;
}

.chat-form {
    display: flex;
    gap: 8px;
    margin-top: 4px;
    padding-top: 10px;
    border-top: 1px solid #ffffff10;
}

.chat-form input {
    flex: 1;
    min-width: 0;
    padding: 9px 10px;
    border: 1px solid #ffffff20;
    border-radius: 7px;
    outline: none;
    color: white;
    background: #0e0d15;
    font-size: 12px;
}

.chat-form input::placeholder {
    color: #777486;
}

.chat-form button:disabled {
    opacity: 0.5;
    cursor: default;
}

.muted-notice {
    margin: 10px 0 0;
    color: #fbbf24;
    font-size: 11px;
    text-align: center;
}

.ended-card {
    width: min(500px, 100%);
    margin: 54px auto;
    padding: 32px 26px;
    border: 1px solid #ffffff16;
    border-radius: 16px;
    background: #15141e;
    text-align: center;
}

.ended-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    margin: 0 auto 16px;
    border-radius: 12px;
    color: #fca5a5;
    background: #7f1d1d33;
}

.ended-card h2 {
    margin: 6px 0;
    color: #f5f3ff;
    font-size: 21px;
}

.ended-card p {
    margin: 8px 0 20px;
    font-size: 13px;
}

.ended-link {
    color: #c4b5fd;
    text-decoration: none;
    font-size: 12px;
}

.room-footer {
    margin-top: 18px;
    color: #8e8b9e;
    font-size: 10px;
    letter-spacing: 0.8px;
}

.room-footer strong {
    margin-left: 6px;
    color: #c4b5fd;
}

@media (max-width: 760px) {
    .watch-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .room-heading {
        align-items: start;
    }

    .room-heading .end-room-button {
        margin-top: 32px;
        flex: 0 0 auto;
    }

    .invite-card {
        align-items: start;
    }

    .join-card,
    .waiting-card {
        margin: 28px auto;
        padding: 22px;
    }
}
</style>

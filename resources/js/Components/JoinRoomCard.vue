<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const roomId = ref('');

function joinRoom() {
    const id = roomId.value.trim();
    if (!id) return;

    router.visit(`/rooms/${encodeURIComponent(id)}`);
}
</script>

<template>
    <form class="action-card join-card join-room-form" @submit.prevent="joinRoom">
        <input v-model="roomId" type="text" required placeholder="Paste room ID" aria-label="Room ID" />
        <button type="submit" class="join-submit">Join room</button>
    </form>
</template>

<style scoped>
.join-room-form {
    width: 330px;
    min-width: 260px;
    max-width: 100%;
    gap: 10px;
    padding: 16px 20px;
}

.join-room-form input {
    flex: 1;
    min-width: 0;
    padding: 10px 11px;
    border: 1px solid var(--cine-border);
    border-radius: 8px;
    outline: none;
    color: var(--cine-text);
    background: #10101a;
}

.join-room-form input:focus {
    border-color: var(--cine-primary);
}

.join-submit {
    padding: 10px 13px;
    border: 0;
    border-radius: 8px;
    color: #fff;
    background: var(--cine-primary);
    font-weight: 700;
    white-space: nowrap;
}

@media (max-width: 480px) {
    .join-room-form {
        width: 100%;
    }
}
</style>

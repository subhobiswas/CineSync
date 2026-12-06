<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
    room: {
        type: Object,
        required: true
    }
})
</script>

<template>
    <article class="room-card">
        <div class="room-card-top">
            <div class="room-symbol">▶</div>

            <span class="room-status" :class="`status-${room.status || 'waiting'}`">
                {{ (room.status || 'waiting').replace('_', ' ') }}
            </span>
        </div>

        <h3>{{ room.name }}</h3>

        <p class="room-code">
            Room ID: {{ room.room_unique_id?.slice(0, 8) || 'Unavailable' }}
        </p>

        <div class="room-card-footer">
            <span>
                {{ room.active_participants_count ?? 0 }} participants
            </span>

            <Link :href="`/rooms/${room.room_unique_id}`" class="room-open">
                Open room →
            </Link>
        </div>
    </article>
</template>

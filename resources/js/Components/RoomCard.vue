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

            <span class="room-status" :class="`status-${room.status}`">
                {{ room.status }}
            </span>
        </div>

        <h3>{{ room.name }}</h3>

        <p class="room-code">
            Code: {{ room.room_code.substring(0, 8) }}
        </p>

        <div class="room-card-footer">
            <span>
                {{ room.active_participants_count ?? 0 }} participants
            </span>

            <Link :href="`/rooms/${room.room_code}`" class="room-open">
                Open room →
            </Link>
        </div>
    </article>
</template>

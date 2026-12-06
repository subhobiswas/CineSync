<script setup>
defineEmits(['click'])
</script>

<template>
    <button class="action-card join-card" @click="$emit('click')">
        <div class="action-icon">↗</div>
        <div>
            <h3>Join a room</h3>
            <p>Enter a room code and watch together.</p>
        </div>
        <span class="card-arrow">→</span>
    </button>
</template>

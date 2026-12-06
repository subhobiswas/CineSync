<script setup>
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';

import JoinRoomCard from '@/Components/JoinRoomCard.vue';
import RoomCard from '@/Components/RoomCard.vue';
import { Link } from '@inertiajs/vue3';

defineOptions({
    layout: AppLayout
});

defineProps({
    rooms: {
        type: Array,
        default: () => []
    },
    authenticated: {
        type: Boolean,
        default: false
    }
});

const activeForm = ref(null);

function handleCreateRoom(data) {
    console.log('Room details:', data);
}
</script>

<template>
    <div class="cine-home">

        <!-- Hero Section -->
        <section class="hero-section">
            <div class="container">
                <div class="row align-items-center min-vh-75">

                    <div class="col-lg-7 hero-content">
                        <span class="hero-label">
                            YOUR PRIVATE WATCH PARTY
                        </span>

                        <h1>
                            Movies are better
                            <span>together.</span>
                        </h1>

                        <p class="hero-description">
                            Create your own movie room, invite your friends
                            and enjoy a perfectly synchronized watch party.
                        </p>

                        <div class="d-flex flex-wrap gap-3 mt-4">
                            <Link href="/rooms/create" class="text-decoration-none">
                                <button class="action-card create-card" @click="$emit('click')">
                                    <div class="action-icon">＋</div>
                                    <div>
                                        <h3>Create a room</h3>
                                        <p>Host a movie night and invite your friends.</p>
                                    </div>
                                    <span class="card-arrow">→</span>
                                </button>
                            </Link>

                            <JoinRoomCard />
                        </div>

                        <div class="hero-stats">
                            <div>
                                <strong>01</strong>
                                <span>Create a room</span>
                            </div>
                            <div>
                                <strong>02</strong>
                                <span>Invite friends</span>
                            </div>
                            <div>
                                <strong>03</strong>
                                <span>Watch together</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5 d-none d-lg-block">
                        <div class="movie-art">
                            <div class="movie-screen">
                                <span class="play-icon">▶</span>
                                <span class="screen-caption">
                                    YOUR NEXT MOVIE NIGHT
                                </span>
                            </div>
                            <div class="floating-tag">
                                <span class="live-dot"></span>
                                Everyone is watching
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Action Form -->
        <section v-if="activeForm" class="container form-section">
            <div class="form-panel">

                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="section-eyebrow">
                            LET'S GET STARTED
                        </span>

                        <h2>
                            {{ activeForm === 'create'
                                ? 'Create your room'
                                : 'Join a room' }}
                        </h2>
                    </div>

                    <button class="btn-close btn-close-white" @click="activeForm = null"></button>
                </div>

                <p class="section-description">
                    {{ activeForm === 'create'
                        ? 'Set up a new watch party.'
                        : 'Enter your room details to join your friends.' }}
                </p>

                <div class="form-placeholder">
                    {{ activeForm === 'create'
                        ? 'Create room form will go here.'
                        : 'Join room form will go here.' }}
                </div>

            </div>
        </section>

        <!-- My Rooms -->
        <section id="my-rooms" class="rooms-section">
            <div class="container">

                <div class="d-flex justify-content-between align-items-end mb-4">
                    <div>
                        <span class="section-eyebrow">
                            YOUR WATCH PARTIES
                        </span>
                        <h2>My Rooms</h2>
                        <p class="section-description mb-0">
                            Manage your created movie rooms.
                        </p>
                    </div>

                    <div class="rooms-heading-actions">
                        <span class="room-total">
                            {{ rooms.length }} {{ rooms.length === 1 ? 'room' : 'rooms' }}
                        </span>
                        <Link v-if="authenticated" href="/rooms/create" class="btn btn-cine rooms-create-link">
                            + Create room
                        </Link>
                    </div>
                </div>

                <div v-if="!authenticated" class="empty-state">
                    <div class="empty-icon">▶</div>
                    <h3>Sign in to manage your rooms</h3>
                    <p>Your created rooms will appear here.</p>
                    <div class="d-flex justify-content-center gap-2 mt-3">
                        <Link href="/login" class="btn btn-cine">Sign in</Link>
                        <Link href="/register" class="rooms-secondary-link">Create an account</Link>
                    </div>
                </div>

                <div v-else-if="rooms.length === 0" class="empty-state">
                    <div class="empty-icon">＋</div>
                    <h3>No rooms yet</h3>
                    <p>Create your first room and invite your friends.</p>

                    <Link href="/rooms/create" class="btn btn-cine mt-2">
                        Create your first room
                    </Link>
                </div>

                <div v-else class="row g-4">
                    <div v-for="room in rooms" :key="room.id" class="col-md-6 col-lg-4">
                        <RoomCard :room="room" />
                    </div>
                </div>

            </div>
        </section>

        <!-- How it Works -->
        <section class="how-section">
            <div class="container">

                <div class="text-center mb-5">
                    <span class="section-eyebrow">
                        SIMPLE AND EASY
                    </span>
                    <h2>Movie night in three steps</h2>
                    <p class="section-description">
                        Everything you need for a perfect watch party.
                    </p>
                </div>

                <div class="row g-4">

                    <div class="col-md-4">
                        <div class="step-card">
                            <span class="step-number">01</span>
                            <h3>Create a room</h3>
                            <p>Start a private room for your movie night.</p>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="step-card">
                            <span class="step-number">02</span>
                            <h3>Invite friends</h3>
                            <p>Share your room code with your friends.</p>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="step-card">
                            <span class="step-number">03</span>
                            <h3>Watch together</h3>
                            <p>Enjoy synchronized playback and live chat.</p>
                        </div>
                    </div>

                </div>
            </div>
        </section>

    </div>
</template>

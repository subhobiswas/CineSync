<script setup>
import { ref, computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import VideoPlayer from '@/Components/VideoPlayer.vue';
import { toast } from 'vue-sonner';


const page = usePage();
defineOptions({ layout: AppLayout });

const SOURCES = {
    direct: {
        label: 'MP4 / WebM',
        placeholder: 'https://example.com/movie.mp4',
        help: 'Supports direct browser-playable MP4 and WebM links.',
        validate: (url) => /\.(mp4|webm)$/i.test(url.pathname),
    },
    hls: {
        label: 'HLS Stream',
        placeholder: 'https://example.com/stream.m3u8',
        help: 'Supports HLS streaming using M3U8 manifests.',
        validate: (url) => url.pathname.toLowerCase().endsWith('.m3u8'),
    },
    youtube: {
        label: 'YouTube',
        placeholder: 'https://www.youtube.com/watch?v=...',
        help: 'Paste a standard or shortened YouTube video URL.',
        validate: (url) => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'].includes(url.hostname),
    },
    vimeo: {
        label: 'Vimeo',
        placeholder: 'https://vimeo.com/123456789',
        help: 'Paste a Vimeo video URL.',
        validate: (url) => ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'].includes(url.hostname),
    },
    embed: {
        label: 'External Embed',
        placeholder: 'https://player.example.com/embed/...',
        help: 'Paste an embeddable URL from a supported provider.',
        validate: () => true,
    },
};

const form = useForm({
    name: '',
    video_source: 'direct',
    video_url: '',
    join_mode: 'approval',
    chat_enabled: true,
});

const errors = ref({});

const currentSource = computed(() => SOURCES[form.video_source]);

const isValidUrl = computed(() => {
    if (!form.video_url.trim()) return false;
    try {
        const url = new URL(form.video_url.trim());
        return ['http:', 'https:'].includes(url.protocol) && currentSource.value.validate(url);
    } catch {
        return false;
    }
});

function handleSourceChange() {
    form.video_url = '';
    delete errors.value.video_url;
    form.clearErrors('video_url');
}

function submitForm() {
    errors.value = {};
    form.clearErrors();


    if (!form.name.trim()) errors.value.name = 'Room name is required.';
    if (!form.video_url.trim()) {
        errors.value.video_url = 'Enter a video URL.';
    } else if (!isValidUrl.value) {
        errors.value.video_url = 'URL does not match the selected video source.';
    }

    if (Object.keys(errors.value).length) {
        toast.error('Please fix the errors in the form before submitting.');
        return;
    }

    if (!page.props.auth?.user) {
        toast.error('Please login to create a room.');
        return;
    }

    form.post(typeof window.route === 'function' ? window.route('rooms.store') : '/rooms', {
        preserveScroll: true,
        onError: (serverErrors) => (errors.value = { ...errors.value, ...serverErrors }),
    });
}
</script>

<template>
    <div class="create-page">
        <div class="container">
            <div class="create-heading">
                <Link href="/" class="back-link">← Back to home</Link>
                <div class="mt-3">
                    <span class="form-eyebrow">CINESYNC WATCH PARTY</span>
                    <h2>Create your room</h2>
                    <p>Set up your movie night and bring everyone together.</p>
                </div>
            </div>

            <div class="row g-4 align-items-stretch">
                <!-- LEFT: VIDEO PREVIEW -->
                <div class="col-lg-7">
                    <div class="create-card d-flex flex-column">
                        <div class="section-top">
                            <div>
                                <h5>Movie preview</h5>
                                <p>See what your friends will watch.</p>
                            </div>
                            <span class="badge-pill"><i class="dot"></i> PREVIEW</span>
                        </div>

                        <div class="video-preview">
                            <VideoPlayer :source="form.video_source" :url="form.video_url" />
                        </div>

                        <div class="movie-details">
                            <div>
                                <span class="detail-label">NOW PLAYING</span>
                                <h6>{{ form.name || 'Your movie night' }}</h6>
                            </div>
                            <span class="badge-pill"><i class="dot"></i> {{ currentSource.label }}</span>
                        </div>

                        <div class="preview-hint">
                            <span>ⓘ</span> {{ currentSource.help }}
                        </div>
                    </div>
                </div>

                <!-- RIGHT: ROOM SETTINGS -->
                <div class="col-lg-5">
                    <div class="create-card">
                        <div class="section-top">
                            <div>
                                <h5>Room settings</h5>
                                <p>Customize your watch party.</p>
                            </div>
                        </div>

                        <form @submit.prevent="submitForm">
                            <div class="form-group">
                                <label class="form-label">Room name</label>
                                <input v-model="form.name" type="text" class="form-control cine-input"
                                    placeholder="Friday Movie Night" maxlength="80" />
                                <small v-if="errors.name" class="field-error">{{ errors.name }}</small>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Video source</label>
                                <select v-model="form.video_source" @change="handleSourceChange"
                                    class="form-select cine-input">
                                    <optgroup label="File / Stream">
                                        <option value="direct">MP4 / WebM (.mp4, .webm)</option>
                                        <option value="hls">HLS Stream (.m3u8)</option>
                                        <option value="dash" disabled>DASH (.mpd) - Coming soon</option>
                                    </optgroup>
                                    <optgroup label="Video Platforms">
                                        <option value="youtube">YouTube</option>
                                        <option value="vimeo">Vimeo</option>
                                    </optgroup>
                                    <optgroup label="External Player">
                                        <option value="embed">Embed URL</option>
                                    </optgroup>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Video URL</label>
                                <input v-model="form.video_url" type="url" class="form-control cine-input"
                                    :placeholder="currentSource.placeholder" />
                                <small class="source-help">{{ currentSource.help }}</small>
                                <small v-if="errors.video_url" class="field-error">{{ errors.video_url }}</small>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Who can join?</label>
                                <div class="d-flex gap-2">
                                    <label v-for="mode in [
                                        { value: 'approval', label: 'Require approval' },
                                        { value: 'automatic', label: 'Automatic entry' }
                                    ]" :key="mode.value" class="permission-option flex-fill"
                                        :class="{ active: form.join_mode === mode.value }">
                                        <input v-model="form.join_mode" type="radio" :value="mode.value"
                                            class="form-check-input" />
                                        <strong>{{ mode.label }}</strong>
                                    </label>
                                </div>
                            </div>

                            <div class="chat-setting">
                                <div>
                                    <strong>Enable chat</strong>
                                    <small>Let everyone chat during the movie.</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input v-model="form.chat_enabled" class="form-check-input" type="checkbox"
                                        role="switch" />
                                </div>
                            </div>

                            <button type="submit" class="btn btn-cine w-100 mt-4" :disabled="form.processing">
                                {{ form.processing ? 'Creating...' : 'Create room →' }}
                            </button>

                            <p class="form-footer-note">You can invite friends after creating your room.</p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.create-page {
    min-height: 100vh;
    padding: 40px 0 70px;
    color: #f5f3ff;
}

.create-heading {
    margin-bottom: 28px;
}

.create-heading h2 {
    margin: 6px 0;
    font-size: 28px;
    font-weight: 800;
}

.create-heading p,
.section-top p {
    color: #9998aa;
    font-size: 13px;
    margin: 0;
}

.back-link {
    color: #9998aa;
    font-size: 13px;
    text-decoration: none;
    transition: .2s;
}

.back-link:hover {
    color: #a78bfa;
}

.form-eyebrow {
    color: #a78bfa;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.8px;
}

.create-card {
    height: 100%;
    background: #191927;
    border: 1px solid rgba(255, 255, 255, .08);
    border-radius: 16px;
    padding: 24px;
}

.section-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.section-top h5 {
    color: #f5f3ff;
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 4px;
}

.badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(139, 92, 246, .12);
    border: 1px solid rgba(139, 92, 246, .25);
    color: #c4b5fd;
    border-radius: 20px;
    padding: 5px 10px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .5px;
    white-space: nowrap;
}

.dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #8b5cf6;
}

/* Video Player Container */
.video-preview {
    flex: 1;
    min-height: 280px;
    border-radius: 12px;
    overflow: hidden;
    background: #050509;
    display: flex;
    align-items: center;
}

.video-preview :deep(.cine-player) {
    height: 100%;
    aspect-ratio: auto;
    border-radius: 12px;
}

/* Video.js Theme Overrides */
.video-preview :deep(.vjs-big-play-button) {
    background-color: rgba(139, 92, 246, 0.85);
    border: none;
    border-radius: 50%;
    width: 54px;
    height: 54px;
    line-height: 54px;
    margin-left: -27px;
    margin-top: -27px;
}

.video-preview :deep(.vjs-play-progress),
.video-preview :deep(.vjs-volume-level) {
    background-color: #8b5cf6;
}

.movie-details {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 18px;
}

.detail-label {
    color: #858397;
    font-size: 10px;
    letter-spacing: 1px;
}

.movie-details h6 {
    margin: 4px 0 0;
    font-size: 15px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.preview-hint {
    margin-top: 16px;
    padding: 11px 13px;
    border-radius: 9px;
    background: rgba(255, 255, 255, .035);
    color: #9998aa;
    font-size: 11px;
}

.preview-hint span {
    color: #a78bfa;
    margin-right: 5px;
}

/* Form Elements */
.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: block;
    color: #d7d4e5;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.cine-input {
    background: #10101a;
    border: 1px solid rgba(255, 255, 255, .1);
    color: #fff;
    border-radius: 9px;
    padding: 11px 12px;
    font-size: 13px;
}

.cine-input:focus {
    background: #10101a;
    color: #fff;
    border-color: #8b5cf6;
    box-shadow: 0 0 0 3px rgba(139, 92, 246, .15);
}

.cine-input::placeholder {
    color: #6e6d80;
}

.cine-input option,
.cine-input optgroup {
    background: #191927;
    color: #fff;
}

.source-help {
    display: block;
    color: #9998aa;
    font-size: 11px;
    margin-top: 6px;
}

.field-error {
    display: block;
    color: #f87171;
    font-size: 11px;
    margin-top: 5px;
}

.permission-option {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 11px 12px;
    border: 1px solid rgba(255, 255, 255, .08);
    border-radius: 9px;
    background: rgba(255, 255, 255, .025);
    cursor: pointer;
    font-size: 12px;
    transition: .15s;
}

.permission-option.active {
    border-color: #8b5cf6;
    background: rgba(139, 92, 246, .1);
}

.permission-option input {
    margin: 0;
}

.chat-setting {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chat-setting strong {
    display: block;
    font-size: 12px;
}

.chat-setting small {
    display: block;
    color: #9998aa;
    font-size: 11px;
    margin-top: 2px;
}

.chat-setting .form-check-input {
    background-color: #353345;
    border-color: #5d5870;
    cursor: pointer;
}

.chat-setting .form-check-input:checked {
    background-color: #8b5cf6;
    border-color: #8b5cf6;
}

.btn-cine {
    background: #8b5cf6;
    color: #fff;
    border: none;
    border-radius: 9px;
    padding: 12px;
    font-size: 13px;
    font-weight: 700;
    transition: .2s;
}

.btn-cine:hover:not(:disabled) {
    background: #7c3aed;
    color: #fff;
}

.btn-cine:disabled {
    opacity: .65;
}

.form-footer-note {
    text-align: center;
    color: #77768a;
    font-size: 11px;
    margin: 12px 0 0;
}

@media (max-width: 991px) {
    .create-card {
        height: auto;
    }

    .video-preview {
        min-height: 220px;
    }
}
</style>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onBeforeUnmount } from 'vue';

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);
const dropdownOpen = ref(false);

const toggleDropdown = () => {
    dropdownOpen.value = !dropdownOpen.value;
};

const closeDropdown = () => {
    dropdownOpen.value = false;
};

const handleOutsideClick = (event) => {
    if (!event.target.closest('.profile-wrapper')) {
        closeDropdown();
    }
};

const handleEscape = (event) => {
    if (event.key === 'Escape') closeDropdown();
};

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);
    document.addEventListener('keydown', handleEscape);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleOutsideClick);
    document.removeEventListener('keydown', handleEscape);
});
</script>

<template>
    <header class="site-header">
        <div class="container">
            <div class="header-inner">

                <!-- Brand -->
                <Link href="/" class="brand" @click="closeDropdown">
                    <span class="brand-icon">C</span>
                    <span>Cine<span class="brand-highlight">Sync</span></span>
                </Link>

                <!-- Guest -->
                <div v-if="!user" class="header-actions">
                    <Link href="/login" class="header-login">
                        Login <span>→</span>
                    </Link>
                </div>

                <!-- Authenticated -->
                <div v-else class="header-actions">
                    <div class="profile-wrapper">

                        <button type="button" class="profile-button" :aria-expanded="dropdownOpen"
                            @click.stop="toggleDropdown">
                            Hi, {{ user.name?.split(' ')[0] }}
                            <span class="dropdown-arrow" :class="{ open: dropdownOpen }">⌄</span>
                        </button>

                        <Transition name="dropdown">
                            <div v-if="dropdownOpen" class="profile-dropdown">

                                <div class="profile-info">
                                    <div class="profile-avatar">
                                        {{ user.name?.charAt(0).toUpperCase() }}
                                    </div>

                                    <div class="profile-details">
                                        <strong>{{ user.name }}</strong>
                                        <small>{{ user.email }}</small>
                                    </div>
                                </div>

                                <div class="dropdown-divider"></div>

                                <Link href="/dashboard" class="dropdown-item" @click="closeDropdown">
                                    <span>⌂</span>
                                    Dashboard
                                </Link>

                                <Link href="/profile" class="dropdown-item" @click="closeDropdown">
                                    <span>◎</span>
                                    My Profile
                                </Link>

                                <div class="dropdown-divider"></div>

                                <Link href="/logout" method="post" as="button" class="dropdown-item logout"
                                    @click="closeDropdown">
                                    <span>↗</span>
                                    Sign out
                                </Link>

                            </div>
                        </Transition>

                    </div>
                </div>

            </div>
        </div>
    </header>
</template>

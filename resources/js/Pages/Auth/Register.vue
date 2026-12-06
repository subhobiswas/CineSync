
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Register - CineSync" />

    <div class="register-page">
        <div class="register-card">

            <!-- Logo -->
            <Link href="/" class="brand">
                <span class="brand-icon">C</span>
                Cine<span>Sync</span>
            </Link>

            <h2>Create your account</h2>
            <p class="subtitle">
                Join CineSync and enjoy movies together.
            </p>

            <form @submit.prevent="submit">

                <!-- Name -->
                <div class="form-group">
                    <label>Full name</label>
                    <input
                        v-model="form.name"
                        type="text"
                        placeholder="Enter your name"
                        autocomplete="name"
                        required
                        autofocus
                    />
                    <small v-if="form.errors.name" class="error">
                        {{ form.errors.name }}
                    </small>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label>Email address</label>
                    <input
                        v-model="form.email"
                        type="email"
                        placeholder="you@example.com"
                        autocomplete="username"
                        required
                    />
                    <small v-if="form.errors.email" class="error">
                        {{ form.errors.email }}
                    </small>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label>Password</label>
                    <input
                        v-model="form.password"
                        type="password"
                        placeholder="Create a password"
                        autocomplete="new-password"
                        required
                    />
                    <small v-if="form.errors.password" class="error">
                        {{ form.errors.password }}
                    </small>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label>Confirm password</label>
                    <input
                        v-model="form.password_confirmation"
                        type="password"
                        placeholder="Confirm your password"
                        autocomplete="new-password"
                        required
                    />
                </div>

                <!-- Submit -->
                <button
                    type="submit"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Creating account...' : 'Create account →' }}
                </button>

            </form>

            <!-- Login -->
            <div class="login-link">
                Already have an account?
                <Link :href="route('login')">Sign in</Link>
            </div>

        </div>
    </div>
</template>

<style scoped>
.register-page {
    min-height: 85vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 35px 20px;
    background:
        radial-gradient(
            ellipse at 50% 40%,
            rgba(109, 65, 190, .13),
            transparent 55%
        ),
        #090811;
    color: #f5f3ff;
}

.register-card {
    width: 100%;
    max-width: 470px;
    padding: 35px;
    background: #191927;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0,0,0,.3);
}

.brand {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    margin-bottom: 30px;
    color: white;
    font-size: 21px;
    font-weight: 800;
    text-decoration: none;
}

.brand span:last-child {
    color: #a78bfa;
}

.brand-icon {
    display: grid;
    place-items: center;
    width: 35px;
    height: 35px;
    border-radius: 10px;
    background: linear-gradient(135deg, #a78bfa, #7139d5);
    color: white;
}

.register-card h2 {
    text-align: center;
    font-size: 25px;
    font-weight: 800;
    margin-bottom: 6px;
}

.subtitle {
    text-align: center;
    color: #9998aa;
    font-size: 13px;
    margin-bottom: 28px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    color: #d7d4e5;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    background: #10101a;
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 9px;
    color: white;
    outline: none;
    font-size: 13px;
}

.form-group input:focus {
    border-color: #8b5cf6;
    box-shadow: 0 0 0 3px rgba(139,92,246,.12);
}

.form-group input::placeholder {
    color: #6e6d80;
}

.error {
    display: block;
    color: #f87171;
    font-size: 11px;
    margin-top: 6px;
}

button {
    width: 100%;
    margin-top: 10px;
    padding: 13px;
    border: none;
    border-radius: 9px;
    background: linear-gradient(110deg, #7041d3, #9566ef);
    color: white;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

button:hover:not(:disabled) {
    background: #7c3aed;
}

button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.login-link {
    text-align: center;
    border-top: 1px solid rgba(255,255,255,.07);
    padding-top: 22px;
    margin-top: 25px;
    color: #9998aa;
    font-size: 12px;
}

.login-link a {
    color: #a78bfa;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
}

.login-link a:hover {
    color: #c4b5fd;
}

@media (max-width: 480px) {
    .register-card {
        padding: 27px 22px;
    }
}
</style>

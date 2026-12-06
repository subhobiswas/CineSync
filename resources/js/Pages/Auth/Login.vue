<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>

    <Head title="Login - CineSync" />

    <div class="login-page">
        <div class="login-card">

            <a class="brand" href="/"><span class="brand-icon">C</span><span> Cine<span
                        class="brand-highlight">Sync</span></span></a>

            <h2>Welcome back</h2>
            <p class="subtitle">Sign in to continue your movie nights.</p>

            <form @submit.prevent="submit">

                <div class="form-group">
                    <label>Email address</label>
                    <input v-model="form.email" type="email" placeholder="you@example.com" autocomplete="username"
                        required />
                    <small v-if="form.errors.email" class="error">
                        {{ form.errors.email }}
                    </small>
                </div>

                <div class="form-group">
                    <div class="password-label">
                        <label>Password</label>
                        <Link :href="route('password.request')">
                            Forgot password?
                        </Link>
                    </div>

                    <input v-model="form.password" type="password" placeholder="Enter your password"
                        autocomplete="current-password" required />

                    <small v-if="form.errors.password" class="error">
                        {{ form.errors.password }}
                    </small>
                </div>

                <label class="remember">
                    <input v-model="form.remember" type="checkbox" />
                    Remember me
                </label>

                <button type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Signing in...' : 'Sign in →' }}
                </button>

            </form>

            <div class="register">
                Don't have an account?
                <Link :href="route('register')">Create account</Link>
            </div>

        </div>
    </div>
</template>

<style scoped>
.login-page {
    min-height: 85vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 35px 20px;
    background:
        radial-gradient(ellipse at 50% 40%, rgba(109, 65, 190, .13), transparent 55%),
        #090811;
    color: #f5f3ff;
}

.login-card {
    width: 100%;
    max-width: 410px;
    padding: 35px;
    background: #191927;
    border: 1px solid rgba(255, 255, 255, .08);
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, .3);
}


.login-card h2 {
    text-align: center;
    font-size: 25px;
    font-weight: 800;
    margin-bottom: 6px;
}

.subtitle {
    text-align: center;
    color: #9998aa;
    font-size: 13px;
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 20px;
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
    border: 1px solid rgba(255, 255, 255, .1);
    border-radius: 9px;
    color: white;
    outline: none;
    font-size: 13px;
}

.form-group input:focus {
    border-color: #8b5cf6;
    box-shadow: 0 0 0 3px rgba(139, 92, 246, .12);
}

.form-group input::placeholder {
    color: #6e6d80;
}

.password-label {
    display: flex;
    justify-content: space-between;
}

.password-label a,
.register a {
    color: #a78bfa;
    font-size: 11px;
    text-decoration: none;
    font-weight: 600;
}

.remember {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #9998aa;
    font-size: 12px;
    cursor: pointer;
}

.remember input {
    accent-color: #8b5cf6;
}

button {
    width: 100%;
    margin-top: 25px;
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

.error {
    display: block;
    color: #f87171;
    font-size: 11px;
    margin-top: 6px;
}

.register {
    text-align: center;
    border-top: 1px solid rgba(255, 255, 255, .07);
    padding-top: 22px;
    margin-top: 25px;
    color: #9998aa;
    font-size: 12px;
}

.register a {
    font-size: 12px;
}

@media (max-width: 480px) {
    .login-card {
        padding: 27px 22px;
    }
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    color: var(--cine-text);
    text-decoration: none;
    font-size: 23px;
    font-weight: 800;
    justify-content: center;
    padding-bottom: 20px;
}

.brand:hover {
    color: white;
}

.brand-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 11px;
    background: linear-gradient(135deg, #8b5cf6, #6035c7);
    color: white;
    box-shadow: 0 5px 20px rgba(139, 92, 246, .3);
}

.brand-highlight {
    color: var(--cine-primary-light);
}
</style>

<script setup>
import { ref } from 'vue';
import axios from 'axios';

const emit = defineEmits(['close', 'authenticated', 'toast']);

const mode = ref('login');
const name = ref('');
const email = ref('');
const password = ref('');
const submitting = ref(false);

async function submit() {
    submitting.value = true;
    try {
        const endpoint = mode.value === 'login' ? '/api/auth/login' : '/api/auth/register';
        const payload = mode.value === 'login'
            ? { email: email.value, password: password.value }
            : { name: name.value, email: email.value, password: password.value };

        const { data } = await axios.post(endpoint, payload);
        emit('authenticated', data.user);
        emit('toast', { type: 'success', message: data.message || 'Berhasil masuk.' });
        emit('close');
    } catch (err) {
        const msg = err.response?.data?.message || 'Gagal memproses autentikasi.';
        emit('toast', { type: 'error', message: msg });
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="modal-backdrop" @click.self="$emit('close')">
        <div class="modal-card narrow">
            <div class="modal-header">
                <h3 class="modal-title">{{ mode === 'login' ? 'Masuk Akun' : 'Daftar Akun' }}</h3>
                <button type="button" class="btn-close" @click="$emit('close')">✕ Tutup</button>
            </div>

            <div class="tabs-row">
                <button
                    type="button"
                    class="tab-pill"
                    :class="{ active: mode === 'login' }"
                    @click="mode = 'login'"
                >
                    Masuk
                </button>
                <button
                    type="button"
                    class="tab-pill"
                    :class="{ active: mode === 'register' }"
                    @click="mode = 'register'"
                >
                    Daftar
                </button>
            </div>

            <form @submit.prevent="submit">
                <div v-if="mode === 'register'" class="field-group">
                    <label class="field-label">Nama Lengkap</label>
                    <input v-model="name" type="text" class="field-input" required placeholder="Nama lengkap">
                </div>

                <div class="field-group">
                    <label class="field-label">Email</label>
                    <input v-model="email" type="email" class="field-input" required placeholder="admin@app.com">
                </div>

                <div class="field-group">
                    <label class="field-label">Kata Sandi</label>
                    <input v-model="password" type="password" class="field-input" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn-start" style="width: 100%; margin-top: 8px" :disabled="submitting">
                    {{ submitting ? 'MEMPROSES...' : (mode === 'login' ? 'MASUK SEKARANG' : 'BUAT AKUN') }}
                </button>
            </form>
        </div>
    </div>
</template>

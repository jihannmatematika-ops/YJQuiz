<script setup>
import { ref } from 'vue';
import axios from 'axios';

const emit = defineEmits(['close', 'authenticated', 'toast']);

const mode = ref('login');
const role = ref('siswa');
const name = ref('');
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const className = ref('');
const schoolName = ref('');
const submitting = ref(false);

async function submit() {
    submitting.value = true;
    try {
        const endpoint = mode.value === 'login' ? '/api/auth/login' : '/api/auth/register';
        const payload = mode.value === 'login'
            ? { email: email.value, password: password.value }
            : {
                  name: name.value,
                  email: email.value,
                  password: password.value,
                  role: role.value,
                  class_name: className.value || null,
                  school_name: schoolName.value || null,
              };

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
                <h3 class="modal-title">{{ mode === 'login' ? 'Masuk Akun' : 'Daftar Akun Baru' }}</h3>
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
                <template v-if="mode === 'register'">
                    <div class="field-group">
                        <label class="field-label">Daftar Sebagai</label>
                        <select v-model="role" class="field-select">
                            <option value="siswa">🎒 Siswa</option>
                            <option value="guru">👩‍🏫 Guru</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Nama Lengkap</label>
                        <input v-model="name" type="text" class="field-input" required placeholder="Nama lengkap">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                        <div class="field-group">
                            <label class="field-label">Kelas</label>
                            <input v-model="className" type="text" class="field-input" placeholder="Kelas 5A">
                        </div>
                        <div class="field-group">
                            <label class="field-label">Sekolah</label>
                            <input v-model="schoolName" type="text" class="field-input" placeholder="SDN 01">
                        </div>
                    </div>
                </template>

                <div class="field-group">
                    <label class="field-label">Email</label>
                    <input v-model="email" type="email" class="field-input" required placeholder="email@app.com">
                </div>

                <div class="field-group">
                    <label class="field-label">Kata Sandi</label>
                    <div style="display: flex; gap: 8px; align-items: stretch">
                        <input
                            v-model="password"
                            :type="showPassword ? 'text' : 'password'"
                            class="field-input"
                            style="flex: 1"
                            required
                            placeholder="••••••••"
                        >
                        <button
                            type="button"
                            class="btn-mini"
                            style="white-space: nowrap; padding: 0 12px"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                            @click="showPassword = !showPassword"
                        >
                            {{ showPassword ? '🙈 Sembunyi' : '👁 Lihat' }}
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-start" style="width: 100%; margin-top: 8px" :disabled="submitting">
                    {{ submitting ? 'MEMPROSES...' : (mode === 'login' ? 'MASUK SEKARANG' : 'BUAT AKUN') }}
                </button>
            </form>
        </div>
    </div>
</template>

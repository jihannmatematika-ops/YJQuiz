<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'updated-user', 'logout', 'toast']);

const tab = ref('history');
const attempts = ref([]);
const stats = ref({ total_attempts: 0, best_score: 0, avg_score: 0 });
const loading = ref(false);

const profileForm = ref({
    name: props.user.name || '',
    avatar_emoji: props.user.avatar_emoji || '🎒',
    school_name: props.user.school_name || '',
    class_name: props.user.class_name || '',
    nip_or_nis: props.user.nip_or_nis || '',
    bio: props.user.bio || '',
    password: '',
});

const avatarChoices = ['🎒', '🧒', '👧', '👦', '🌟', '🦊', '🚀'];

async function loadData() {
    loading.value = true;
    try {
        const [profileRes, attemptsRes] = await Promise.all([
            axios.get('/api/profile'),
            axios.get('/api/student/attempts'),
        ]);
        stats.value = profileRes.data.stats || stats.value;
        attempts.value = attemptsRes.data.attempts || [];
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat data siswa.' });
    } finally {
        loading.value = false;
    }
}

async function saveProfile() {
    try {
        const { data } = await axios.put('/api/profile', profileForm.value);
        profileForm.value.password = '';
        emit('updated-user', data.user);
        emit('toast', { type: 'success', message: 'Profil siswa berhasil diperbarui!' });
    } catch (err) {
        emit('toast', { type: 'error', message: err.response?.data?.message || 'Gagal menyimpan profil.' });
    }
}

async function handleLogout() {
    await axios.post('/api/auth/logout');
    emit('logout');
    emit('close');
}

function formatDate(iso) {
    if (!iso) return '-';
    return new Date(iso).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

onMounted(loadData);
</script>

<template>
    <div class="modal-backdrop" @click.self="$emit('close')">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title">{{ user.avatar_emoji || '🎒' }} Dashboard Siswa</h3>
                <div style="display: flex; gap: 8px">
                    <button type="button" class="btn-mini danger" @click="handleLogout">Keluar</button>
                    <button type="button" class="btn-close" @click="$emit('close')">✕ Tutup</button>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-num">{{ stats.total_attempts }}</div>
                    <div class="stat-lbl">Kuis Selesai</div>
                </div>
                <div class="stat-box">
                    <div class="stat-num">{{ stats.best_score }}</div>
                    <div class="stat-lbl">Nilai Terbaik</div>
                </div>
                <div class="stat-box">
                    <div class="stat-num">{{ stats.avg_score }}</div>
                    <div class="stat-lbl">Rata-rata</div>
                </div>
            </div>

            <div v-if="user.teacher" class="list-item" style="margin-bottom: 14px">
                <div class="item-meta">
                    <div class="item-title">👩‍🏫 Guru Pembimbing: {{ user.teacher.name }}</div>
                    <div class="item-sub">Kelas: {{ user.class_name || user.teacher.class_name || '-' }} • {{ user.school_name || '-' }}</div>
                </div>
            </div>

            <div class="tabs-row">
                <button type="button" class="tab-pill" :class="{ active: tab === 'history' }" @click="tab = 'history'">
                    Riwayat Nilai ({{ attempts.length }})
                </button>
                <button type="button" class="tab-pill" :class="{ active: tab === 'profile' }" @click="tab = 'profile'">
                    Profil Saya
                </button>
            </div>

            <template v-if="tab === 'history'">
                <div v-if="loading" class="item-sub" style="text-align: center; padding: 16px">Memuat riwayat nilai...</div>
                <div v-else-if="attempts.length === 0" class="item-sub" style="text-align: center; padding: 16px">
                    Kamu belum mengerjakan kuis. Tutup jendela ini dan klik MULAI MAIN!
                </div>
                <div v-else>
                    <div v-for="a in attempts" :key="a.id" class="list-item">
                        <div class="item-meta">
                            <div class="item-title">{{ a.quiz?.title || 'Kuis Matematika' }}</div>
                            <div class="item-sub">
                                Benar {{ a.correct_count }} / {{ a.total_questions }} soal • {{ formatDate(a.completed_at || a.created_at) }}
                            </div>
                        </div>
                        <span class="tag-score" style="font-weight: 700">{{ a.score }} pt</span>
                    </div>
                </div>
            </template>

            <template v-else>
                <form @submit.prevent="saveProfile">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                        <div class="field-group">
                            <label class="field-label">Nama Lengkap</label>
                            <input v-model="profileForm.name" type="text" class="field-input" required>
                        </div>
                        <div class="field-group">
                            <label class="field-label">Avatar</label>
                            <select v-model="profileForm.avatar_emoji" class="field-select">
                                <option v-for="em in avatarChoices" :key="em" :value="em">{{ em }}</option>
                            </select>
                        </div>
                        <div class="field-group">
                            <label class="field-label">NIS</label>
                            <input v-model="profileForm.nip_or_nis" type="text" class="field-input">
                        </div>
                        <div class="field-group">
                            <label class="field-label">Kelas</label>
                            <input v-model="profileForm.class_name" type="text" class="field-input" placeholder="Kelas 5A">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Nama Sekolah</label>
                        <input v-model="profileForm.school_name" type="text" class="field-input">
                    </div>
                    <div class="field-group">
                        <label class="field-label">Bio / Moto Belajar</label>
                        <textarea v-model="profileForm.bio" rows="2" class="field-textarea"></textarea>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Kata Sandi Baru (opsional)</label>
                        <input v-model="profileForm.password" type="password" class="field-input" placeholder="Kosongkan jika tidak diubah">
                    </div>
                    <button type="submit" class="btn-start" style="width: 100%">SIMPAN PROFIL SISWA</button>
                </form>
            </template>
        </div>
    </div>
</template>

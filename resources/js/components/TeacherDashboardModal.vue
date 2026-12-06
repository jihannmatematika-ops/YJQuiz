<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import StudentQuestionAssignModal from './StudentQuestionAssignModal.vue';
import QuestionManager from './QuestionManager.vue';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
    quiz: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'updated-user', 'refresh-quiz', 'logout', 'toast']);

const tab = ref('students');
const students = ref([]);
const attempts = ref([]);
const stats = ref({ total_students: 0, total_attempts: 0, avg_score: 0 });
const search = ref('');
const loading = ref(false);

const showStudentForm = ref(false);
const editingStudentId = ref(null);
const assigningStudent = ref(null);
const studentForm = ref({
    name: '',
    email: '',
    password: '',
    class_name: '',
    school_name: '',
    nip_or_nis: '',
    avatar_emoji: '🎒',
});

const profileForm = ref({
    name: props.user.name || '',
    avatar_emoji: props.user.avatar_emoji || '👩‍🏫',
    school_name: props.user.school_name || '',
    class_name: props.user.class_name || '',
    nip_or_nis: props.user.nip_or_nis || '',
    bio: props.user.bio || '',
    password: '',
});

const avatarChoices = ['👩‍🏫', '👨‍🏫', '🎓', '📚', '⭐', '🦉'];
const studentAvatars = ['🎒', '🧒', '👧', '👦', '🌟', '🦊'];

async function loadOverview() {
    try {
        const { data } = await axios.get('/api/profile');
        stats.value = data.stats || stats.value;
    } catch {
        // Ignore silent refresh error
    }
}

async function loadStudents() {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/teacher/students', {
            params: search.value.trim() ? { search: search.value.trim() } : {},
        });
        students.value = data.students || [];
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat daftar siswa didik.' });
    } finally {
        loading.value = false;
    }
}

async function loadAttempts() {
    try {
        const { data } = await axios.get('/api/teacher/attempts');
        attempts.value = data.attempts || [];
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat nilai siswa.' });
    }
}

function openAddStudent() {
    editingStudentId.value = null;
    studentForm.value = {
        name: '',
        email: '',
        password: '',
        class_name: props.user.class_name || 'Kelas 5A',
        school_name: props.user.school_name || '',
        nip_or_nis: '',
        avatar_emoji: '🎒',
    };
    showStudentForm.value = true;
}

function openEditStudent(s) {
    editingStudentId.value = s.id;
    studentForm.value = {
        name: s.name,
        email: s.email,
        password: '',
        class_name: s.class_name || '',
        school_name: s.school_name || '',
        nip_or_nis: s.nip_or_nis || '',
        avatar_emoji: s.avatar_emoji || '🎒',
    };
    showStudentForm.value = true;
}

async function saveStudent() {
    try {
        if (editingStudentId.value) {
            await axios.put(`/api/teacher/students/${editingStudentId.value}`, studentForm.value);
            emit('toast', { type: 'success', message: 'Data siswa diperbarui!' });
        } else {
            await axios.post('/api/teacher/students', studentForm.value);
            emit('toast', { type: 'success', message: 'Siswa baru ditambahkan!' });
        }
        showStudentForm.value = false;
        await Promise.all([loadStudents(), loadOverview()]);
    } catch (err) {
        emit('toast', { type: 'error', message: err.response?.data?.message || 'Gagal menyimpan data siswa.' });
    }
}

async function deleteStudent(id) {
    try {
        await axios.delete(`/api/teacher/students/${id}`);
        emit('toast', { type: 'success', message: 'Siswa dihapus.' });
        await Promise.all([loadStudents(), loadAttempts(), loadOverview()]);
    } catch {
        emit('toast', { type: 'error', message: 'Gagal menghapus siswa.' });
    }
}

async function saveProfile() {
    try {
        const { data } = await axios.put('/api/profile', profileForm.value);
        profileForm.value.password = '';
        emit('updated-user', data.user);
        emit('toast', { type: 'success', message: 'Profil guru berhasil disimpan!' });
    } catch (err) {
        emit('toast', { type: 'error', message: err.response?.data?.message || 'Gagal menyimpan profil.' });
    }
}

async function handleLogout() {
    await axios.post('/api/auth/logout');
    emit('logout');
    emit('close');
}

onMounted(() => {
    loadOverview();
    loadStudents();
    loadAttempts();
});
</script>

<template>
    <div class="modal-backdrop" @click.self="$emit('close')">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title">{{ user.avatar_emoji || '👩‍🏫' }} Dashboard Guru</h3>
                <div style="display: flex; gap: 8px">
                    <button type="button" class="btn-mini danger" @click="handleLogout">Keluar</button>
                    <button type="button" class="btn-close" @click="$emit('close')">✕ Tutup</button>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-num">{{ stats.total_students }}</div>
                    <div class="stat-lbl">Siswa Didik</div>
                </div>
                <div class="stat-box">
                    <div class="stat-num">{{ stats.total_attempts }}</div>
                    <div class="stat-lbl">Kuis Dikerjakan</div>
                </div>
                <div class="stat-box">
                    <div class="stat-num">{{ stats.avg_score }}</div>
                    <div class="stat-lbl">Rata-rata Kelas</div>
                </div>
            </div>

            <div class="tabs-row">
                <button type="button" class="tab-pill" :class="{ active: tab === 'students' }" @click="tab = 'students'">
                    Siswa Didik ({{ students.length }})
                </button>
                <button type="button" class="tab-pill" :class="{ active: tab === 'questions' }" @click="tab = 'questions'">
                    Kelola Soal & Jawaban
                </button>
                <button type="button" class="tab-pill" :class="{ active: tab === 'attempts' }" @click="tab = 'attempts'">
                    Nilai Kelas ({{ attempts.length }})
                </button>
                <button type="button" class="tab-pill" :class="{ active: tab === 'profile' }" @click="tab = 'profile'">
                    Profil Guru
                </button>
            </div>

            <template v-if="tab === 'students'">
                <div v-if="showStudentForm" class="list-item" style="display: block; background: #fffdf5">
                    <h4 style="margin-bottom: 10px; color: #470000">
                        {{ editingStudentId ? 'Edit Data Siswa' : 'Tambah Siswa Didik Baru' }}
                    </h4>
                    <form @submit.prevent="saveStudent">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                            <div class="field-group">
                                <label class="field-label">Nama Siswa</label>
                                <input v-model="studentForm.name" type="text" class="field-input" required>
                            </div>
                            <div class="field-group">
                                <label class="field-label">Email Login</label>
                                <input v-model="studentForm.email" type="email" class="field-input" required>
                            </div>
                            <div class="field-group">
                                <label class="field-label">NIS</label>
                                <input v-model="studentForm.nip_or_nis" type="text" class="field-input" placeholder="20260501">
                            </div>
                            <div class="field-group">
                                <label class="field-label">Kelas</label>
                                <input v-model="studentForm.class_name" type="text" class="field-input" placeholder="Kelas 5A">
                            </div>
                            <div class="field-group">
                                <label class="field-label">Sekolah</label>
                                <input v-model="studentForm.school_name" type="text" class="field-input">
                            </div>
                            <div class="field-group">
                                <label class="field-label">Avatar</label>
                                <select v-model="studentForm.avatar_emoji" class="field-select">
                                    <option v-for="em in studentAvatars" :key="em" :value="em">{{ em }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="field-label">
                                Kata Sandi {{ editingStudentId ? '(kosongkan jika tidak diubah)' : '' }}
                            </label>
                            <input
                                v-model="studentForm.password"
                                type="password"
                                class="field-input"
                                :required="!editingStudentId"
                                placeholder="Minimal 6 karakter"
                            >
                        </div>
                        <div style="display: flex; gap: 8px; justify-content: flex-end">
                            <button type="button" class="btn-mini" @click="showStudentForm = false">Batal</button>
                            <button type="submit" class="btn-mini" style="background: #2e7d32; color: #fff">Simpan Siswa</button>
                        </div>
                    </form>
                </div>

                <div class="toolbar-row">
                    <input
                        v-model="search"
                        type="text"
                        class="field-input"
                        style="flex: 1; min-width: 160px"
                        placeholder="Cari nama, NIS, atau kelas..."
                        @keydown.enter="loadStudents"
                    >
                    <button type="button" class="btn-mini" @click="loadStudents">Cari</button>
                    <button type="button" class="btn-mini" style="background: #2e7d32; color: #fff" @click="openAddStudent">
                        + Tambah Siswa
                    </button>
                </div>

                <div v-if="loading" class="item-sub" style="text-align: center; padding: 16px">Memuat data siswa...</div>
                <div v-else-if="students.length === 0" class="item-sub" style="text-align: center; padding: 16px">
                    Belum ada siswa didik terdaftar.
                </div>
                <div v-else>
                    <div v-for="s in students" :key="s.id" class="list-item">
                        <div class="item-meta">
                            <div class="item-title">
                                {{ s.avatar_emoji || '🎒' }} {{ s.name }}
                                <span v-if="s.class_name" class="tag-count" style="background: #540000; color: #ffd54f; margin-left: 6px">
                                    {{ s.class_name }}
                                </span>
                            </div>
                            <div class="item-sub">
                                {{ s.email }} • NIS: {{ s.nip_or_nis || '-' }} • Main {{ s.attempts_count || 0 }}x • Tertinggi: {{ s.attempts_max_score ?? 0 }} pt • Soal: <strong>{{ s.assigned_questions_count > 0 ? `${s.assigned_questions_count} soal khusus` : 'Default' }}</strong>
                            </div>
                        </div>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap">
                            <button
                                type="button"
                                class="btn-mini"
                                style="background: #540000; color: #ffd54f"
                                @click="assigningStudent = s"
                            >
                                Atur Soal
                            </button>
                            <button type="button" class="btn-mini" @click="openEditStudent(s)">Edit</button>
                            <button type="button" class="btn-mini danger" @click="deleteStudent(s.id)">Hapus</button>
                        </div>
                    </div>
                </div>
            </template>

            <template v-else-if="tab === 'questions'">
                <QuestionManager
                    :quiz-id="quiz.id"
                    @refresh-quiz="$emit('refresh-quiz')"
                    @toast="(p) => $emit('toast', p)"
                />
            </template>

            <template v-else-if="tab === 'attempts'">
                <div v-if="attempts.length === 0" class="item-sub" style="text-align: center; padding: 16px">
                    Belum ada riwayat nilai dari siswa didik Anda.
                </div>
                <div v-else>
                    <div v-for="a in attempts" :key="a.id" class="list-item">
                        <div class="item-meta">
                            <div class="item-title">{{ a.student_name }}</div>
                            <div class="item-sub">
                                Benar {{ a.correct_count }} / {{ a.total_questions }} soal • Kelas: {{ a.user?.class_name || '-' }}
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
                            <label class="field-label">NIP</label>
                            <input v-model="profileForm.nip_or_nis" type="text" class="field-input">
                        </div>
                        <div class="field-group">
                            <label class="field-label">Kelas Ampuan</label>
                            <input v-model="profileForm.class_name" type="text" class="field-input" placeholder="Kelas 5A">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Nama Sekolah</label>
                        <input v-model="profileForm.school_name" type="text" class="field-input">
                    </div>
                    <div class="field-group">
                        <label class="field-label">Bio / Catatan</label>
                        <textarea v-model="profileForm.bio" rows="2" class="field-textarea"></textarea>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Kata Sandi Baru (opsional)</label>
                        <input v-model="profileForm.password" type="password" class="field-input" placeholder="Kosongkan jika tidak diubah">
                    </div>
                    <button type="submit" class="btn-start" style="width: 100%">SIMPAN PROFIL GURU</button>
                </form>
            </template>
        </div>
    </div>

    <StudentQuestionAssignModal
        v-if="assigningStudent"
        :student="assigningStudent"
        @close="assigningStudent = null"
        @saved="loadStudents"
        @toast="(p) => $emit('toast', p)"
    />
</template>

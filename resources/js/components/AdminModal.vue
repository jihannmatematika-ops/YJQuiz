<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    quiz: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'refresh-quiz', 'logout', 'toast']);

const tab = ref('questions');
const questions = ref([]);
const attempts = ref([]);
const search = ref('');
const topicFilter = ref('');
const loading = ref(false);

const editingId = ref(null);
const showForm = ref(false);
const form = ref({
    topic: 'Pecahan',
    question_text: '',
    illustration_svg: '',
    opt0: '',
    opt1: '',
    opt2: '',
    opt3: '',
    correct_index: 0,
    points: 10,
});

const topics = computed(() => {
    const set = new Set(questions.value.map((q) => q.topic).filter(Boolean));
    return Array.from(set);
});

async function loadQuestions() {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/questions', {
            params: {
                ...(search.value.trim() ? { search: search.value.trim() } : {}),
                ...(topicFilter.value ? { topic: topicFilter.value } : {}),
            },
        });
        questions.value = data.questions || [];
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat daftar soal.' });
    } finally {
        loading.value = false;
    }
}

async function loadAttempts() {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/attempts');
        attempts.value = data.attempts || [];
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat riwayat nilai.' });
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    editingId.value = null;
    form.value = {
        topic: 'Umum',
        question_text: '',
        illustration_svg: '',
        opt0: '',
        opt1: '',
        opt2: '',
        opt3: '',
        correct_index: 0,
        points: 10,
    };
    showForm.value = true;
}

function openEdit(q) {
    editingId.value = q.id;
    form.value = {
        topic: q.topic || 'Umum',
        question_text: q.question_text,
        illustration_svg: q.illustration_svg || '',
        opt0: q.options[0] || '',
        opt1: q.options[1] || '',
        opt2: q.options[2] || '',
        opt3: q.options[3] || '',
        correct_index: q.correct_index,
        points: q.points || 10,
    };
    showForm.value = true;
}

async function saveQuestion() {
    const payload = {
        quiz_id: props.quiz.id,
        topic: form.value.topic,
        question_text: form.value.question_text,
        illustration_svg: form.value.illustration_svg || null,
        options: [form.value.opt0, form.value.opt1, form.value.opt2, form.value.opt3],
        correct_index: Number(form.value.correct_index),
        points: Number(form.value.points) || 10,
    };

    try {
        if (editingId.value) {
            await axios.put(`/api/questions/${editingId.value}`, payload);
            emit('toast', { type: 'success', message: 'Soal berhasil diperbarui!' });
        } else {
            await axios.post('/api/questions', payload);
            emit('toast', { type: 'success', message: 'Soal baru berhasil ditambahkan!' });
        }
        showForm.value = false;
        await loadQuestions();
        emit('refresh-quiz');
    } catch (err) {
        emit('toast', { type: 'error', message: err.response?.data?.message || 'Gagal menyimpan soal.' });
    }
}

async function deleteQuestion(id) {
    try {
        await axios.delete(`/api/questions/${id}`);
        emit('toast', { type: 'success', message: 'Soal dihapus.' });
        await loadQuestions();
        emit('refresh-quiz');
    } catch {
        emit('toast', { type: 'error', message: 'Gagal menghapus soal.' });
    }
}

async function deleteAttempt(id) {
    try {
        await axios.delete(`/api/attempts/${id}`);
        emit('toast', { type: 'success', message: 'Riwayat nilai dihapus.' });
        await loadAttempts();
    } catch {
        emit('toast', { type: 'error', message: 'Gagal menghapus riwayat.' });
    }
}

async function handleLogout() {
    await axios.post('/api/auth/logout');
    emit('logout');
    emit('close');
}

onMounted(() => {
    loadQuestions();
    loadAttempts();
});
</script>

<template>
    <div class="modal-backdrop" @click.self="$emit('close')">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title">⚙ Panel Admin Kuis Math</h3>
                <div style="display: flex; gap: 8px">
                    <button type="button" class="btn-mini danger" @click="handleLogout">Keluar</button>
                    <button type="button" class="btn-close" @click="$emit('close')">✕ Tutup</button>
                </div>
            </div>

            <div class="tabs-row">
                <button type="button" class="tab-pill" :class="{ active: tab === 'questions' }" @click="tab = 'questions'">
                    Daftar Soal ({{ questions.length }})
                </button>
                <button type="button" class="tab-pill" :class="{ active: tab === 'attempts' }" @click="tab = 'attempts'">
                    Riwayat Nilai ({{ attempts.length }})
                </button>
            </div>

            <template v-if="tab === 'questions'">
                <div v-if="showForm" class="list-item" style="display: block; background: #fffdf5">
                    <h4 style="margin-bottom: 10px; color: #470000">
                        {{ editingId ? 'Edit Soal' : 'Tambah Soal Baru' }}
                    </h4>
                    <form @submit.prevent="saveQuestion">
                        <div class="field-group">
                            <label class="field-label">Topik</label>
                            <input v-model="form.topic" type="text" class="field-input" placeholder="Misal: Pecahan">
                        </div>
                        <div class="field-group">
                            <label class="field-label">Pertanyaan</label>
                            <textarea v-model="form.question_text" rows="2" class="field-textarea" required></textarea>
                        </div>
                        <div class="field-group">
                            <label class="field-label">Ilustrasi SVG (opsional)</label>
                            <textarea v-model="form.illustration_svg" rows="2" class="field-textarea" placeholder="<svg ...>...</svg>"></textarea>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                            <div class="field-group">
                                <label class="field-label">Pilihan A (▲)</label>
                                <input v-model="form.opt0" type="text" class="field-input" required>
                            </div>
                            <div class="field-group">
                                <label class="field-label">Pilihan B (◆)</label>
                                <input v-model="form.opt1" type="text" class="field-input" required>
                            </div>
                            <div class="field-group">
                                <label class="field-label">Pilihan C (●)</label>
                                <input v-model="form.opt2" type="text" class="field-input" required>
                            </div>
                            <div class="field-group">
                                <label class="field-label">Pilihan D (■)</label>
                                <input v-model="form.opt3" type="text" class="field-input" required>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                            <div class="field-group">
                                <label class="field-label">Jawaban Benar</label>
                                <select v-model="form.correct_index" class="field-select">
                                    <option :value="0">Pilihan A (▲)</option>
                                    <option :value="1">Pilihan B (◆)</option>
                                    <option :value="2">Pilihan C (●)</option>
                                    <option :value="3">Pilihan D (■)</option>
                                </select>
                            </div>
                            <div class="field-group">
                                <label class="field-label">Poin</label>
                                <input v-model="form.points" type="number" min="1" max="100" class="field-input">
                            </div>
                        </div>
                        <div style="display: flex; gap: 8px; justify-content: flex-end">
                            <button type="button" class="btn-mini" @click="showForm = false">Batal</button>
                            <button type="submit" class="btn-mini" style="background: #2e7d32; color: #fff">Simpan Soal</button>
                        </div>
                    </form>
                </div>

                <div class="toolbar-row">
                    <input
                        v-model="search"
                        type="text"
                        class="field-input"
                        style="flex: 1; min-width: 160px"
                        placeholder="Cari soal..."
                        @keydown.enter="loadQuestions"
                    >
                    <select v-model="topicFilter" class="field-select" style="width: auto" @change="loadQuestions">
                        <option value="">Semua Topik</option>
                        <option v-for="t in topics" :key="t" :value="t">{{ t }}</option>
                    </select>
                    <button type="button" class="btn-mini" @click="loadQuestions">Filter</button>
                    <button type="button" class="btn-mini" style="background: #2e7d32; color: #fff" @click="openCreate">+ Tambah Soal</button>
                </div>

                <div v-for="(q, idx) in questions" :key="q.id" class="list-item">
                    <div class="item-meta">
                        <div class="item-title">{{ idx + 1 }}. {{ q.question_text }}</div>
                        <div class="item-sub">
                            Topik: {{ q.topic || 'Umum' }} • Jawaban: {{ q.options[q.correct_index] }} ({{ q.points }} pt)
                        </div>
                    </div>
                    <div style="display: flex; gap: 6px">
                        <button type="button" class="btn-mini" @click="openEdit(q)">Edit</button>
                        <button type="button" class="btn-mini danger" @click="deleteQuestion(q.id)">Hapus</button>
                    </div>
                </div>
            </template>

            <template v-else>
                <div v-if="attempts.length === 0" class="item-sub" style="text-align: center; padding: 16px">
                    Belum ada riwayat nilai siswa.
                </div>
                <div v-for="a in attempts" :key="a.id" class="list-item">
                    <div class="item-meta">
                        <div class="item-title">{{ a.student_name }} — {{ a.score }} pt</div>
                        <div class="item-sub">Benar {{ a.correct_count }} / {{ a.total_questions }} soal</div>
                    </div>
                    <button type="button" class="btn-mini danger" @click="deleteAttempt(a.id)">Hapus</button>
                </div>
            </template>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    quizId: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['refresh-quiz', 'loaded-count', 'toast']);

const questions = ref([]);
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
        emit('loaded-count', questions.value.length);
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat daftar soal.' });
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
        quiz_id: props.quizId,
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
            emit('toast', { type: 'success', message: 'Soal & jawaban berhasil diperbarui!' });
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

onMounted(loadQuestions);
</script>

<template>
    <div>
        <div v-if="showForm" class="list-item" style="display: block; background: #fffdf5">
            <h4 style="margin-bottom: 10px; color: #470000">
                {{ editingId ? 'Edit Soal & Jawaban' : 'Tambah Soal & Jawaban Baru' }}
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
                        <label class="field-label">Kunci Jawaban Benar</label>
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
                placeholder="Cari soal atau topik..."
                @keydown.enter="loadQuestions"
            >
            <select v-model="topicFilter" class="field-select" style="width: auto" @change="loadQuestions">
                <option value="">Semua Topik</option>
                <option v-for="t in topics" :key="t" :value="t">{{ t }}</option>
            </select>
            <button type="button" class="btn-mini" @click="loadQuestions">Filter</button>
            <button type="button" class="btn-mini" style="background: #2e7d32; color: #fff" @click="openCreate">+ Tambah Soal</button>
        </div>

        <div v-if="loading" class="item-sub" style="text-align: center; padding: 16px">Memuat daftar soal...</div>
        <div v-else-if="questions.length === 0" class="item-sub" style="text-align: center; padding: 16px">
            Belum ada soal yang cocok.
        </div>
        <div v-else>
            <div v-for="(q, idx) in questions" :key="q.id" class="list-item">
                <div class="item-meta">
                    <div class="item-title">{{ idx + 1 }}. {{ q.question_text }}</div>
                    <div class="item-sub">
                        Topik: {{ q.topic || 'Umum' }} • Jawaban: <strong>{{ q.options[q.correct_index] }}</strong> ({{ q.points }} pt)
                    </div>
                </div>
                <div style="display: flex; gap: 6px">
                    <button type="button" class="btn-mini" @click="openEdit(q)">Edit</button>
                    <button type="button" class="btn-mini danger" @click="deleteQuestion(q.id)">Hapus</button>
                </div>
            </div>
        </div>
    </div>
</template>

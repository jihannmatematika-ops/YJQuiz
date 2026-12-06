<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    student: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'saved', 'toast']);

const questions = ref([]);
const selectedIds = ref([]);
const loading = ref(true);
const saving = ref(false);

async function loadAssignment() {
    loading.value = true;
    try {
        const { data } = await axios.get(`/api/teacher/students/${props.student.id}/questions`);
        questions.value = data.questions || [];
        selectedIds.value = data.assigned_question_ids || [];
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat daftar soal siswa.' });
    } finally {
        loading.value = false;
    }
}

function toggleQuestion(id) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((qId) => qId !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function selectAll() {
    selectedIds.value = questions.value.map((q) => q.id);
}

function clearAll() {
    selectedIds.value = [];
}

async function saveAssignment() {
    saving.value = true;
    try {
        const { data } = await axios.put(`/api/teacher/students/${props.student.id}/questions`, {
            question_ids: selectedIds.value,
        });
        emit('toast', { type: 'success', message: data.message || 'Penugasan soal disimpan.' });
        emit('saved');
        emit('close');
    } catch (err) {
        emit('toast', { type: 'error', message: err.response?.data?.message || 'Gagal menyimpan penugasan soal.' });
    } finally {
        saving.value = false;
    }
}

onMounted(loadAssignment);
</script>

<template>
    <div class="modal-backdrop" style="z-index: 110" @click.self="$emit('close')">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title">
                    📝 Atur Soal untuk {{ student.name }}
                </h3>
                <button type="button" class="btn-close" @click="$emit('close')">✕ Tutup</button>
            </div>

            <p class="item-sub" style="margin-bottom: 12px">
                Centang soal-soal tertentu yang wajib dikerjakan oleh <strong>{{ student.name }}</strong>.
                Jika tidak ada yang dicentang (0 soal), siswa akan mengerjakan semua soal default.
            </p>

            <div class="toolbar-row" style="justify-content: space-between; align-items: center">
                <div style="display: flex; gap: 6px">
                    <button type="button" class="btn-mini" @click="selectAll">Pilih Semua</button>
                    <button type="button" class="btn-mini" @click="clearAll">Reset Default (0)</button>
                </div>
                <span class="tag-score" style="font-weight: 700">
                    Terpilih: {{ selectedIds.length }} soal
                </span>
            </div>

            <div v-if="loading" class="item-sub" style="text-align: center; padding: 20px">
                Memuat daftar soal...
            </div>

            <div v-else style="max-height: 46vh; overflow-y: auto; margin-bottom: 14px">
                <label
                    v-for="(q, idx) in questions"
                    :key="q.id"
                    class="list-item"
                    style="cursor: pointer; justify-content: flex-start"
                >
                    <input
                        type="checkbox"
                        :checked="selectedIds.includes(q.id)"
                        style="width: 20px; height: 20px; accent-color: #540000; flex-shrink: 0"
                        @change="toggleQuestion(q.id)"
                    >
                    <div class="item-meta">
                        <div class="item-title">{{ idx + 1 }}. {{ q.question_text }}</div>
                        <div class="item-sub">Topik: {{ q.topic || 'Umum' }} • {{ q.points || 10 }} pt</div>
                    </div>
                </label>
            </div>

            <div style="display: flex; gap: 8px; justify-content: flex-end">
                <button type="button" class="btn-mini" @click="$emit('close')">Batal</button>
                <button
                    type="button"
                    class="btn-mini"
                    style="background: #2e7d32; color: #fff; padding: 8px 16px"
                    :disabled="saving"
                    @click="saveAssignment"
                >
                    {{ saving ? 'Menyimpan...' : 'Simpan Penugasan Soal' }}
                </button>
            </div>
        </div>
    </div>
</template>

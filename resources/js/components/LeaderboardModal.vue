<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const emit = defineEmits(['close', 'toast']);

const attempts = ref([]);
const search = ref('');
const loading = ref(false);

async function fetchAttempts() {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/attempts', {
            params: search.value.trim() ? { search: search.value.trim() } : {},
        });
        attempts.value = data.attempts || [];
    } catch {
        emit('toast', { type: 'error', message: 'Gagal memuat papan nilai.' });
    } finally {
        loading.value = false;
    }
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

onMounted(fetchAttempts);
</script>

<template>
    <div class="modal-backdrop" @click.self="$emit('close')">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title">★ Papan Nilai Siswa</h3>
                <button type="button" class="btn-close" @click="$emit('close')">✕ Tutup</button>
            </div>

            <div class="toolbar-row">
                <input
                    v-model="search"
                    type="text"
                    class="field-input"
                    style="flex: 1; min-width: 180px"
                    placeholder="Cari nama siswa..."
                    @keydown.enter="fetchAttempts"
                >
                <button type="button" class="btn-mini" @click="fetchAttempts">Cari</button>
            </div>

            <div v-if="loading" class="item-sub" style="text-align: center; padding: 20px">
                Memuat data nilai...
            </div>

            <div v-else-if="attempts.length === 0" class="item-sub" style="text-align: center; padding: 20px">
                Belum ada riwayat nilai. Ayo mainkan kuisnya!
            </div>

            <div v-else>
                <div v-for="(item, idx) in attempts" :key="item.id" class="list-item">
                    <div class="item-meta">
                        <div class="item-title">#{{ idx + 1 }} • {{ item.student_name }}</div>
                        <div class="item-sub">
                            Benar {{ item.correct_count }} / {{ item.total_questions }} soal • {{ formatDate(item.completed_at || item.created_at) }}
                        </div>
                    </div>
                    <span class="tag-score" style="font-weight: 700">{{ item.score }} pt</span>
                </div>
            </div>
        </div>
    </div>
</template>

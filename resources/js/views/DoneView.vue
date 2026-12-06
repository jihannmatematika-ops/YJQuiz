<script setup>
import { computed } from 'vue';

const props = defineProps({
    studentName: {
        type: String,
        required: true,
    },
    score: {
        type: Number,
        required: true,
    },
    maxScore: {
        type: Number,
        default: 100,
    },
});

defineEmits(['retry']);

const doneMessage = computed(() => {
    if (props.score >= props.maxScore) {
        return 'Nilai sempurna! Kamu jago banget ngitung soal kelas 5.';
    }
    if (props.score >= 70) {
        return 'Keren banget! Hasil hitunganmu sudah mantap.';
    }
    return 'Bagus! Coba lagi biar nilainya makin tinggi.';
});
</script>

<template>
    <section id="screen-done" class="card view-enter">
        <div class="done-badge">SELESAI</div>
        <h2 class="done-title" id="done-title">Mantap, {{ studentName }}!</h2>
        <div class="done-score" id="done-score">{{ score }}</div>
        <p class="done-msg" id="done-msg">{{ doneMessage }}</p>
        <button type="button" class="btn-start" id="retry-btn" @click="$emit('retry')">
            MAIN LAGI ↻
        </button>
    </section>
</template>

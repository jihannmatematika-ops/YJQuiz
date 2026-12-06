<script setup>
defineProps({
    studentName: {
        type: String,
        required: true,
    },
    question: {
        type: Object,
        required: true,
    },
    currentIndex: {
        type: Number,
        required: true,
    },
    totalQuestions: {
        type: Number,
        required: true,
    },
    score: {
        type: Number,
        required: true,
    },
    locked: {
        type: Boolean,
        required: true,
    },
    selectedChoice: {
        type: Number,
        default: null,
    },
});

defineEmits(['pick', 'next']);

const syms = ['▲', '◆', '●', '■'];
</script>

<template>
    <section id="screen-quiz" class="card view-enter">
        <div class="quiz-top">
            <div class="quiz-left">
                <span class="tag-name" id="show-name">{{ studentName }}</span>
                <span class="tag-count" id="show-count">{{ currentIndex + 1 }} / {{ totalQuestions }}</span>
            </div>
            <div class="quiz-right">
                <span class="tag-score" id="show-score">{{ score }} pt</span>
            </div>
        </div>

        <div class="progress-line">
            <div
                class="progress-bar"
                id="progress-bar"
                :style="{ width: `${((currentIndex + 1) / totalQuestions) * 100}%` }"
            ></div>
        </div>

        <div class="static-pic" id="static-pic" v-html="question.illustration_svg"></div>

        <h2 class="q-text" id="q-text">{{ question.question_text }}</h2>

        <div class="grid-opts" id="grid-opts">
            <button
                v-for="(txt, i) in question.options"
                :key="i"
                type="button"
                class="opt-btn"
                :class="[
                    `opt-c${i}`,
                    locked && i === question.correct_index ? 'right-ans' : '',
                    locked && i !== question.correct_index && i === selectedChoice ? 'wrong-ans' : '',
                    locked && i !== question.correct_index && i !== selectedChoice ? 'dim-ans' : '',
                ]"
                :disabled="locked"
                @click="$emit('pick', i)"
            >
                <span class="opt-sym">{{ syms[i] }}</span>
                <span>{{ txt }}</span>
            </button>
        </div>

        <div
            v-if="locked"
            class="result-strip"
            :class="selectedChoice === question.correct_index ? 'ok' : 'no'"
            id="result-strip"
        >
            {{
                selectedChoice === question.correct_index
                    ? `Benar! +${question.points || 10} pt`
                    : `Jawaban yang benar: ${question.options[question.correct_index]}`
            }}
        </div>

        <div class="footer-action">
            <button
                v-if="locked"
                type="button"
                class="btn-next"
                id="next-btn"
                @click="$emit('next')"
            >
                {{ currentIndex === totalQuestions - 1 ? 'LIHAT HASIL ▶' : 'SOAL BERIKUTNYA ▶' }}
            </button>
        </div>
    </section>
</template>

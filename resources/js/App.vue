<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';
import TopBar from './components/TopBar.vue';
import HomeView from './views/HomeView.vue';
import QuizView from './views/QuizView.vue';
import DoneView from './views/DoneView.vue';
import LeaderboardModal from './components/LeaderboardModal.vue';
import AuthModal from './components/AuthModal.vue';
import AdminModal from './components/AdminModal.vue';
import TeacherDashboardModal from './components/TeacherDashboardModal.vue';
import StudentDashboardModal from './components/StudentDashboardModal.vue';
import { playSound, startBgmLoop, stopBgmLoop } from './utils/audio';

const quiz = ref({
    id: null,
    brand_label: 'MATEMATIKA SD • KELAS 5',
    badge_label: 'KUIS INTERAKTIF',
    title: 'Petualangan Hitung Kelas 5',
    subtitle: '10 soal pilihan ganda • Tanpa waktu • Langsung kelihatan jawabannya',
    questions: [],
});

const user = ref(null);
const screen = ref('home');
const curtainActive = ref(false);
const loadingQuiz = ref(true);

const studentName = ref('');
const deck = ref([]);
const qIdx = ref(0);
const score = ref(0);
const locked = ref(false);
const selectedChoice = ref(null);
const recordedAnswers = ref([]);

const bgmOn = ref(false);
const sfxOn = ref(true);

const showLeaderboard = ref(false);
const showAuth = ref(false);
const showAdmin = ref(false);
const showTeacher = ref(false);
const showStudent = ref(false);
const toast = ref(null);
let toastTimer = null;

const currentQuestion = computed(() => deck.value[qIdx.value] || null);
const maxScore = computed(() =>
    deck.value.reduce((sum, item) => sum + (item.points || 10), 0) || 100
);

function showToast(payload) {
    toast.value = payload;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = null;
    }, 3200);
}

function shuffleArray(list) {
    const arr = [...list];
    for (let i = arr.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [arr[i], arr[j]] = [arr[j], arr[i]];
    }
    return arr;
}

function buildBalancedDeck(rawList) {
    const baseSlots = [];
    for (let i = 0; i < rawList.length; i++) {
        baseSlots.push(i % 4);
    }
    const targetSlots = shuffleArray(baseSlots);

    return rawList.map((item, idx) => {
        const correctText = item.options[item.correct_index];
        const distractors = shuffleArray(
            item.options.filter((_, i) => i !== item.correct_index)
        );
        const desiredPos = targetSlots[idx];
        const ordered = [...distractors];
        ordered.splice(desiredPos, 0, correctText);

        return {
            id: item.id,
            question_text: item.question_text,
            illustration_svg: item.illustration_svg,
            options: ordered,
            correct_index: desiredPos,
            original_options: item.options,
            original_correct_index: item.correct_index,
            points: item.points || 10,
        };
    });
}

function withTransition(callback) {
    curtainActive.value = true;
    setTimeout(() => {
        callback();
        curtainActive.value = false;
    }, 210);
}

function startBgm() {
    bgmOn.value = true;
    startBgmLoop(() => bgmOn.value);
}

function stopBgm() {
    bgmOn.value = false;
    stopBgmLoop();
}

function toggleBgm() {
    if (bgmOn.value) stopBgm();
    else startBgm();
}

function toggleSfx() {
    sfxOn.value = !sfxOn.value;
    if (sfxOn.value) {
        playSound(true, 660, 0.09, 'sine', 0.1, 0);
    }
}

function handleCanvasTap() {
    if (!bgmOn.value) startBgm();
    playSound(sfxOn.value, 440, 0.08, 'triangle', 0.11, 0);
    playSound(sfxOn.value, 660, 0.12, 'triangle', 0.11, 0.06);
}

function handleInvalidName() {
    playSound(sfxOn.value, 210, 0.14, 'square', 0.08, 0);
}

function startQuiz() {
    if (!quiz.value.questions || quiz.value.questions.length === 0) {
        showToast({ type: 'error', message: 'Belum ada soal tersedia.' });
        return;
    }

    if (!bgmOn.value) startBgm();
    playSound(sfxOn.value, 587.33, 0.12, 'triangle', 0.12, 0);

    deck.value = buildBalancedDeck(quiz.value.questions);
    qIdx.value = 0;
    score.value = 0;
    locked.value = false;
    selectedChoice.value = null;
    recordedAnswers.value = [];

    withTransition(() => {
        screen.value = 'quiz';
    });
}

function handlePick(choice) {
    if (locked.value || !currentQuestion.value) return;
    locked.value = true;
    selectedChoice.value = choice;

    const item = currentQuestion.value;
    const chosenText = item.options[choice];
    const originalSelectedIndex = item.original_options.indexOf(chosenText);

    recordedAnswers.value.push({
        question_id: item.id,
        selected_index: originalSelectedIndex >= 0 ? originalSelectedIndex : choice,
    });

    if (choice === item.correct_index) {
        score.value += item.points || 10;
        playSound(sfxOn.value, 523.25, 0.1, 'triangle', 0.13, 0);
        playSound(sfxOn.value, 659.25, 0.1, 'triangle', 0.13, 0.08);
        playSound(sfxOn.value, 783.99, 0.2, 'triangle', 0.14, 0.16);
    } else {
        playSound(sfxOn.value, 200, 0.14, 'sawtooth', 0.08, 0);
        playSound(sfxOn.value, 150, 0.2, 'sawtooth', 0.08, 0.11);
    }
}

async function handleNext() {
    playSound(sfxOn.value, 523.25, 0.08, 'sine', 0.08, 0);

    if (qIdx.value + 1 < deck.value.length) {
        withTransition(() => {
            qIdx.value++;
            locked.value = false;
            selectedChoice.value = null;
        });
    } else {
        await submitAttempt();
        withTransition(() => {
            screen.value = 'done';
            if (score.value >= maxScore.value) {
                playSound(sfxOn.value, 1046.5, 0.24, 'triangle', 0.14, 0);
            }
        });
    }
}

async function submitAttempt() {
    try {
        await axios.post('/api/attempts', {
            quiz_id: quiz.value.id,
            student_name: studentName.value.trim(),
            answers: recordedAnswers.value,
        });
    } catch {
        showToast({ type: 'error', message: 'Nilai tampil, namun gagal tersimpan ke server.' });
    }
}

function handleRetry() {
    studentName.value = '';
    withTransition(() => {
        screen.value = 'home';
    });
}

async function fetchActiveQuiz() {
    loadingQuiz.value = true;
    try {
        const { data } = await axios.get('/api/quiz/active');
        if (data.quiz) {
            quiz.value = data.quiz;
        }
    } catch {
        showToast({ type: 'error', message: 'Gagal memuat soal kuis dari server.' });
    } finally {
        loadingQuiz.value = false;
    }
}

async function fetchUser() {
    try {
        const { data } = await axios.get('/api/auth/me');
        user.value = data.user || null;
        if (user.value?.role === 'siswa' && !studentName.value) {
            studentName.value = user.value.name.slice(0, 18);
        }
    } catch {
        user.value = null;
    }
}

async function handleAuthenticated(u) {
    user.value = u;
    await fetchActiveQuiz();
    if (u?.role === 'admin') {
        showAdmin.value = true;
    } else if (u?.role === 'guru') {
        showTeacher.value = true;
    } else if (u?.role === 'siswa') {
        studentName.value = u.name.slice(0, 18);
        showStudent.value = true;
    }
}

async function handleLogout() {
    user.value = null;
    await fetchActiveQuiz();
}

onMounted(() => {
    fetchActiveQuiz();
    fetchUser();
});

onBeforeUnmount(() => {
    stopBgm();
});
</script>

<template>
    <div class="transition-curtain" :class="{ active: curtainActive }" id="curtain"></div>

    <TopBar
        :brand-label="quiz.brand_label"
        :bgm-on="bgmOn"
        :sfx-on="sfxOn"
        :user="user"
        @toggle-bgm="toggleBgm"
        @toggle-sfx="toggleSfx"
        @open-leaderboard="showLeaderboard = true"
        @open-admin="showAdmin = true"
        @open-teacher="showTeacher = true"
        @open-student="showStudent = true"
        @open-auth="showAuth = true"
    />

    <main class="shell">
        <HomeView
            v-if="screen === 'home'"
            :quiz="quiz"
            v-model:student-name="studentName"
            :loading="loadingQuiz"
            @start="startQuiz"
            @canvas-tap="handleCanvasTap"
            @invalid-name="handleInvalidName"
        />

        <QuizView
            v-else-if="screen === 'quiz' && currentQuestion"
            :student-name="studentName"
            :question="currentQuestion"
            :current-index="qIdx"
            :total-questions="deck.length"
            :score="score"
            :locked="locked"
            :selected-choice="selectedChoice"
            @pick="handlePick"
            @next="handleNext"
        />

        <DoneView
            v-else-if="screen === 'done'"
            :student-name="studentName"
            :score="score"
            :max-score="maxScore"
            @retry="handleRetry"
        />
    </main>

    <LeaderboardModal
        v-if="showLeaderboard"
        @close="showLeaderboard = false"
        @toast="showToast"
    />

    <AuthModal
        v-if="showAuth"
        @close="showAuth = false"
        @authenticated="handleAuthenticated"
        @toast="showToast"
    />

    <AdminModal
        v-if="showAdmin && user?.role === 'admin'"
        :quiz="quiz"
        @close="showAdmin = false"
        @refresh-quiz="fetchActiveQuiz"
        @logout="handleLogout"
        @toast="showToast"
    />

    <TeacherDashboardModal
        v-if="showTeacher && user?.role === 'guru'"
        :user="user"
        :quiz="quiz"
        @close="showTeacher = false"
        @updated-user="(u) => user = u"
        @refresh-quiz="fetchActiveQuiz"
        @logout="handleLogout"
        @toast="showToast"
    />

    <StudentDashboardModal
        v-if="showStudent && user?.role === 'siswa'"
        :user="user"
        @close="showStudent = false"
        @updated-user="(u) => { user = u; studentName = u.name.slice(0, 18); }"
        @logout="handleLogout"
        @toast="showToast"
    />

    <div v-if="toast" class="toast-banner" :class="toast.type">
        {{ toast.message }}
    </div>
</template>

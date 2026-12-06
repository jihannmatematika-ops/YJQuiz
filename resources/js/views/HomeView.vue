<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    quiz: {
        type: Object,
        required: true,
    },
    studentName: {
        type: String,
        required: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:studentName', 'start', 'canvas-tap', 'invalid-name']);

const canvasRef = ref(null);
const inputRef = ref(null);

const mascot = { x: 180, yOff: 0, vy: 0, dir: 1 };
let tick = 0;
let rafId = null;

function handleCanvasClick() {
    if (mascot.yOff === 0) {
        mascot.vy = -9.5;
    }
    emit('canvas-tap');
}

function drawHomeStage() {
    const canvas = canvasRef.value;
    if (!canvas) return;
    tick++;
    const c = canvas.getContext('2d');
    const w = canvas.width;
    const h = canvas.height;

    const bg = c.createLinearGradient(0, 0, 0, h);
    bg.addColorStop(0, '#ffe58f');
    bg.addColorStop(0.72, '#ffca3a');
    bg.addColorStop(0.72, '#871111');
    bg.addColorStop(1, '#4d0000');
    c.fillStyle = bg;
    c.fillRect(0, 0, w, h);

    c.fillStyle = 'rgba(255, 255, 255, 0.65)';
    for (let i = 0; i < 3; i++) {
        const cx = ((tick * (0.4 + i * 0.12) + i * 250) % (w + 140)) - 70;
        const cy = 32 + i * 26;
        c.beginPath();
        c.arc(cx, cy, 17, 0, Math.PI * 2);
        c.arc(cx + 15, cy - 4, 21, 0, Math.PI * 2);
        c.arc(cx + 32, cy, 15, 0, Math.PI * 2);
        c.fill();
    }

    c.fillStyle = '#ffc107';
    c.fillRect(0, h * 0.72 - 4, w, 5);

    if (mascot.yOff < 0 || mascot.vy < 0) {
        mascot.yOff += mascot.vy;
        mascot.vy += 0.6;
        if (mascot.yOff >= 0) {
            mascot.yOff = 0;
            mascot.vy = 0;
        }
    }

    mascot.x += mascot.dir * 1.1;
    if (mascot.x > w - 60) mascot.dir = -1;
    if (mascot.x < 60) mascot.dir = 1;

    const groundY = h * 0.72 + mascot.yOff;
    c.save();
    c.translate(mascot.x, groundY);

    c.fillStyle = '#ffc107';
    c.strokeStyle = '#3b0707';
    c.lineWidth = 4;
    c.beginPath();
    c.roundRect(-30, -62, 60, 56, 26);
    c.fill();
    c.stroke();

    c.fillStyle = '#871111';
    c.beginPath();
    c.moveTo(-18, -58);
    c.lineTo(-24, -76);
    c.lineTo(-7, -64);
    c.closePath();
    c.fill();
    c.stroke();

    c.beginPath();
    c.moveTo(18, -58);
    c.lineTo(24, -76);
    c.lineTo(7, -64);
    c.closePath();
    c.fill();
    c.stroke();

    c.fillStyle = '#ffffff';
    c.beginPath();
    c.arc(-11, -40, 7.5, 0, Math.PI * 2);
    c.arc(11, -40, 7.5, 0, Math.PI * 2);
    c.fill();
    c.stroke();

    c.fillStyle = '#2b0000';
    c.beginPath();
    c.arc(-9.5, -40, 3.4, 0, Math.PI * 2);
    c.arc(12.5, -40, 3.4, 0, Math.PI * 2);
    c.fill();

    c.strokeStyle = '#2b0000';
    c.lineWidth = 3.2;
    c.lineCap = 'round';
    c.beginPath();
    c.arc(0, -27, 10, 0.15 * Math.PI, 0.85 * Math.PI);
    c.stroke();

    c.restore();

    rafId = requestAnimationFrame(drawHomeStage);
}

function submitStart() {
    if (!props.studentName.trim()) {
        emit('invalid-name');
        inputRef.value?.focus();
        return;
    }
    emit('start');
}

onMounted(() => {
    rafId = requestAnimationFrame(drawHomeStage);
});

onBeforeUnmount(() => {
    if (rafId) cancelAnimationFrame(rafId);
});
</script>

<template>
    <section id="screen-home" class="card view-enter">
        <div class="hero-stage">
            <canvas
                ref="canvasRef"
                id="home-canvas"
                width="760"
                height="230"
                @click="handleCanvasClick"
            ></canvas>
            <div class="hero-caption">
                <span class="pill-title">{{ quiz.badge_label }}</span>
                <h1>{{ quiz.title }}</h1>
                <p>{{ quiz.subtitle }}</p>
            </div>
        </div>

        <div class="form-row">
            <input
                ref="inputRef"
                type="text"
                id="student-name"
                :value="studentName"
                placeholder="Tulis namamu dulu..."
                maxlength="18"
                autocomplete="off"
                @input="$emit('update:studentName', $event.target.value)"
                @keydown.enter="submitStart"
            >
            <button
                type="button"
                class="btn-start"
                id="start-btn"
                :disabled="loading"
                @click="submitStart"
            >
                {{ loading ? 'MEMUAT...' : 'MULAI MAIN ▶' }}
            </button>
        </div>
    </section>
</template>

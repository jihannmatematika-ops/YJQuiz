<script setup>
defineProps({
    brandLabel: {
        type: String,
        default: 'MATEMATIKA SD • KELAS 5',
    },
    bgmOn: {
        type: Boolean,
        required: true,
    },
    sfxOn: {
        type: Boolean,
        required: true,
    },
    user: {
        type: Object,
        default: null,
    },
});

defineEmits([
    'toggle-bgm',
    'toggle-sfx',
    'open-leaderboard',
    'open-admin',
    'open-teacher',
    'open-student',
    'open-auth',
]);
</script>

<template>
    <div class="topbar">
        <div class="brand">{{ brandLabel }}</div>
        <div class="controls">
            <button
                type="button"
                class="top-btn"
                :class="{ on: bgmOn }"
                id="bgm-btn"
                @click="$emit('toggle-bgm')"
            >
                {{ bgmOn ? '❚❚ Musik: ON' : '♪ Musik: OFF' }}
            </button>
            <button
                type="button"
                class="top-btn"
                :class="{ muted: !sfxOn }"
                id="sfx-btn"
                @click="$emit('toggle-sfx')"
            >
                {{ sfxOn ? '✦ Suara: ON' : '✦ Suara: OFF' }}
            </button>
            <button
                type="button"
                class="top-btn"
                @click="$emit('open-leaderboard')"
            >
                ★ Papan Nilai
            </button>

            <button
                v-if="user && user.role === 'admin'"
                type="button"
                class="top-btn on"
                @click="$emit('open-admin')"
            >
                ⚙ Panel Admin
            </button>
            <button
                v-else-if="user && user.role === 'guru'"
                type="button"
                class="top-btn on"
                @click="$emit('open-teacher')"
            >
                {{ user.avatar_emoji || '👩‍🏫' }} Dashboard Guru
            </button>
            <button
                v-else-if="user"
                type="button"
                class="top-btn on"
                @click="$emit('open-student')"
            >
                {{ user.avatar_emoji || '🎒' }} Dashboard Siswa
            </button>
            <button
                v-else
                type="button"
                class="top-btn"
                @click="$emit('open-auth')"
            >
                Masuk / Daftar
            </button>
        </div>
    </div>
</template>

let audioCtx = null;
let bgmTimer = null;
let notePos = 0;

const bgmPattern = [523.25, 659.25, 783.99, 659.25, 698.46, 880.00, 783.99, 587.33];

function initAudio() {
    if (!audioCtx) {
        const AudioCls = window.AudioContext || window.webkitAudioContext;
        audioCtx = new AudioCls();
    }
    if (audioCtx.state === 'suspended') {
        audioCtx.resume();
    }
}

export function playSound(sfxOn, freq, dur, type, vol, delay = 0) {
    if (!sfxOn) return;
    initAudio();
    const t = audioCtx.currentTime + delay;
    const osc = audioCtx.createOscillator();
    const gain = audioCtx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, t);
    gain.gain.setValueAtTime(vol, t);
    gain.gain.exponentialRampToValueAtTime(0.001, t + dur);
    osc.connect(gain);
    gain.connect(audioCtx.destination);
    osc.start(t);
    osc.stop(t + dur + 0.02);
}

export function startBgmLoop(isBgmActive) {
    stopBgmLoop();
    initAudio();

    bgmTimer = setInterval(() => {
        if (!isBgmActive() || !audioCtx || audioCtx.state !== 'running') return;
        const f = bgmPattern[notePos % bgmPattern.length];
        const t = audioCtx.currentTime;
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(f, t);
        gain.gain.setValueAtTime(0.055, t);
        gain.gain.exponentialRampToValueAtTime(0.001, t + 0.2);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(t);
        osc.stop(t + 0.22);
        notePos++;
    }, 260);
}

export function stopBgmLoop() {
    if (bgmTimer) {
        clearInterval(bgmTimer);
        bgmTimer = null;
    }
}

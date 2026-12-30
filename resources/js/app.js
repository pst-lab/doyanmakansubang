import './bootstrap';

/**
 * Shared Real-Time Synchronization Engine for Doyanmakan.Sbg.
 * Combines zero-latency BroadcastChannel (same browser across tabs)
 * with adaptive non-blocking delta polling (cross-device LAN / phones).
 */
class DoyanmakanRealtime {
    constructor(options) {
        this.endpoint = options.endpoint;
        this.afterId = Number(options.initialEventId || 0);
        this.intervalMs = Number(options.intervalMs || 1400);
        this.buildQuery = options.buildQuery || (() => '');
        this.onSnapshot = options.onSnapshot || (() => {});
        this.onStatusChange = options.onStatusChange || (() => {});
        this.timer = null;
        this.inFlight = false;
        this.channel = typeof BroadcastChannel !== 'undefined'
            ? new BroadcastChannel('doyanmakan-realtime-bus')
            : null;
    }

    start() {
        if (this.channel) {
            this.channel.onmessage = (event) => {
                if (event?.data?.type === 'pulse') {
                    this.pullNow();
                }
            };
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.pullNow();
            }
        });

        window.addEventListener('focus', () => this.pullNow());

        this.schedule();
        return this;
    }

    broadcastPulse(reason = 'mutation') {
        if (this.channel) {
            try {
                this.channel.postMessage({ type: 'pulse', reason, at: Date.now() });
            } catch (_) {
                // Ignore closed channel
            }
        }
    }

    schedule() {
        if (this.timer) {
            clearTimeout(this.timer);
        }
        this.timer = setTimeout(() => this.pullNow(), this.intervalMs);
    }

    async pullNow() {
        if (this.inFlight) {
            return;
        }
        this.inFlight = true;

        try {
            const extraQuery = this.buildQuery();
            const separator = this.endpoint.includes('?') ? '&' : '?';
            const url = `${this.endpoint}${separator}after_id=${this.afterId}${extraQuery ? '&' + extraQuery : ''}`;

            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            if (typeof data.latest_event_id === 'number' && data.latest_event_id > this.afterId) {
                this.afterId = data.latest_event_id;
            }

            this.onStatusChange('connected', data.server_time || null);
            this.onSnapshot(data);
        } catch (err) {
            this.onStatusChange('reconnecting', null);
        } finally {
            this.inFlight = false;
            this.schedule();
        }
    }
}

/**
 * Web Audio API synthesizer for pleasant kitchen/customer notification chimes.
 */
class DoyanmakanSound {
    constructor() {
        this.enabled = localStorage.getItem('dm_sound_enabled') !== 'false';
        this.ctx = null;
    }

    getContext() {
        if (!this.ctx) {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx) {
                this.ctx = new AudioCtx();
            }
        }
        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
        return this.ctx;
    }

    setEnabled(value) {
        this.enabled = Boolean(value);
        localStorage.setItem('dm_sound_enabled', this.enabled ? 'true' : 'false');
        if (this.enabled) {
            this.playSoftPing();
        }
    }

    playNewOrderBell() {
        if (!this.enabled) return;
        const ctx = this.getContext();
        if (!ctx) return;

        const now = ctx.currentTime;
        const notes = [587.33, 880, 1174.66]; // D5 -> A5 -> D6 warm bistro bell
        notes.forEach((freq, i) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(freq, now + i * 0.11);
            gain.gain.setValueAtTime(0.001, now + i * 0.11);
            gain.gain.exponentialRampToValueAtTime(0.18, now + i * 0.11 + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.11 + 0.42);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + i * 0.11);
            osc.stop(now + i * 0.11 + 0.45);
        });
    }

    playSoftPing() {
        if (!this.enabled) return;
        const ctx = this.getContext();
        if (!ctx) return;

        const now = ctx.currentTime;
        [659.25, 987.77].forEach((freq, i) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, now + i * 0.09);
            gain.gain.setValueAtTime(0.001, now + i * 0.09);
            gain.gain.exponentialRampToValueAtTime(0.14, now + i * 0.09 + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.09 + 0.3);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + i * 0.09);
            osc.stop(now + i * 0.09 + 0.32);
        });
    }
}

window.DoyanmakanRealtime = DoyanmakanRealtime;
window.DoyanmakanSound = new DoyanmakanSound();

window.formatRupiah = function (value) {
    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
};

window.escapeHtml = function (str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
};

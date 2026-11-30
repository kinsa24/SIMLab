import { computed, type Ref } from "vue";

/**
 * Sparkline bergelombang untuk dasar kartu dashboard.
 *
 * Ruang gambar: x 0..100, y 0..24 (area penuh, tanpa padding).
 * - Nilai semua sama (span 0) → garis datar lurus di tengah (y=12).
 * - 2 titik → kurva kubik horizontal (ease) supaya melengkung, bukan garis miring.
 * - >=3 titik → Catmull-Rom dikonversi ke bezier kubik (gelombang halus).
 */
const VB_W = 100;
const VB_H = 24;
const MID_Y = VB_H / 2;
const AMP_TOP = 2;
const AMP_BOT = VB_H - 2;

export function useSparkline(data: Ref<number[]>) {
    const points = computed(() => {
        const values = data.value;
        if (values.length < 2) return null;

        const min = Math.min(...values);
        const max = Math.max(...values);
        const span = max - min;
        const step = VB_W / (values.length - 1);

        return values.map((value, index) => ({
            x: index * step,
            y: span === 0 ? MID_Y : AMP_TOP + ((max - value) / span) * (AMP_BOT - AMP_TOP),
        }));
    });

    const line = computed(() => {
        const pts = points.value;
        if (!pts) return "";

        // 2 titik: kurva ease horizontal (melengkung, bukan garis miring).
        if (pts.length === 2) {
            const [a, b] = pts;
            const dx = (b.x - a.x) / 3;
            return `M${a.x},${a.y} C${a.x + dx},${a.y} ${b.x - dx},${b.y} ${b.x},${b.y}`;
        }

        // >=3 titik: Catmull-Rom → bezier kubik.
        const tension = 0.35;
        let d = `M${pts[0].x},${pts[0].y}`;

        for (let i = 0; i < pts.length - 1; i++) {
            const p0 = pts[i - 1] ?? pts[i];
            const p1 = pts[i];
            const p2 = pts[i + 1];
            const p3 = pts[i + 2] ?? p2;

            const cp1x = p1.x + ((p2.x - p0.x) * tension) / 3;
            const cp1y = p1.y + ((p2.y - p0.y) * tension) / 3;
            const cp2x = p2.x - ((p3.x - p1.x) * tension) / 3;
            const cp2y = p2.y - ((p3.y - p1.y) * tension) / 3;

            d += ` C${cp1x.toFixed(2)},${cp1y.toFixed(2)} ${cp2x.toFixed(2)},${cp2y.toFixed(2)} ${p2.x.toFixed(2)},${p2.y.toFixed(2)}`;
        }

        return d;
    });

    // Area mengikuti garis, menempel penuh ke dasar strip (tanpa ruang kosong di bawah).
    const area = computed(() => (points.value ? `${line.value} L${VB_W},${VB_H} L0,${VB_H} Z` : ""));

    return { points, line, area, viewBox: `0 0 ${VB_W} ${VB_H}` };
}

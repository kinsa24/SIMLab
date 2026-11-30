export function hitungSelisih(stokFisik: number, stokSistem: number): number {
    return stokFisik - stokSistem;
}

export function statusSelisih(selisih: number): "kurang" | "lebih" | "sesuai" {
    if (selisih < 0) return "kurang";
    if (selisih > 0) return "lebih";
    return "sesuai";
}

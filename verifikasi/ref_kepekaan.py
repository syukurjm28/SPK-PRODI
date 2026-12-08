"""Pembanding independen untuk topsis_kepekaan_bobot() (lib/topsis.php).
Pembangkit acak numpy RandomState(seed) memakai MT19937 dengan inisialisasi init_genrand yang sama dengan mt_srand() PHP;
mt_rand() PHP = keluaran 32-bit digeser 1 bit, dan mt_getrandmax() = 2147483647."""
from ref_new import *
import numpy as np
def kepekaan(alts, w, iter_=200, delta=0.25, topk=10, seed=20260101):
    X = np.array([[a['x'][k] for k in range(1, 9)] for a in alts], float)
    R = X / np.sqrt((X ** 2).sum(0))
    cost = np.array([j == 'cost' for j in JENIS])
    Rp = np.where(cost, R.min(0), R.max(0)); Rm = np.where(cost, R.max(0), R.min(0))
    dp2 = (R - Rp) ** 2; dm2 = (R - Rm) ** 2
    rs = np.random.RandomState(seed); m = R.shape[1]; n = R.shape[0]
    hit = np.zeros(n)
    for _ in range(iter_):
        raw = rs.randint(0, 2 ** 32, size=m, dtype=np.uint32).astype(np.int64)
        u = (raw >> 1) / 2147483647.0
        w2 = np.array(w) * (1.0 + (2.0 * u - 1.0) * delta); w2 = w2 / w2.sum(); w2 = w2 ** 2
        sp = np.sqrt(dp2 @ w2); sm = np.sqrt(dm2 @ w2)
        V = sm / (sp + sm)
        batas = np.sort(V)[::-1][topk - 1] - 1e-9
        hit += (V >= batas)
    return hit / iter_
if __name__ == '__main__':
    ew = student_weights('eigen')['w']
    alts, _, _ = build_new('netral')
    V = topsis(alts, ew, JENIS); order = np.argsort(-V, kind='stable')
    pw = kepekaan(alts, ew)
    print('Peringkat  Kampus     Prodi                           V        10 besar (%)')
    for r, i in enumerate(order[:25], 1):
        print('%2d         %-9s  %-30s  %.4f   %d' % (r, alts[i]['pt'], alts[i]['nama'][:30], V[i], round(pw[i] * 100)))

import numpy as np, statistics as st
from loadsql import load
import os
D=load(os.environ.get('SPK_SQL', os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'database', 'spk_prodi.sql')))
TODAY='2026-12-05'
for _i,_p in enumerate(D['prodi'],1): _p['id']=_i
KR=D['kriteria']; PT={t['id']:t for t in D['perguruan_tinggi']}; PG={g['id']:g for g in D['program']}
AKR={'unggul':5,'terakreditasi unggul':5,'a':5,'baik sekali':4,'b':4,'baik':3,'c':3,'terakreditasi':3,'terakreditasi pertama':3,'terakreditasi sementara':3,'belum terakreditasi':2}
def nilai_akr(s,exp):
    s=(s or '').strip().lower()
    if s=='' or (exp and exp<TODAY): return None
    return AKR.get(s)
def skor_lokasi(pref,kota,prov,kt):
    if pref=='' and kota=='': return 3.0
    if kota!='' and (kt or '').lower()==kota.lower(): return 5.0
    if pref!='' and (prov or '').lower()==pref.lower(): return 3.5 if kota!='' else 5.0
    return 2.0
ahp_ri={1:0,2:0,3:.58,4:.90,5:1.12,6:1.24,7:1.32,8:1.41,9:1.45,10:1.49}
def ahp_val(s): return 1.0 if s==0 else (abs(s)+1.0 if s<0 else 1.0/(s+1))
def ahp_calc(A, method='avg'):
    n=len(A); A=np.array(A); cs=A.sum(0); N=A/cs; w_avg=N.mean(1)
    if method=='avg': w=w_avg
    else:
        w=np.ones(n)/n
        for _ in range(1000):
            w2=A@w; w2/=w2.sum()
            if np.abs(w2-w).max()<1e-14: w=w2;break
            w=w2
    lam=np.mean((A@w)/w); ci=(lam-n)/(n-1); ri=ahp_ri.get(n,1.49); cr=max(ci/ri,0) if ri else 0
    return dict(w=w,w_avg=w_avg,lam=lam,ci=ci,cr=cr)
def student_weights(method='avg'):
    ids=[k['id'] for k in KR]; idx={k:i for i,k in enumerate(ids)}; n=len(ids)
    A=np.ones((n,n))
    for r in D['ahp_banding']:
        i,j=idx[r['id_k1']],idx[r['id_k2']]; v=ahp_val(r['skala']); A[i,j]=v; A[j,i]=1/v
    return ahp_calc(A,method)
def build(impute='mean', pers_mode='asis', flt=None, user=2):
    nilai={r['id_mapel']:float(r['nilai']) for r in D['siswa_nilai'] if r['id_user']==user}
    minat={r['id_rumpun']:float(r['skor']) for r in D['siswa_minat'] if r['id_user']==user}
    pm={}
    for r in D['program_mapel']: pm.setdefault(r['id_program'],{})[r['id_mapel']]=r['bobot']
    rata=sum(nilai.values())/len(nilai)
    pref,prefk='Jawa Tengah','Kabupaten Banyumas'
    rows=D['prodi']
    rasio={}
    for p in rows:
        if (p['peminat'] or 0)>0 and (p['daya_tampung'] or 0)>0: rasio.setdefault(p['id_program'],[]).append(p['peminat']/p['daya_tampung'])
    med={g:st.median(v) for g,v in rasio.items()}
    out=[]
    for p in rows:
        g=PG[p['id_program']]; t=PT[p['id_pt']]
        if flt and not flt(t): continue
        s=b=0.0
        for m,w in pm.get(g['id'],{}).items():
            if w>0 and m in nilai: s+=nilai[m]*w; b+=w
        resmi=(p['peminat'] or 0)>0 and (p['daya_tampung'] or 0)>0
        pers = p['peminat']/p['daya_tampung'] if resmi else med.get(g['id'], g['persaingan'])
        x={1:minat.get(g['id_rumpun'],3.0),2:s/b if b>0 else rata,3:float(g['prospek']),4:float(g['gaji']),
           5:float(p['biaya']) if p['biaya'] is not None else float(g['biaya']),6:pers,
           7:skor_lokasi(pref,prefk,t['provinsi'],t['kota']),8:nilai_akr(p['akreditasi'],p['akr_kadaluarsa'])}
        out.append(dict(id=p['id'],nama=p['nama_resmi'] or g['nama'],program=g['nama'],pt=t['singkatan'],jenis=t['jenis'],resmi=resmi,x=x))
    return out
def impute_cols(out,method='mean',cols=(8,)):
    for k in range(1,9):
        v=[a['x'][k] for a in out if a['x'][k] is not None]
        if not v: continue
        m=(np.mean(v) if method=='mean' or k not in cols else float(np.median(v)))
        for a in out:
            if a['x'][k] is None: a['x'][k]=m
def topsis(out,w,jenis):
    ids=list(range(1,9)); X=np.array([[a['x'][k] for k in ids] for a in out],float)
    R=X/np.sqrt((X**2).sum(0)); Y=R*np.array(w)
    cost=np.array([j=='cost' for j in jenis])
    ap=np.where(cost,Y.min(0),Y.max(0)); am=np.where(cost,Y.max(0),Y.min(0))
    dp=np.sqrt(((Y-ap)**2).sum(1)); dm=np.sqrt(((Y-am)**2).sum(1))
    return dm/(dp+dm)
JENIS=[k['jenis'] for k in KR]

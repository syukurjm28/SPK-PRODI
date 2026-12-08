from model import *
import numpy as np, math
def kuartil(v,q):
    v=sorted(v); n=len(v)
    if not n: return None
    pos=(n-1)*q; lo=int(math.floor(pos)); hi=int(math.ceil(pos))
    return v[lo]+(v[hi]-v[lo])*(pos-lo)
def build_new(mode='netral', flt=None):
    out=build(flt=None)   # semua dulu (median dihitung pra-filter)
    # median resmi global & akreditasi
    off=[o['x'][6] for o in out if o['resmi']]; medAll=kuartil(off,.5) if off else None
    akr=[o['x'][8] for o in out if o['x'][8] is not None]; akrMed=kuartil(akr,.5) if akr else 3.0
    res=[]
    for o in out:
        if flt and not flt(o): continue
        est={}
        if not o['resmi']:
            est[6]=1
            if o['jenis']=='PTS' and mode=='netral' and medAll is not None: o['x'][6]=medAll
        if o['x'][8] is None: est[8]=1; o['x'][8]=akrMed
        o['est']=est; res.append(o)
    return res,medAll,akrMed
def scenario(alts,w):
    V=topsis(alts,w,JENIS); order=np.argsort(-V,kind='stable')
    def grp(Vv,ordr):
        res={}; n=len(ordr); s0=0
        while s0<n:
            e=s0
            while e+1<n and abs(Vv[ordr[e+1]]-Vv[ordr[s0]])<1e-9: e+=1
            for j in range(s0,e+1): res[alts[ordr[j]]['id']]=(s0+1,e+1)
            s0=e+1
        return res
    g0=grp(V,order); ranks={i:[lo,hi] for i,(lo,hi) in g0.items()}
    bounds={}
    for k in (6,8):
        v=[a['x'][k] for a in alts if not a['est'].get(k)]
        if len(v)<4: continue
        q1,q3=kuartil(v,.25),kuartil(v,.75)
        bounds[k]=(q1,q3) if JENIS[k-1]=='cost' else (q3,q1)
    print('bounds',bounds)
    for s in (0,1):
        import copy
        alt2=copy.deepcopy(alts)
        for a in alt2:
            for k,b in bounds.items():
                if a['est'].get(k): a['x'][k]=b[s]
        V2=topsis(alt2,w,JENIS); o2=np.argsort(-V2,kind='stable')
        def grp2(Vv,ordr):
            res={}; n=len(ordr); s0=0
            while s0<n:
                e=s0
                while e+1<n and abs(Vv[ordr[e+1]]-Vv[ordr[s0]])<1e-9: e+=1
                for j in range(s0,e+1): res[alt2[ordr[j]]['id']]=(s0+1,e+1)
                s0=e+1
            return res
        for i,(lo,hi) in grp2(V2,o2).items(): ranks[i]+= [lo,hi]
    return V,order,{i:(min(r),max(r)) for i,r in ranks.items()}
if __name__=='__main__':
    ew=student_weights('eigen')
    # verifikasi power iteration vs numpy eig
    ids=[k['id'] for k in KR]; idx={k:i for i,k in enumerate(ids)}; n=8
    A=np.ones((n,n))
    for r in D['ahp_banding']:
        i,j=idx[r['id_k1']],idx[r['id_k2']]; v=ahp_val(r['skala']); A[i,j]=v; A[j,i]=1/v
    vals,vecs=np.linalg.eig(A); k=np.argmax(vals.real); pv=np.abs(vecs[:,k].real); pv/=pv.sum()
    print('max |power - numpy eig| =',np.abs(pv-ew['w']).max(),' lambda numpy',vals.real[k],'ours',ew['lam'])
    alts,medAll,akrMed=build_new()
    print('medAll',medAll,'akrMed',akrMed,'est C6',sum(1 for a in alts if a['est'].get(6)),'est C8',sum(1 for a in alts if a['est'].get(8)),'N',len(alts))
    V,order,rg=scenario(alts,ew['w'])
    for r,i in enumerate(order[:25],1):
        a=alts[i]; lo,hi=rg[a['id']]
        print('%2d %-9s %-32s %s V=%.4f C6=%.1f C8=%.1f est=%s rentang #%d-#%d'%(r,a['pt'],a['nama'][:32],a['jenis'],V[i],a['x'][6],a['x'][8],list(a['est']),lo,hi))
    w_=[hi-lo for lo,hi in rg.values()]
    print('median lebar rentang (semua):',np.median(w_),' top25 lebar:',[rg[alts[i]['id']][1]-rg[alts[i]['id']][0] for i in order[:25]])

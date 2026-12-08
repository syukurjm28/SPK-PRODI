from ref_new import *
from scipy.stats import spearmanr
import numpy as np, io, contextlib
ew=student_weights('eigen')['w']; aw=student_weights('avg')['w']
# lama
old=build(); impute_cols(old,'mean'); Vo=topsis(old,aw,JENIS); oo=np.argsort(-Vo)
alts,_,_=build_new('netral'); 
with contextlib.redirect_stdout(io.StringIO()): V,order,rg=scenario(alts,ew)
print('Spearman lama vs baru: %.4f'%spearmanr(Vo,V).correlation)
t_old=[old[i]['id'] for i in oo[:25]]; t_new=[alts[i]['id'] for i in order[:25]]
print('irisan top25:',len(set(t_old)&set(t_new)))
for nm,r_ in (('lama',[old[i] for i in oo[:25]]),('baru',[alts[i] for i in order[:25]])):
    print(nm,'PTN di top25:',sum(1 for a in r_ if a['jenis']=='PTN'),'| PTN di top100:',sum(1 for a in ([old[i] for i in oo[:100]] if nm=='lama' else [alts[i] for i in order[:100]]) if a['jenis']=='PTN'))
# mode baseline vs netral dengan C8 median + eigen
alts2,_,_=build_new('baseline')
with contextlib.redirect_stdout(io.StringIO()): V2,o2,_=scenario(alts2,ew)
print('netral vs baseline: Spearman %.4f, irisan top25 %d'%(spearmanr(V,V2).correlation,len(set(order[:25])&set(o2[:25]))))
# PTN only
altsN=[a for a in alts if a['jenis']=='PTN']
VN=topsis(altsN,ew,JENIS); print('PTN-only: N=',len(altsN),'C8 semua est:',all(a['est'].get(8) for a in altsN))

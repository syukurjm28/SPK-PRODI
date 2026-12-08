import re
def parse_values(s, i):
    """parse '(...),(...);' starting at i, returns rows, new index"""
    rows=[]; n=len(s)
    while True:
        while s[i] in ' \n\r\t,': i+=1
        if s[i]==';': return rows, i+1
        assert s[i]=='(', s[i:i+40]
        i+=1; row=[]
        while True:
            while s[i] in ' \n\r\t': i+=1
            if s[i]=="'":
                j=i+1; buf=[]
                while True:
                    if s[j]=="'":
                        if s[j+1]=="'": buf.append("'"); j+=2; continue
                        break
                    if s[j]=='\\' : buf.append(s[j+1]); j+=2; continue
                    buf.append(s[j]); j+=1
                row.append(''.join(buf)); i=j+1
            else:
                m=re.match(r'NULL|-?\d+(\.\d+)?', s[i:])
                t=m.group(0); i+=len(t)
                row.append(None if t=='NULL' else (float(t) if '.' in t else int(t)))
            while s[i] in ' \n\r\t': i+=1
            if s[i]==',': i+=1; continue
            if s[i]==')': i+=1; break
        rows.append(row)
def load(path):
    s=open(path,encoding='utf-8').read()
    out={}
    for m in re.finditer(r'INSERT INTO (\w+) \(([^)]*)\) VALUES', s):
        t=m.group(1); cols=[c.strip() for c in m.group(2).split(',')]
        rows,_=parse_values(s,m.end())
        out.setdefault(t,[]).extend([dict(zip(cols,r)) for r in rows])
    return out
if __name__=='__main__':
    import sys
    d=load(sys.argv[1] if len(sys.argv)>1 else '../database/spk_prodi.sql')
    for k,v in d.items(): print(k,len(v))

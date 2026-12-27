"""Prova l'invio su una copia del sito con posta finta (sendmail_path verso uno script che salva in posta/): python3 invio.py CARTELLA/
In dati/impostazioni.php della copia: destinatario prova@example.test, chiave di 40 «k»; server su 127.0.0.1:8140. invio.html fa la stessa prova dal browser."""
import sys
import json,urllib.request,urllib.error,glob,email,email.policy,os
S=sys.argv[1];o=urllib.request.build_opener(urllib.request.ProxyHandler({}))
import subprocess
def pulisci():
  for f in glob.glob('/tmp/violi-*'): os.remove(f)
  for f in glob.glob(S+'posta/*'): os.remove(f)
import hmac,hashlib,time,secrets
def prova(eta=10,k='k'*40):
  t=f'{int(time.time())-eta}.{secrets.token_hex(12)}';p=t+'.'+hmac.new(k.encode(),t.encode(),'sha256').hexdigest();n=0
  while int(hashlib.sha256(f'{p}.{n}'.encode()).hexdigest()[:8],16)>>17:n+=1
  return {'prova':p,'risposta':str(n)}
def m(d,h={},p=None):
  d={**(prova() if p is None else p),**d}
  r=urllib.request.Request('http://127.0.0.1:8140/invia',json.dumps(d).encode(),{'Content-Type':'application/json','Origin':'http://127.0.0.1:8140',**h})
  try: x=o.open(r);return x.status,json.load(x)
  except urllib.error.HTTPError as e:return e.code,json.load(e)
B={'tipo':'preventivo','nome':'Mario Rossi','azienda':'Oro & Figli "Srl"','email':'cliente@example.test','telefono':'0575','paese':'Italia','modello':'VM/C10','messaggio':'Ciao\nè urgente','privacy':True,'righe':[{'articolo':'filiere-in-diamante','nome':'FALSO','quantita':2,'nota':'<b>nota</b>','scelte':[['Diametro filiere in diamante','0,15 mm'],['Finto','x']]},{'articolo':'filiere-in-diamante','quantita':1,'nota':'','scelte':[['Diametro filiere in diamante','altro: www.spam.com']]}]}
def ok(n,c,x=''):print('ok ' if c else 'NO ',n,'' if c else x)
pulisci()
ok('robot senza controllo',m(B,p={})[0]==409);ok('controllo troppo veloce',m(B,p=prova(1))[0]==409);ok('controllo scaduto',m(B,p=prova(7300))[0]==409);ok('controllo falsificato',m(B,p=prova(10,'z'*40))[0]==409)
x=prova();ok('calcolo sbagliato',m(B,p={**x,'risposta':str(int(x['risposta'])+1)})[0]==409);ok('usato una volta',m(B,p=x)[0]==200);ok('non riusabile',m(B,p=x)[0]==409);ok('pieno di link',m({**B,'messaggio':'http://a http://b www.c'})[0]==422)
pulisci();r=m(B);ok('invio',r[0]==200 and r[1]['ok'],r)
P=[email.message_from_bytes(open(f,'rb').read(),policy=email.policy.default) for f in sorted(glob.glob(S+'posta/*'))];ok('due email',len(P)==2,len(P))
a,b=P;ta=a.get_body(('html',)).get_content();tb=b.get_body(('html',)).get_content()
ok('destinatario',a['To']=='prova@example.test' and a['Reply-To']=='cliente@example.test',a['To']);ok('oggetto','Oro & Figli "Srl", 2 articoli' in a['Subject'],a['Subject'])
ok('contenuto','Filiere in diamante' in ta and 'FALSO' not in ta and 'Finto' not in ta and '&lt;b&gt;nota' in ta and 'è urgente' in ta)
ok('testo semplice','0,15 mm' in a.get_body(('plain',)).get_content());ok('ricevuta',b['To']=='cliente@example.test' and '0,15 mm' in tb and 'è urgente' in tb and 'VM/C10' in tb and 'nota' in tb and 'http' not in tb.split('</style>')[1].replace('href="http://127.0.0.1:8140/',''))
imm=lambda x:{i['Content-ID'].strip('<>') for i in x.walk() if i.get_content_type()=='image/jpeg' and len(i.get_content())>1500}
import re
ok('immagini dentro',all(set(re.findall('cid:([^"]+)',t))==imm(x) and len(imm(x))>1 for x,t in((a,ta),(b,tb))),imm(a))
import base64
for x,t,f in((a,ta,'studio'),(b,tb,'cliente')):
  for q in x.walk():
    if q['Content-ID']: t=t.replace('cid:'+q['Content-ID'].strip('<>'),'data:image/jpeg;base64,'+base64.b64encode(q.get_content()).decode())
  open(S+'email-'+f+'.html','w').write(t)
open(S+'email.txt','w').write(b.get_body(('plain',)).get_content())
pulisci();n=lambda **k:m({**B,**k})
ok('senza email',n(email='x')[0]==422);ok('a capo nella email',n(email='a@b.it\r\nBcc: x@y.it')[0]==422);ok('senza privacy',n(privacy=False)[0]==422);ok('articolo inventato',n(righe=[{'articolo':'no','quantita':1}])[0]==422);ok('quantità negativa',n(righe=[{'articolo':'cesoia-vmc10','quantita':-1}])[0]==422);ok('dati strani',n(righe='x',nome=['a'])[0]==422)
ok('altro sito',m(B,{'Origin':'http://male.test'})[0]==403);ok('non json',m(B,{'Content-Type':'text/plain'})[0]==403);ok('programma automatico',n(sito='x')[0]==200)
ok('nessuna email partita',not glob.glob(S+'posta/*'));n(azienda='A\r\nBcc: x@y.it');q=[email.message_from_bytes(open(f,'rb').read()) for f in glob.glob(S+'posta/*')];ok('intestazioni sicure',all(x['Bcc'] is None for x in q))
pulisci();v=[m(B)[0] for _ in range(6)];ok('limite',v==[200]*5+[429],v);pulisci()
open(S+'rotta','w');ok('posta guasta',m(B)[0]==502);os.remove(S+'rotta');pulisci()
c={**B,'tipo':'contatto','cognome':'Bianchi'};del c['righe'];r=m(c);ok('contatto',r[0]==200 and len(glob.glob(S+'posta/*'))==1,r);pulisci()

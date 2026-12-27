"""Prova il pannello su una copia del sito con database vuoto e posta finta (vedi invio.py): python3 pannello.py CARTELLA/ [porta]
In dati/impostazioni.php della copia: destinatario prova@example.test. Modifica i file della copia: mai sul sito vero."""
import sys,json,re,glob,os,io,time,urllib.request,urllib.error,urllib.parse,email,email.policy,http.cookiejar,struct,zlib
S=sys.argv[1];U='http://127.0.0.1:%s/'%(sys.argv[2] if len(sys.argv)>2 else 8142);male=0
def ok(n,c,x=''):
  global male;male+=not c;print('ok ' if c else 'NO ',n,'' if c else x)
class Persona:
  def __init__(s): s.b=http.cookiejar.CookieJar();s.o=urllib.request.build_opener(urllib.request.ProxyHandler({}),urllib.request.HTTPCookieProcessor(s.b))
  def v(s,p,d=None,j=None,file=None,h={}):
    h={'Origin':U[:-1],**h};c=None
    if j is not None: c=json.dumps(j).encode();h={'Content-Type':'application/json','Accept':'application/json',**h}
    elif file: c=b'--X\r\nContent-Disposition: form-data; name="file"; filename="'+file[0].encode()+b'"\r\n\r\n'+file[1]+b'\r\n--X--\r\n';h={'Content-Type':'multipart/form-data; boundary=X','Accept':'application/json',**h}
    elif d is not None: c=urllib.parse.urlencode(d).encode()
    try: r=s.o.open(urllib.request.Request(U+p,c,{k:v for k,v in h.items() if v is not None}));t=r.read().decode('utf-8','replace');x=(r.status,t,r.url)
    except urllib.error.HTTPError as e: x=(e.code,e.read().decode('utf-8','replace'),U+p)
    return (x[0],json.loads(x[1]) if x[1][:1] in '{[' else x[1]) if j is not None or file else x
def posta(): return [email.message_from_bytes(open(f,'rb').read(),policy=email.policy.default) for f in sorted(glob.glob(S+'posta/*'))]
def codice(): return re.search(r'Codice (\d{6})',posta()[-1]['Subject'])[1]
def libera():
  for f in glob.glob('/tmp/violi-*'): os.remove(f)
libera();[os.remove(f) for f in glob.glob(S+'posta/*')]
def scheda(p,k='bobine-in-titanio'):
  t=p.v('pannello/articolo/'+k)[1];return json.loads(re.search(r'id="dati">(.*?)</script>',t,re.S)[1])
A=Persona();PW='una password lunga'
ok('chiuso senza accesso','<h1>Entra' in A.v('pannello')[1] and '<h1>Entra' in A.v('pannello/articolo/bobine-in-titanio')[1])
ok('comando senza accesso',A.v('pannello/stato',j={'codice':'bobine-in-titanio','visibile':False})[0]==401)
A.v('pannello/password',{'email':'estraneo@example.test'});ok('estraneo: nessuna email',not posta())
A.v('pannello/password',{'email':'PROVA@example.test'});ok('primo accesso: codice spedito',len(posta())==1 and posta()[0]['To']=='prova@example.test')
ok('password corta',"almeno 10" in A.v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':'corta'})[1])
ok('codice sbagliato','sbagliato' in A.v('pannello/nuova-password',{'email':'prova@example.test','codice':'000000' if codice()!='000000' else '1','password':PW})[1])
r=A.v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':PW});ok('entrato','<h1>Catalogo' in r[1],r[1][-300:])
ok('codice usa e getta','sbagliato' in Persona().v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':PW})[1])
ok('biscotti protetti',all(c.has_nonstandard_attr('HttpOnly') and c.get_nonstandard_attr('SameSite')=='Strict' and c.path=='/pannello' for c in A.b) and len(A.b)==2,[c.__dict__ for c in A.b])
B=Persona();libera();ok('password sbagliata','non giuste' in B.v('pannello/entra',{'email':'prova@example.test','password':'x'*12})[1])
r=B.v('pannello/entra',{'email':'prova@example.test','password':PW});ok('dispositivo nuovo: chiede il codice','Scrivi il codice' in r[1]);ok('a metà non si entra','<h1>Catalogo' not in B.v('pannello')[1] and B.v('pannello/stato',j={})[0]==401)
giusto=codice()
for i in range(5): B.v('pannello/codice',{'codice':'999999' if giusto!='999999' else '1'})
ok('dopo 5 errori non vale più','sbagliato' in B.v('pannello/codice',{'codice':giusto})[1])
libera();B.v('pannello/entra',{'email':'prova@example.test','password':PW});ok('codice giusto','<h1>Catalogo' in B.v('pannello/codice',{'codice':codice()})[1])
n=len(posta());B.v('pannello/esci',{});ok('uscito','<h1>Entra' in B.v('pannello')[1]);ok('dispositivo conosciuto: niente codice','<h1>Catalogo' in B.v('pannello/entra',{'email':'prova@example.test','password':PW})[1] and len(posta())==n)
libera();x=[Persona().v('pannello/entra',{'email':'prova@example.test','password':'no'*6})[1] for _ in range(11)];ok('troppi tentativi','Troppi' in x[-1] and 'Troppi' not in x[0]);libera()
ok('comando da un altro sito',A.v('pannello/stato',j={'codice':'bobine-in-titanio','visibile':False},h={'Origin':'https://altro.test'})[0]==403 and A.v('pannello/esci',{},h={'Origin':None})[0]==403)
sito=Persona()
ok('sospendi',A.v('pannello/stato',j={'codice':'bobine-in-titanio','visibile':False})[0]==200 and sito.v('prodotto/bobine-in-titanio')[0]==404 and 'bobine-in-titanio' not in sito.v('indice.js')[1])
ok('ripubblica',A.v('pannello/stato',j={'codice':'bobine-in-titanio','visibile':True})[0]==200 and sito.v('prodotto/bobine-in-titanio')[0]==200)
D=scheda(A);a=D['a'];a['nome']['it']='Bobine <b>prova</b>';a['descrizione']['it']='Riga 1\nRiga 2';a['inventato']='x';a['id']=1
r=A.v('pannello/salva',j={'codice':a['codice'],'versione':D['versione'],'evidenza':True,'articolo':a});t=sito.v('prodotto/bobine-in-titanio')[1]
ok('salva e il sito cambia',r[0]==200 and 'Bobine &lt;b&gt;prova&lt;/b&gt;' in t and '<b>prova' not in t,r);ok('campi sconosciuti e numero ignorati','inventato' not in r[1]['articolo'] and r[1]['articolo']['id']!=1)
ok('due persone insieme',A.v('pannello/salva',j={'codice':a['codice'],'versione':D['versione'],'evidenza':True,'articolo':a})[0]==422)
def prova(**k): D=scheda(A);return A.v('pannello/salva',j={'codice':D['a']['codice'],'versione':D['versione'],'evidenza':True,'articolo':{**D['a'],**k}})
ok('dati sbagliati rifiutati',all(prova(**k)[0]==422 for k in [{'nome':{'it':''}},{'categorie':[]},{'categorie':['inventata']},{'foto':[{'file':'../../dati/impostazioni.php'}]},{'foto':[{'file':'a/../../x.webp'}]},{'allegati':[{'file':'../x.pdf','nome':{'it':'x'}}]},{'opzioni':[{'nome':{'it':'M'},'tipo':'scelta','voci':[]}]},{'nome':[]}]))
def png(l,h):
  c=lambda t,d:struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d));return b'\x89PNG\r\n\x1a\n'+c(b'IHDR',struct.pack('>IIBBBBB',l,h,8,2,0,0,0))+c(b'IDAT',zlib.compress((b'\0'+b'\x40\x90\x60'*l)*h))+c(b'IEND',b'')
r=A.v('pannello/foto',file=('f.png',png(2000,1000)));ok('foto ridotta',r[0]==200 and (r[1]['l'],r[1]['a'])==(1400,700) and r[1]['file'].endswith('.webp'),r);F=r[1]
ok('foto finte rifiutate',A.v('pannello/foto',file=('f.jpg',b'<?php echo 1;'))[0]==422 and A.v('pannello/documento',file=('f.pdf',b'<html>'))[0]==422)
r=A.v('pannello/documento',file=('../Scheda tècnica.php.pdf',b'%PDF-1.4 prova'));ok('documento',r[0]==200 and re.fullmatch(r'[\w-]+\.pdf',r[1]['file']),r);P=r[1]
r=prova(foto=[F],allegati=[P]);t=sito.v('prodotto/bobine-in-titanio')[1];ok('foto e documento sul sito',r[0]==200 and F['file'] in t and P['file'] in t,r)
r=A.v('pannello/anteprima',{'codice':'bobine-in-titanio','articolo':json.dumps({**scheda(A)['a'],'nome':{'it':'Solo anteprima'}})});ok('anteprima senza salvare','Solo anteprima' in r[1] and 'Solo anteprima' not in sito.v('prodotto/bobine-in-titanio')[1])
i=re.findall(r'name="id" value="(\d+)"',A.v('pannello/articolo/bobine-in-titanio')[1]);A.v('pannello/ripristina',{'id':i[-1]});ok('ripristina',scheda(A)['a']['nome']['it']=='Bobine in titanio')
e0=re.findall(r'<li data-c="([^"]+)"',A.v('pannello/evidenza')[1]);A.v('pannello/sposta',j={'codice':e0[2],'vicino':e0[1],'dopo':False,'evidenza':True});e1=re.findall(r'<li data-c="([^"]+)"',A.v('pannello/evidenza')[1]);ok('ordine in evidenza',e1[:3]==[e0[0],e0[2],e0[1]] and e1[3:]==e0[3:] and sito.v('')[1].index(e1[1])<sito.v('')[1].index(e1[2]))
for m,x in [('misure',{'scelta':'Diametro','misure':'1 mm\n2 mm'}),('su-misura',{'scelta':'Lunghezza','unita':'mm'}),('modelli',{'gemello':'aspo-6-gole-trafila-6-passaggi','voce':'10 gole'}),('unico',{})]:
  r=A.v('pannello/nuovo',{'nome':'Prova '+m,'categoria':'trafile-passaggi-multipli','modello':m,**x});k='prova-'+m;ok('nuovo '+m,'Articolo creato' in r[1] and scheda(A,k)['modello']==m and sito.v('prodotto/'+k)[0]==404,r[1][-400:])
  A.v('pannello/stato',j={'codice':k,'visibile':True});ok('  sul sito',sito.v('prodotto/'+k)[0]==200)
r=A.v('pannello/nuovo',{'nome':'Prova unico','categoria':'trafile-passaggi-multipli','modello':'unico'});ok('stesso nome, indirizzo diverso',r[2].split('?')[0].endswith('/prova-unico-2'),r[2])
ok('esito dei mancanti',A.v('pannello/esito',j={'nome':'Aspo 10 gole','esito':1})[0]==200 and 'selected>Ha cambiato nome' in A.v('pannello/mancanti')[1] and A.v('pannello/esito',j={'nome':'x','esito':9})[0]==422)
# Allineamento: nel file cambiano due campi e arriva un articolo; nel pannello era già cambiato uno dei due
D=scheda(A,'feltro-per-trafila-6-10-12-passaggi') if 'feltro-per-trafila-6-10-12-passaggi' in A.v('pannello')[1] else scheda(A,e0[0]);k=D['a']['codice'];D['a']['nome']['it']='Nome dal pannello';D['a']['condizioni']=[{'it':'Condizione dal pannello'}]
A.v('pannello/salva',j={'codice':k,'versione':D['versione'],'evidenza':False,'articolo':D['a']});f=S+'dati/catalogo.json';C=json.load(open(f));x=next(q for q in C['articoli'] if q['codice']==k);x['nome']['it']='Nome dal file';x['descrizione']['it']='Descrizione dal file';C['articoli'].append({**x,'codice':'arrivato-dal-file','nome':{'it':'Arrivato dal file'},'gruppo':None});json.dump(C,open(f,'w'))
ok('avviso di catalogo nuovo','catalogo nuovo' in A.v('pannello')[1] and 'Nome dal pannello' in sito.v('prodotto/'+k)[1]);t=A.v('pannello/allinea')[1];ok('differenze mostrate','Nome dal pannello' in t and 'Nome dal file' in t and 'Arrivato dal file' in t and 'Condizione dal pannello' not in t and t.count('<fieldset')==1)
ok('senza scelta non parte','Manca una scelta' in A.v('pannello/allinea',{})[1] and 'Nome dal pannello' in sito.v('prodotto/'+k)[1])
r=A.v('pannello/allinea',{f'scelta[articolo/{k}/nome]':'mio'});D=scheda(A,k)['a'];ok('allineato','Catalogo allineato' in r[1] and D['nome']['it']=='Nome dal pannello' and D['descrizione']['it']=='Descrizione dal file' and D['condizioni']==[{'it':'Condizione dal pannello'}] and sito.v('prodotto/arrivato-dal-file')[0]==200,r[1][-300:]);ok('non si ripresenta','catalogo nuovo' not in A.v('pannello')[1])
r=A.v('pannello/accessi',{'nome':'Seconda','email':'due@example.test'});ok('invito','partita' in r[1] and posta()[-1]['To']=='due@example.test')
C=Persona();libera();C.v('pannello/password',{'email':'due@example.test'});ok('la seconda persona entra','<h1>Catalogo' in C.v('pannello/nuova-password',{'email':'due@example.test','codice':codice(),'password':PW})[1])
ids=dict(re.findall(r'accesso a (\w+).*?name="id" value="(\d+)"',A.v('pannello/accessi')[1],re.S));A.v('pannello/accessi',{'azione':'togli','id':ids['Seconda']});ok('accesso tolto subito','<h1>Entra' in C.v('pannello')[1])
libera();Persona().v('pannello/password',{'email':'prova@example.test'});N=Persona();N.v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':PW+'2'});ok('password cambiata: gli altri escono','<h1>Entra' in A.v('pannello')[1] and '<h1>Entra' in B.v('pannello')[1])
libera();print('Problemi:',male)

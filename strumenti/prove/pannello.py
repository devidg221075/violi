"""Prova il pannello su una copia del sito con database vuoto e posta finta (vedi invio.py): python3 pannello.py CARTELLA/ [porta]
La copia va data NON installata: niente dati/impostazioni.php, dati/installa.php con l'impronta di «prova-installa», database violi_prova vuoto, utente e password «prova». Modifica i file della copia: mai sul sito vero."""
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
    return (x[0],json.loads(x[1]) if x[1][:1] in ('{','[') else x[1]) if j is not None or file else x
def posta(): return [email.message_from_bytes(open(f,'rb').read(),policy=email.policy.default) for f in sorted(glob.glob(S+'posta/*'))]
def codice(): return re.search(r'Codice (\d{6})',posta()[-1]['Subject'])[1]
def libera():
  for f in glob.glob('/tmp/violi-*'): os.remove(f)
libera();[os.remove(f) for f in glob.glob(S+'posta/*')]
def scheda(p,k='bobine-in-titanio'):
  t=p.v('pannello/articolo/'+k)[1];return json.loads(re.search(r'id="dati">(.*?)</script>',t,re.S)[1])
# Installazione guidata
I=Persona();K='prova-installa';base={'k':K,'server':'localhost','db':'violi_prova','utente':'prova','db_password':'prova'}
ok('da installare: il sito va, il pannello aspetta il link',I.v('')[0]==200 and 'Pannello da installare' in I.v('pannello')[1] and 'Pannello da installare' in I.v('pannello?k=sbagliato')[1] and I.v('pannello',{**base,'k':'no','nome':'X','email':'x@example.test','password':'y'*12})[0]==503)
ok('col link parte','Collega il database' in I.v('pannello?k='+K)[1])
def prova_db(**k): return I.v('pannello',{**base,**k},h={'Accept':'application/json'})[1]
for n,k,x in [('password del database sbagliata',{'db_password':'no'},'password del database non giusti'),('server sbagliato',{'server':'127.0.0.1:1'},'non risponde'),('nome con spazi',{'db':'a b'},'caratteri'),('manca il nome',{'db':''},'Scrivi il nome'),('database di altri',{'db':'mysql'},'non pu')]: r=prova_db(**k);ok('  '+n,x in json.loads(r)['errore'],r)
ok('database giusto','"ok":true' in prova_db() and not os.path.exists(S+'dati/impostazioni.php'))
r=I.v('pannello',{**base,'nome':'Prova','email':'prova@example.test','password':'corta'});ok('password corta: niente a met\u00e0','almeno 10' in r[1] and not os.path.exists(S+'dati/impostazioni.php'))
r=I.v('pannello',{**base,'nome':"Anna D'Oro",'email':'prova@example.test','password':'installata lunga'});ok('installato e subito dentro, senza codice','Tutto pronto' in r[1] and 'Ciao Anna' in r[1] and len(posta())==1 and 'pronto' in posta()[0]['Subject'],r[1][-500:])
ok('assistente chiuso per sempre',not os.path.exists(S+'dati/installa.php') and '<h1>Entra' in Persona().v('pannello?k='+K)[1] and oct(os.stat(S+'dati/impostazioni.php').st_mode)[-3:]=='600')
libera();[os.remove(f) for f in glob.glob(S+'posta/*')]
A=Persona();PW='una password lunga'
ok('chiuso senza accesso','<h1>Entra' in A.v('pannello')[1] and '<h1>Entra' in A.v('pannello/articolo/bobine-in-titanio')[1])
ok('comando senza accesso',A.v('pannello/stato',j={'codice':'bobine-in-titanio','visibile':False})[0]==401)
A.v('pannello/password',{'email':'estraneo@example.test'});ok('estraneo: nessuna email',not posta())
A.v('pannello/password',{'email':'PROVA@example.test'});ok('primo accesso: codice spedito',len(posta())==1 and posta()[0]['To']=='prova@example.test')
ok('password corta',"almeno 10" in A.v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':'corta'})[1])
ok('codice sbagliato','sbagliato' in A.v('pannello/nuova-password',{'email':'prova@example.test','codice':'000000' if codice()!='000000' else '1','password':PW})[1])
r=A.v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':PW});ok('entrato','<h1>Ciao' in r[1],r[1][-300:])
ok('codice usa e getta','sbagliato' in Persona().v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':PW})[1])
ok('biscotti protetti',all(c.has_nonstandard_attr('HttpOnly') and c.get_nonstandard_attr('SameSite')=='Strict' and c.path=='/pannello' for c in A.b) and len(A.b)==2,[c.__dict__ for c in A.b])
B=Persona();libera();ok('password sbagliata','non giuste' in B.v('pannello/entra',{'email':'prova@example.test','password':'x'*12})[1])
r=B.v('pannello/entra',{'email':'prova@example.test','password':PW});ok('dispositivo nuovo: chiede il codice','Scrivi il codice' in r[1]);ok('a metà non si entra','<h1>Ciao' not in B.v('pannello')[1] and B.v('pannello/stato',j={})[0]==401)
giusto=codice()
for i in range(5): B.v('pannello/codice',{'codice':'999999' if giusto!='999999' else '1'})
ok('dopo 5 errori non vale più','sbagliato' in B.v('pannello/codice',{'codice':giusto})[1])
libera();B.v('pannello/entra',{'email':'prova@example.test','password':PW});ok('codice giusto','<h1>Ciao' in B.v('pannello/codice',{'codice':codice()})[1])
n=len(posta());B.v('pannello/esci',{});ok('uscito','<h1>Entra' in B.v('pannello')[1]);ok('dispositivo conosciuto: niente codice','<h1>Ciao' in B.v('pannello/entra',{'email':'prova@example.test','password':PW})[1] and len(posta())==n)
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
e0=re.findall(r'<li data-c="([^"]+)"',A.v('pannello/evidenza')[1]);A.v('pannello/sposta',j={'codice':e0[2],'vicino':e0[1],'dopo':False});e1=re.findall(r'<li data-c="([^"]+)"',A.v('pannello/evidenza')[1]);ok('ordine in evidenza',e1[:3]==[e0[0],e0[2],e0[1]] and e1[3:]==e0[3:] and sito.v('')[1].index(e1[1])<sito.v('')[1].index(e1[2]))
def ordine(c): return re.findall(r'<li data-c="([^"]+)"',A.v('pannello/ordine/'+c)[1])
def sul_sito(c,q): t=sito.v(q)[1];t=t[t.index('class="griglia"'):];p=[(t.find('/prodotto/'+k+'"'),k) for k in c];return [k for i,k in sorted(p) if i>=0]
o=ordine('trafile-idrauliche');z=ordine('trafile-passaggi-multipli');pag=re.search(r'href="/([^"]+)" target="_blank" rel="noopener">Guarda',A.v('pannello/ordine/trafile-idrauliche')[1])[1]
r=A.v('pannello/sposta',j={'codice':o[-1],'vicino':o[0],'dopo':False,'categoria':'trafile-idrauliche'});n=ordine('trafile-idrauliche');ok('ordine nella categoria',r[0]==200 and n==[o[-1],*o[:-1]] and len(o)==11,r);ok('  uguale sul sito',sul_sito(o,pag)==n,sul_sito(o,pag))
ok('  le altre categorie non cambiano',ordine('trafile-passaggi-multipli')==z);ok('ordine sbagliato rifiutato',all(A.v('pannello/sposta',j={'codice':a1,'vicino':b1,'dopo':True,'categoria':c1})[0]==422 for a1,b1,c1 in [(o[0],o[0],'trafile-idrauliche'),(o[0],'inventato','trafile-idrauliche'),(o[0],o[1],'inventata')]))
for m,x in [('misure',{'scelta':'Diametro','misure':'1 mm\n2 mm'}),('su-misura',{'scelta':'Lunghezza','unita':'mm'}),('modelli',{'gemello':'aspo-6-gole-trafila-6-passaggi','voce':'10 gole'}),('unico',{'tipo':'semplice'})]:
  r=A.v('pannello/nuovo',{'nome':'Prova '+m,'categoria':'trafile-passaggi-multipli','modello':m,**x});k='prova-'+m;ok('nuovo '+m,'Articolo creato' in r[1] and scheda(A,k)['modello']==m and sito.v('prodotto/'+k)[0]==404,r[1][-400:])
  A.v('pannello/stato',j={'codice':k,'visibile':True});ok('  sul sito',sito.v('prodotto/'+k)[0]==200)
r=A.v('pannello/nuovo',{'nome':'Prova unico','categoria':'trafile-passaggi-multipli','modello':'unico'});ok('stesso nome, indirizzo diverso',r[2].split('?')[0].endswith('/prova-unico-2'),r[2])
ok('esito dei mancanti',A.v('pannello/esito',j={'nome':'Aspo 10 gole','esito':1})[0]==200 and 'selected>Ha cambiato nome' in A.v('pannello/mancanti')[1] and A.v('pannello/esito',j={'nome':'x','esito':9})[0]==422)
r=A.v('pannello/nuovo',{'nome':'Prova versione','categoria':'trafile-passaggi-multipli','tipo':'varianti','modello':'modelli','gemello':'prova-unico','voce':'Lunga','voce_altro':'Corta','pubblica':'1'});g=[scheda(A,k)['a']['gruppo'] for k in ('prova-versione','prova-unico')];ok('versione di un articolo che non aveva gemelli',g[0]['codice']==g[1]['codice'] and g[1]['voce']['it']=='Corta' and sito.v('prodotto/prova-versione')[0]==200,g)
ok('assistente: dati mancanti',A.v('pannello/nuovo',{'nome':'x','categoria':'trafile-passaggi-multipli','tipo':'varianti'},h={'Accept':'application/json'})[0]==422)
# Richieste: arrivano dal sito, si vedono, si risponde con un file
import hmac,hashlib
def persona():
  ch=re.search(r"'chiave' => '(\w+)'",open(S+'dati/impostazioni.php').read())[1];p=f"{int(time.time())-10}.{os.urandom(8).hex()}";p+='.'+hmac.new(ch.encode(),p.encode(),hashlib.sha256).hexdigest();b=int(re.search(r'DIFFICOLTA = (\d+)',open(S+'lib/invio.php').read())[1]);n=0
  while int(hashlib.sha256(f'{p}.{n}'.encode()).hexdigest()[:8],16)>>(32-b): n+=1
  return {'prova':p,'risposta':str(n)}
def invia(**d): libera();return sito.v('invia',j={'nome':'Mario Rossi','azienda':'Oro & <b>Figli</b>','telefono':'0575 000000','email':'cliente@example.test','paese':'Italia','privacy':True,**persona(),**d})
a=scheda(A,'filiere-in-diamante')['a'];sc=[[o['nome']['it'],o['voci'][0]['it'] if o['voci'] else '1'] for o in a['opzioni']]
r=invia(tipo='preventivo',modello='VM/C10',messaggio='Buongiorno <script>alert(1)</script>',righe=[{'articolo':'filiere-in-diamante','quantita':2,'scelte':sc,'nota':'urgente'}]);ok('preventivo inviato',r[0]==200,r);N1=r[1]['testo']
ok('avviso con il link alla richiesta','pannello/richiesta/'+N1 in posta()[-2].get_body(('html',)).get_content())
t=A.v('pannello/richiesta/'+N1)[1];ok('richiesta nel pannello','Mario Rossi' in t and '&lt;script&gt;' in t and '<script>alert' not in t and '<b>Figli' not in t and 'VM/C10' in t and 'urgente' in t and 'Da rispondere' in t)
ok('in bacheca e in elenco',N1 in A.v('pannello')[1] and N1 in A.v('pannello/richieste?stato=nuova')[1] and N1 not in A.v('pannello/richieste?stato=chiusa')[1])
ok('richieste chiuse a chi non entra',N1 not in Persona().v('pannello/richiesta/'+N1)[1] and sito.v('dati/richieste/')[0]==404)
def rispondi(nome,f,testo='Buongiorno Mario, ecco il preventivo.'):
  c=b''.join(b'--X\r\nContent-Disposition: form-data; name="'+k.encode()+b'"\r\n\r\n'+v.encode()+b'\r\n' for k,v in {'numero':N1,'testo':testo,'pronta':'0'}.items())+b'--X\r\nContent-Disposition: form-data; name="file"; filename="'+nome.encode()+b'"\r\n\r\n'+f+b'\r\n--X--\r\n'
  try: r=A.o.open(urllib.request.Request(U+'pannello/rispondi',c,{'Origin':U[:-1],'Content-Type':'multipart/form-data; boundary=X','Accept':'application/json'}));return r.status,json.load(r)
  except urllib.error.HTTPError as e: return e.code,json.load(e)
n=len(posta());ok('allegati pericolosi rifiutati',rispondi('x.php',b'<?php')[0]==422 and rispondi('x.pdf',b'<html>')[0]==422 and len(posta())==n)
r=rispondi('Preventivo n\u00b0 1.pdf',b'%PDF-1.4 '+bytes(range(256))*50);m=posta()[-1];al=[x for x in m.walk() if x.get_content_disposition()=='attachment'];ok('risposta spedita con il file',r[0]==200 and len(posta())==n+1 and m['To']=='cliente@example.test' and m['Reply-To']=='prova@example.test' and len(al)==1 and "filename*=UTF-8''Preventivo%20n%C2%B0%201.pdf" in open(sorted(glob.glob(S+'posta/*'))[-1]).read() and al[0].get_content()==b'%PDF-1.4 '+bytes(range(256))*50 and 'ecco il preventivo' in m.get_body(('html',)).get_content() and 'ecco il preventivo' in m.get_body(('plain',)).get_content(),r)
t=A.v('pannello/richiesta/'+N1)[1];d=re.search(r'pannello/scarica/(\d+)',t);ok('stato aggiornato e file conservato','Risposta mandata' in t and d and A.v('pannello/scarica/'+d[1])[1].startswith('%PDF') and '%PDF' not in Persona().v('pannello/scarica/'+d[1])[1])
A.v('pannello/richiesta',{'numero':N1,'stato':'confermata','nota':'Chiamato luned\u00ec'});t=A.v('pannello/richiesta/'+N1)[1];ok('stato e appunti','class="st confermata"' in t and 'Chiamato luned' in t)
from PIL import Image
q=io.BytesIO();Image.new('RGB',(400,300),'#345').save(q,'JPEG');import base64
r=invia(tipo='foto',foto='data:image/jpeg;base64,'+base64.b64encode(q.getvalue()).decode());N2=r[1]['testo'];x=A.o.open(U+'pannello/foto-richiesta/'+N2);ok('foto del pezzo',r[0]==200 and x.headers['Content-Type']=='image/jpeg' and 'Che pezzo' in A.v('pannello/richiesta/'+N2)[1])
os.rename(S+'posta.sh',S+'posta.no');r=invia(tipo='messaggio',cognome='',messaggio='Senza posta');os.rename(S+'posta.no',S+'posta.sh');ok('se la posta non va la richiesta non si perde',r[0]==200 and 'avviso non' in A.v('pannello')[1] and r[1]['testo'] in A.v('pannello')[1],r)
A.v('pannello/richiesta',{'numero':N2,'azione':'cancella'});ok('cancellata con la foto',N2 not in A.v('pannello/richieste')[1] and not glob.glob(S+'dati/richieste/'+N2+'*'))
# Statistiche
def visita(p,ua='Mozilla/5.0 (iPhone) Mobile Safari',da='',q='',**h): return sito.v('visita',j={'p':p,'da':da,'q':q},h={'User-Agent':ua,**h})[0]
for i in range(3): visita('/prodotto/filiere-in-diamante',da='https://www.google.com/')
visita('/negozio',ua='Mozilla/5.0 (Windows NT 10.0) Chrome/140',q='Barre 3 m');visita('/negozio',ua='Googlebot/2.1');visita('/inventata');visita('/negozio',ua='Mozilla/5.0 (X11) Firefox/140',Origin='https://altro.test');visita('/negozio',ua='Mozilla/5.0 (Windows NT 10.0) Chrome/140',q='mario@example.test')
t=A.v('pannello/statistiche')[1];s=re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',t));ok('statistiche: robot e altri siti non contano',re.search(r'Visitatori 2 ',s) and re.search(r'Pagine viste 5 ',s) and 'google.com' in s and 'barre 3 m' in s and 'mario@' not in s and 'inventata' not in s,s[:900])
ok('periodi',all(A.v('pannello/statistiche?giorni=%s'%g)[0]==200 for g in (7,90,365,'x')))
# Impostazioni, categorie, clienti
r=A.v('pannello/impostazioni',{'destinatario':'prova@example.test','copia':'copia@example.test','mittente':'','prova':'1'});ok('impostazioni e prova','partita' in r[1] and posta()[-1]['Cc']=='copia@example.test');ok('email sbagliata rifiutata',A.v('pannello/impostazioni',{'destinatario':'a@b\r\nBcc: x@y.it'},h={'Accept':'application/json'})[0]==422 and 'Ciao' in A.v('pannello')[1])
A.v('pannello/categorie',{'c[trafile-passaggi-multipli][nome]':'Nome cambiato','c[trafile-passaggi-multipli][visibile]':'1'});ok('categoria rinominata','Nome cambiato' in sito.v('negozio')[1] and 'Nome cambiato' in A.v('pannello/categorie')[1])
A.v('pannello/clienti',{'paese[]':'Francia','quanti[]':'7'});c=json.load(open(S+'dati/clienti.json'));ok('clienti nel mondo',len(c)==1 and c[0]['clienti']==7 and 'Francia' in sito.v('')[1] and 'Francia' in A.v('pannello/clienti')[1]);A.v('pannello/clienti',{});ok('  svuotati',not os.path.exists(S+'dati/clienti.json'))
A.v('pannello/accessi',{'azione':'codice','codice':'0'});libera();n=len(posta());ok('codice via email spento','<h1>Ciao' in Persona().v('pannello/entra',{'email':'prova@example.test','password':PW})[1] and len(posta())==n);A.v('pannello/accessi',{'azione':'codice','codice':'1'})
r=Persona().v('pannello/richiesta/'+N1,h={'Sec-Fetch-Site':'cross-site'});ok('dal pulsante dell\u2019email','http-equiv="refresh"' in r[1]);E=Persona();E.v('pannello/richiesta/'+N1);libera();E.v('pannello/entra',{'email':'prova@example.test','password':PW});r=E.v('pannello/codice',{'codice':codice()});ok('dopo l\u2019ingresso si arriva alla richiesta',r[2].endswith(N1),r[2])
# Allineamento: nel file cambiano due campi e arriva un articolo; nel pannello era già cambiato uno dei due
D=scheda(A,'feltro-per-trafila-6-10-12-passaggi') if 'feltro-per-trafila-6-10-12-passaggi' in A.v('pannello/catalogo')[1] else scheda(A,e0[0]);k=D['a']['codice'];D['a']['nome']['it']='Nome dal pannello';D['a']['condizioni']=[{'it':'Condizione dal pannello'}]
A.v('pannello/salva',j={'codice':k,'versione':D['versione'],'evidenza':False,'articolo':D['a']});f=S+'dati/catalogo.json';C=json.load(open(f));x=next(q for q in C['articoli'] if q['codice']==k);x['nome']['it']='Nome dal file';x['descrizione']['it']='Descrizione dal file';C['articoli'].append({**x,'codice':'arrivato-dal-file','nome':{'it':'Arrivato dal file'},'gruppo':None});json.dump(C,open(f,'w'))
ok('avviso di catalogo nuovo','catalogo nuovo' in A.v('pannello')[1] and 'catalogo nuovo' in A.v('pannello/catalogo')[1] and 'Nome dal pannello' in sito.v('prodotto/'+k)[1]);t=A.v('pannello/allinea')[1];ok('differenze mostrate','Nome dal pannello' in t and 'Nome dal file' in t and 'Arrivato dal file' in t and 'Condizione dal pannello' not in t and t.count('<fieldset')==1)
ok('senza scelta non parte','Manca una scelta' in A.v('pannello/allinea',{})[1] and 'Nome dal pannello' in sito.v('prodotto/'+k)[1])
r=A.v('pannello/allinea',{f'scelta[articolo/{k}/nome]':'mio'});D=scheda(A,k)['a'];ok('allineato','Catalogo allineato' in r[1] and D['nome']['it']=='Nome dal pannello' and D['descrizione']['it']=='Descrizione dal file' and D['condizioni']==[{'it':'Condizione dal pannello'}] and sito.v('prodotto/arrivato-dal-file')[0]==200,r[1][-300:]);ok('non si ripresenta','catalogo nuovo' not in A.v('pannello')[1])
# Conservazione: le richieste oltre la durata spariscono con i loro file, le altre restano
def db(q):
  import subprocess;return subprocess.run(['mariadb','-uprova','-pprova','-h127.0.0.1','-N','violi_prova','-e',q],capture_output=True,text=True).stdout.strip()
COL='tipo,nome,azienda,email,dati,nota'
def vecchia(n,mesi): db(f"INSERT INTO violi_richieste (numero,quando,{COL}) SELECT '{n}',UNIX_TIMESTAMP(NOW() - INTERVAL {mesi} MONTH),{COL} FROM violi_richieste LIMIT 1");open(S+f'dati/richieste/{n}-foto.jpg','w').write('x')
restano=lambda:db("SELECT COUNT(*) FROM violi_richieste WHERE numero LIKE 'V9%'")+str(len(glob.glob(S+'dati/richieste/V9*')))
T=lambda **k:{f'tempi[{a}]':str(b) for a,b in {'richieste':24,'spam':30,'percorsi':90,'totali':25,'cronologia':24,**k}.items()}
num=lambda q:int(db(q) or 0)
tot=num('SELECT COUNT(*) FROM violi_richieste');vecchia('V9-A',25);vecchia('V9-B',13);r=A.v('pannello/privacy')[1];i=sito.v('privacy-policy')[1];ok('durate proposte',all(f'<option value="{x}" selected' in r for x in (24,30,90,25)) and all(x in i for x in ('24 mesi dalla richiesta','dopo 30 giorni','dopo 90 giorni','dopo 25 mesi')))
for g,q in (("INTERVAL 91 DAY",'passo'),("INTERVAL 80 DAY",'passo'),("INTERVAL 26 MONTH",'pagina'),("INTERVAL 24 MONTH",'pagina')): db(f"INSERT INTO violi_conteggi VALUES (CURDATE()-{g},'{q}','v9',1)")
for m in (25,23): db(f"INSERT INTO violi_storia (codice,dati,chi,quando) VALUES ('v9','{{}}','x',UNIX_TIMESTAMP(NOW()-INTERVAL {m} MONTH))")
A.v('pannello');ok('  oltre 2 anni cancellata con la foto',restano()=='11' and os.path.exists(S+'dati/richieste/V9-B-foto.jpg'),restano())
ok('  percorsi, totali e cronologia: via solo gli scaduti',num("SELECT COUNT(*) FROM violi_conteggi WHERE voce='v9'")==2 and num("SELECT COUNT(*) FROM violi_storia WHERE codice='v9'")==1)
r=A.v('pannello/privacy',T(richieste=7));ok('  durata inventata rifiutata','Scegli una durata' in r[1] and restano()=='11');r=A.v('pannello/privacy',{'tempi[spam]':'30'});ok('  durate mancanti rifiutate','Scegli una durata' in r[1])
A.v('pannello/richiesta',{'numero':'V9-B','stato':'spam'});ok('spam fuori dall\u2019elenco','V9-B' not in A.v('pannello/richieste')[1] and 'V9-B' in A.v('pannello/richieste?stato=spam')[1]);A.v('pannello');ok('  i giorni partono da quando lo segni',restano()=='11')
db("UPDATE violi_richieste SET dati=JSON_SET(dati,'$.spam',UNIX_TIMESTAMP()-31*86400) WHERE numero='V9-B'");db("INSERT INTO violi_visitatori VALUES (CURDATE()-INTERVAL 1 DAY,'v9',1)")
visita('/contatti',ua='Mozilla/5.0 (Windows NT 10.0) Prova9',da=U+'negozio');ok('  dopo 30 giorni via, alla prima visita del giorno',restano()=='00' and num("SELECT COUNT(*) FROM violi_visitatori WHERE chi='v9'")==0,restano())
ok('percorsi in totale, senza persone',db("SELECT voce,quanti FROM violi_conteggi WHERE tipo='passo' AND giorno=CURDATE()")=='negozio>contatti\t1' and 'Da Shop ricambi<br>a <strong>Contatti' in A.v('pannello/statistiche')[1],db("SELECT voce,quanti FROM violi_conteggi WHERE tipo='passo' AND giorno=CURDATE()"))
vecchia('V9-C',13);r=A.v('pannello/privacy',T(richieste=12,totali=37));ok('durata portata a 1 anno','Salvato' in r[1] and restano()=='00' and num('SELECT COUNT(*) FROM violi_richieste')==tot and '12 mesi dalla richiesta' in sito.v('privacy-policy')[1] and 'dopo 37 mesi' in sito.v('privacy-policy')[1],restano())
r=A.v('pannello/accessi',{'nome':'Seconda','email':'due@example.test'});ok('invito','partita' in r[1] and posta()[-1]['To']=='due@example.test')
C=Persona();libera();C.v('pannello/password',{'email':'due@example.test'});ok('la seconda persona entra','<h1>Ciao' in C.v('pannello/nuova-password',{'email':'due@example.test','codice':codice(),'password':PW})[1])
ids=dict(re.findall(r'accesso a (\w+).*?name="id" value="(\d+)"',A.v('pannello/accessi')[1],re.S));A.v('pannello/accessi',{'azione':'togli','id':ids['Seconda']});ok('accesso tolto subito','<h1>Entra' in C.v('pannello')[1])
libera();Persona().v('pannello/password',{'email':'prova@example.test'});N=Persona();N.v('pannello/nuova-password',{'email':'prova@example.test','codice':codice(),'password':PW+'2'});ok('password cambiata: gli altri escono','<h1>Entra' in A.v('pannello')[1] and '<h1>Entra' in B.v('pannello')[1])
libera();print('Problemi:',male)

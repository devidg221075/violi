"""Prova il sito nei motori di Safari e Firefox: python3 motori.py webkit|firefox CARTELLA/
CARTELLA contiene home/ (php strumenti/esporta.php), home/_prova.html (browser.html), s/ e ff/firefox; home/ va servita su 127.0.0.1:8127.
Servono webkit2gtk-driver e xvfb, oppure Firefox scaricato da mozilla.org."""
import json,socket,subprocess,sys,time,urllib.request,base64,os,glob,tempfile
S=sys.argv[2];chi=sys.argv[1];B='http://127.0.0.1:8127/'
class WK:
  def __init__(s):
    s.p=subprocess.Popen(['xvfb-run','-a','-s','-screen 0 1600x1000x24','WebKitWebDriver','--port=4455'],stdout=open(S+'wkd.txt','w'),stderr=subprocess.STDOUT,start_new_session=True);time.sleep(3)
    r=s.c('POST','/session',{'capabilities':{'alwaysMatch':{'webkitgtk:browserOptions':{'binary':'/usr/lib/x86_64-linux-gnu/webkit2gtk-4.1/MiniBrowser','args':['--automation']}}}});s.i='/session/'+r['sessionId'];s.v=r['capabilities']['browserName']+' '+r['capabilities']['browserVersion']
    s.c('POST',s.i+'/timeouts',{'script':110000})
  def c(s,m,u,d=None):
    q=urllib.request.Request('http://127.0.0.1:4455'+u,data=json.dumps(d or {}).encode() if m=='POST' else None,method=m,headers={'Content-Type':'application/json'})
    try:return json.load(urllib.request.build_opener(urllib.request.ProxyHandler({})).open(q,timeout=115))['value']
    except urllib.error.HTTPError as e:raise SystemExit(e.read().decode()[:600])
  def misura(s,w,h):s.c('POST',s.i+'/window/rect',{'width':w,'height':h})
  def va(s,u):s.c('POST',s.i+'/url',{'url':u})
  def js(s,x):return s.c('POST',s.i+'/execute/async',{'script':x,'args':[]})
  def foto(s,f):open(f,'wb').write(base64.b64decode(s.c('GET',s.i+'/screenshot')))
  def fine(s):
    s.c('DELETE',s.i);os.killpg(s.p.pid,15)
class FF:
  def __init__(s):
    d=tempfile.mkdtemp(dir=S);open(d+'/user.js','w').write('user_pref("marionette.port",2829);user_pref("browser.shell.checkDefaultBrowser",false);user_pref("datareporting.policy.dataSubmissionEnabled",false);user_pref("app.update.enabled",false);user_pref("network.proxy.type",0);')
    s.p=subprocess.Popen([S+'ff/firefox/firefox','--headless','--marionette','--profile',d,'--no-remote'],env={**os.environ,'HOME':d,'MOZ_HEADLESS_WIDTH':'1600','MOZ_HEADLESS_HEIGHT':'1000'},stdout=open(S+'ffd.txt','w'),stderr=subprocess.STDOUT)
    for _ in range(60):
      try:s.k=socket.create_connection(('127.0.0.1',2829),2);break
      except OSError:time.sleep(.5)
    s.k.settimeout(115);s.f=s.k.makefile('rb');s.leggi();s.n=0;r=s.c('WebDriver:NewSession',{});s.v='Firefox '+r['capabilities']['browserVersion'];s.c('WebDriver:SetTimeouts',{'script':110000})
  def leggi(s):
    n=b''
    while (b:=s.f.read(1))!=b':':n+=b
    return json.loads(s.f.read(int(n)))
  def c(s,c,d):
    s.n+=1;m=json.dumps([0,s.n,c,d]).encode();s.k.sendall(str(len(m)).encode()+b':'+m);r=s.leggi()
    if r[2]:raise SystemExit(str(r[2])[:600])
    return r[3]
  def misura(s,w,h):s.c('WebDriver:SetWindowRect',{'width':w,'height':h})
  def va(s,u):s.c('WebDriver:Navigate',{'url':u})
  def js(s,x):return s.c('WebDriver:ExecuteAsyncScript',{'script':x,'args':[]})['value']
  def foto(s,f):open(f,'wb').write(base64.b64decode(s.c('WebDriver:TakeScreenshot',{'full':False})['value']))
  def fine(s):s.c('Marionette:Quit',{'flags':['eForceQuit']})
b=(WK if chi=='webkit' else FF)();print(b.v)
P=[os.path.relpath(p,S+'home') for p in sorted(glob.glob(S+'home/**/index.html',recursive=True)) if 'foto-prima' not in p]
D='const f=arguments[arguments.length-1];'
try:
  b.misura(1500,1000);b.va(B+'_prova.html')
  for w in(1440,390):print(w,b.js(D+f'preventivo({w}).then(f,e=>f("ERR "+e))'))
  t=time.time();r=b.js(D+f'giro({json.dumps(P)},[320,390,820,1440,2560]).then(f,e=>f("ERR "+e))');print('foto arrivate dopo:',b.js(D+'f(window.lente||0)'));print(r if isinstance(r,str) else (r['n'],'viste, problemi',len(r['ko']),r['ko'][:12]),round(time.time()-t),'s')
  for a in('filiere-in-diamante','cesoia-vmc10'):
    for w,h in((1440,900),(390,844)):
      b.js(D+f'vai("prodotto/{a}/index.html",{w},{h}).then(x=>{{const v=x.contentDocument.querySelector(".versioni input");v&&v.click();setTimeout(()=>f(1),500)}})');b.foto(S+f's/{chi}-{a[:5]}-{w}.png')
finally:b.fine()

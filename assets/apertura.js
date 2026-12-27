/* Fascia in cima alla home: foto, macchina 3D e marchio 3D che si alternano. Il 3D è disegnato dal codice, senza librerie né modelli da scaricare.
   macchina(canvas, logo) → l'avvolgitore, macchina(canvas) → il marchio; danno { parti, ferma, disegna }, oppure null se il browser non ha il 3D: resta la foto. */
// I tre pezzi del marchio, dal tracciato ufficiale di assets/violi-logo-web.svg: non modificarli a mano
const MARCHIO = [[[-0.65,1.1],[-0.541,0.829],[-0.433,0.56],[-0.325,0.292],[-0.217,0.025],[-0.109,-0.243],[0.0,-0.513],[0.111,-0.243],[0.222,0.025],[0.332,0.292],[0.442,0.56],[0.553,0.828],[0.664,1.098],[0.674,1.075],[0.684,1.054],[0.693,1.034],[0.701,1.016],[0.709,0.998],[0.716,0.98],[0.747,0.91],[0.778,0.839],[0.808,0.769],[0.838,0.698],[0.868,0.627],[0.897,0.556],[0.902,0.54],[0.905,0.523],[0.906,0.506],[0.905,0.488],[0.902,0.472],[0.897,0.457],[0.787,0.206],[0.676,-0.046],[0.565,-0.297],[0.453,-0.548],[0.34,-0.799],[0.228,-1.05],[0.221,-1.06],[0.212,-1.071],[0.2,-1.08],[0.187,-1.088],[0.174,-1.094],[0.162,-1.096],[0.106,-1.098],[0.05,-1.099],[-0.006,-1.099],[-0.062,-1.099],[-0.118,-1.098],[-0.174,-1.096],[-0.186,-1.094],[-0.199,-1.089],[-0.212,-1.082],[-0.223,-1.073],[-0.233,-1.062],[-0.239,-1.052],[-0.347,-0.789],[-0.454,-0.526],[-0.561,-0.263],[-0.668,0.001],[-0.774,0.265],[-0.88,0.529],[-0.884,0.538],[-0.887,0.549],[-0.889,0.559],[-0.889,0.57],[-0.889,0.58],[-0.886,0.589],[-0.848,0.671],[-0.81,0.754],[-0.771,0.838],[-0.732,0.923],[-0.691,1.011]],[[1.559,-1.1],[1.486,-1.1],[1.414,-1.1],[1.344,-1.1],[1.274,-1.1],[1.205,-1.1],[1.137,-1.098],[1.128,-1.096],[1.118,-1.092],[1.109,-1.085],[1.101,-1.077],[1.093,-1.068],[1.088,-1.059],[1.044,-0.95],[1.0,-0.841],[0.956,-0.731],[0.911,-0.621],[0.868,-0.511],[0.824,-0.401],[0.821,-0.392],[0.818,-0.382],[0.816,-0.371],[0.815,-0.361],[0.816,-0.351],[0.818,-0.342],[0.852,-0.259],[0.886,-0.175],[0.921,-0.09],[0.956,-0.005],[0.993,0.083],[1.031,0.174],[1.12,-0.04],[1.209,-0.253],[1.297,-0.465],[1.384,-0.676],[1.472,-0.887]],[[-1.559,-1.1],[-1.472,-0.888],[-1.384,-0.677],[-1.297,-0.466],[-1.209,-0.254],[-1.121,-0.041],[-1.032,0.174],[-1.017,0.138],[-1.003,0.105],[-0.99,0.073],[-0.977,0.042],[-0.964,0.012],[-0.951,-0.017],[-0.926,-0.075],[-0.898,-0.133],[-0.87,-0.191],[-0.846,-0.25],[-0.829,-0.308],[-0.822,-0.367],[-0.828,-0.424],[-0.843,-0.481],[-0.867,-0.538],[-0.894,-0.596],[-0.922,-0.653],[-0.948,-0.71],[-0.97,-0.766],[-0.993,-0.822],[-1.016,-0.878],[-1.038,-0.934],[-1.06,-0.99],[-1.081,-1.046],[-1.089,-1.066],[-1.099,-1.08],[-1.111,-1.09],[-1.126,-1.097],[-1.143,-1.1],[-1.164,-1.1],[-1.228,-1.099],[-1.293,-1.099],[-1.359,-1.099],[-1.425,-1.1],[-1.491,-1.1]]];
function macchina(canvas, targa) {
  const gl = canvas.getContext('webgl2', { alpha: true, antialias: true, premultipliedAlpha: true }); if (!gl) return null;
  const { sin, cos, PI, sqrt, atan2, hypot, min, max } = Math, TAU = PI * 2;
  // Forme
  const forma = () => ({ p: [], n: [] });
  const tri = (m, a, b, c, na, nb, nc) => { if (!na) { const u = b.map((v, i) => v - a[i]), v = c.map((w, i) => w - a[i]), n = [u[1] * v[2] - u[2] * v[1], u[2] * v[0] - u[0] * v[2], u[0] * v[1] - u[1] * v[0]], l = hypot(...n) || 1; na = nb = nc = n.map(x => x / l); } m.p.push(...a, ...b, ...c); m.n.push(...na, ...(nb || na), ...(nc || na)); };
  // Corpo tornito attorno all'asse x: profilo [x, raggio]
  const tornito = (prof, seg = 64, m = forma(), cy = 0, cz = 0) => {
    for (let i = 0; i < prof.length - 1; i++) { const [x0, r0] = prof[i], [x1, r1] = prof[i + 1], l = hypot(x1 - x0, r1 - r0) || 1, nx = (r0 - r1) / l, nr = (x1 - x0) / l;
      for (let j = 0; j < seg; j++) { const a = j / seg * TAU, b = (j + 1) / seg * TAU, P = (x, r, t) => [x, cy + r * cos(t), cz + r * sin(t)], N = t => [nx, nr * cos(t), nr * sin(t)];
        tri(m, P(x0, r0, a), P(x1, r1, a), P(x1, r1, b), N(a), N(a), N(b)); tri(m, P(x0, r0, a), P(x1, r1, b), P(x0, r0, b), N(a), N(b), N(b)); } }
    return m;
  };
  const cilindro = (x0, x1, r, seg, m, cy, cz, s = .025) => tornito([[x0, 0], [x0, r - s], [x0 + s, r], [x1 - s, r], [x1, r - s], [x1, 0]], seg, m, cy, cz);
  // Piastra smussata: contorno convesso nel piano (z, y), spessore lungo x
  const piastra = (pts, x0, x1, m = forma(), s = .03) => {
    const cz = pts.reduce((t, p) => t + p[0], 0) / pts.length, cy = pts.reduce((t, p) => t + p[1], 0) / pts.length, dentro = pts.map(([z, y]) => { const l = hypot(z - cz, y - cy); return [z - (z - cz) / l * s * 1.4, y - (y - cy) / l * s * 1.4]; });
    const giri = [[dentro, x0], [pts, x0 + s], [pts, x1 - s], [dentro, x1]], P = ([z, y], x) => [x, y, z], n = pts.length, area = pts.reduce((t, p, i) => { const q = pts[(i + 1) % n]; return t + p[0] * q[1] - q[0] * p[1]; }, 0), T = (a, b, c) => area > 0 ? tri(m, a, c, b) : tri(m, a, b, c);
    for (let k = 0; k < 3; k++) for (let i = 0; i < n; i++) { const j = (i + 1) % n, a = P(giri[k][0][i], giri[k][1]), b = P(giri[k][0][j], giri[k][1]), c = P(giri[k + 1][0][j], giri[k + 1][1]), d = P(giri[k + 1][0][i], giri[k + 1][1]); T(a, c, b); T(a, d, c); }
    for (let i = 1; i < n - 1; i++) { T(P(dentro[0], x0), P(dentro[i], x0), P(dentro[i + 1], x0)); T(P(dentro[0], x1), P(dentro[i + 1], x1), P(dentro[i], x1)); }
    return m;
  };
  const scatola = (x0, x1, y0, y1, z0, z1, m, s) => piastra([[z0, y0], [z1, y0], [z1, y1], [z0, y1]], x0, x1, m, s);
  const giro = (n, r, f, da = 0) => { for (let i = 0; i < n; i++) { const a = da + i / n * TAU; f(r * cos(a), r * sin(a), a); } };

  // Lastra a contorno libero (anche concavo) nel piano (x, y), spessore lungo z
  const estruso = (pts, z0, z1, m = forma()) => {
    const V = (a, b, c) => (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0]), area = pts.reduce((t, p, i) => { const q = pts[(i + 1) % pts.length]; return t + p[0] * q[1] - q[0] * p[1]; }, 0); if (area < 0) pts = [...pts].reverse(); const L = [...pts], n = pts.length;
    const orecchio = (a, b, c) => { tri(m, [...a, z1], [...b, z1], [...c, z1]); tri(m, [...a, z0], [...c, z0], [...b, z0]); };
    for (let giri = 0; L.length > 3 && giri < 4000; giri++) { const k = L.length, i = giri % k, a = L[(i + k - 1) % k], b = L[i], c = L[(i + 1) % k]; if (V(a, b, c) < 0 || L.some(p => p !== a && p !== b && p !== c && V(a, b, p) >= 0 && V(b, c, p) >= 0 && V(c, a, p) >= 0)) continue; orecchio(a, b, c); L.splice(i, 1); }
    if (L.length === 3) orecchio(...L);
    for (let i = 0; i < n; i++) { const a = pts[i], b = pts[(i + 1) % n]; tri(m, [...a, z0], [...b, z0], [...b, z1]); tri(m, [...a, z0], [...b, z1], [...a, z1]); }
    return m;
  };
  const Y = 1.62, pezzi = [], metti = (m, colore, metallo, ruvido, moto = 'fermo', extra) => pezzi.push({ m, colore, metallo, ruvido, moto, ...extra });
  const ACC = [.74, .77, .78], SCURO = [.045, .05, .05], ORO = [1, .68, .22], VERDE = [.012, .16, .075];
  const RB = .8, TX = [-.55, 1.15], TZ = [.42, .42 + 1.7 * 148 / 403];   // dove sta il logo sulla base
  if (targa) {
  // Base, guide e fiancata
  let m = scatola(-2.3, 3.6, -.05, .2, -2.75, 1.25); scatola(-1.9, 1.05, .2, .34, -2.05, -1.8, m); scatola(-1.9, 1.05, .2, .34, -1.45, -1.2, m); metti(m, ACC, 1, .42, 'fermo', { logo: 1 });
  m = scatola(-2.42, 3.72, -.32, -.05, -2.87, 1.37); metti(m, VERDE, 0, .3);
  m = piastra([[-.95, .2], [.95, .2], [.8, 1.9], [.5, 2.55], [-.5, 2.55], [-.8, 1.9]], 1.35, 1.7); scatola(1.15, 2.0, .2, .36, -1.1, 1.1, m); metti(m, ACC, 1, .34);
  m = forma(); giro(4, .72, (y, z) => cilindro(1.27, 1.37, .085, 6, m, Y + y, z, .015), PI / 4); for (const z of [-.98, .98]) for (const x of [1.26, 1.88]) { const q = forma(); cilindro(0, .09, .07, 6, q, 0, 0, .012); for (let i = 0; i < q.p.length; i += 3) { m.p.push(x + q.p[i + 1], .36 + q.p[i], z + q.p[i + 2]); m.n.push(q.n[i + 1], q.n[i], q.n[i + 2]); } } metti(m, [.6, .62, .63], 1, .25);
  // Motore con alette
  const al = [[1.7, .5], [1.95, .5], [1.95, .7]]; for (let x = 2; x < 3.05; x += .11) al.push([x, .7], [x, .78], [x + .055, .78], [x + .055, .7]); al.push([3.1, .7], [3.1, .74], [3.4, .74], [3.46, .66], [3.46, 0]); metti(tornito(al, 72, forma(), Y, 0), SCURO, .35, .38);
  m = scatola(2.3, 2.85, Y + .66, Y + .98, -.24, .24); metti(m, SCURO, .2, .4); metti(cilindro(1.7, 1.86, .62, 64, forma(), Y), ACC, 1, .3);
  // Mandrino, albero e ghiera zigrinata
  m = cilindro(1.02, 1.37, .52, 72); cilindro(.86, 1.02, .3, 48, m); cilindro(-1.75, .9, .13, 40, m); metti(m, ACC, 1, .2, 'bobina');
  m = forma(); giro(6, .38, (y, z) => cilindro(.985, 1.03, .06, 6, m, y, z, .01)); metti(m, SCURO, .6, .3, 'bobina');
  m = forma(); cilindro(-1.36, -1.14, .3, 60, m); giro(48, .3, (y, z, a) => { const c = cos(a), s = sin(a), t = .014; scatola(-1.34, -1.16, -t, t, -.02, .02, m, .004); const k = m.p.length - scatola(-1.34, -1.16, -t, t, -.02, .02, forma(), .004).p.length; for (let i = k; i < m.p.length; i += 3) { const R = (A, o) => { const u = A[i + 1] + o, v = A[i + 2]; A[i + 1] = u * c - v * s; A[i + 2] = u * s + v * c; }; R(m.p, .305); R(m.n, 0); } }); metti(m, ACC, 1, .3, 'bobina');
  // Bobina: fianchi con razze, filo avvolto
  const X0 = -.86, X1 = .62; m = forma();
  for (const [a, b] of [[X0 - .1, X0], [X1, X1 + .1]]) tornito([[a, .2], [a, .3], [a + .035, .34], [a + .035, .92], [a, .96], [a, 1.08], [a + .02, 1.1], [b - .02, 1.1], [b, 1.08], [b, .2]], 96, m); cilindro(X0 - .13, X1 + .13, .24, 48, m); giro(6, 1, (c, s) => { const q = scatola(X0 - .105, X0 - .05, .2, 1, -.055, .055, forma(), .012); for (let i = 0; i < q.p.length; i += 3) { m.p.push(q.p[i], q.p[i + 1] * c - q.p[i + 2] * s, q.p[i + 1] * s + q.p[i + 2] * c); m.n.push(q.n[i], q.n[i + 1] * c - q.n[i + 2] * s, q.n[i + 1] * s + q.n[i + 2] * c); } }); metti(m, SCURO, .25, .32, 'bobina');
  m = forma(); giro(6, .62, (y, z) => cilindro(X0 - .11, X0 - .06, .05, 20, m, y, z, .01), PI / 6); metti(m, ACC, 1, .2, 'bobina');
  const av = [], GF = 40; for (let i = 0; i <= GF * 6; i++) { const t = i / GF / 6, f = (t * GF) % 1 * 2 - 1; av.push([X0 + t * (X1 - X0), RB - .02 + .02 * sqrt(max(0, 1 - f * f))]); } metti(tornito(av, 96), ORO, 1, .2, 'bobina');
  // Carrello guidafilo con due pulegge
  const P1 = { z: -1.62, y: 2.72, r: .3, s: 1 }, P2 = { z: -2.3, y: 1.5, r: .3, s: -1 }, BB = { z: 0, y: Y, r: RB + .012, s: 1 };
  m = scatola(-.32, .32, .34, .54, -2.2, -1.05); piastra([[-2.5, 1.2], [-2.1, .5], [-1.45, .5], [-1.36, 2.8], [-1.6, 3], [-1.85, 2.8]], .16, .26, m); metti(m, ACC, 1, .3, 'carrello');
  for (const P of [P1, P2]) { const r = P.r; metti(tornito([[-.09, 0], [-.09, r + .04], [-.07, r + .07], [-.05, r + .05], [-.012, r - .005], [.012, r - .005], [.05, r + .05], [.07, r + .07], [.09, r + .04], [.09, 0]], 64), SCURO, .3, .3, 'puleggia', { P }); m = cilindro(-.12, .16, .09, 32); giro(4, .19, (y, z) => cilindro(-.105, -.08, .035, 14, m, y, z, .008)); metti(m, ACC, 1, .22, 'puleggia', { P }); }
  // Filo: tangenti fra le pulegge, nel piano (z, y)
  { const C = [{ z: -9, y: 1.1, r: 0, s: 1 }, P2, P1, BB], L = [], tg = (a, b) => { const dz = b.z - a.z, dy = b.y - a.y, l = hypot(dz, dy), u = [dz / l, dy / l], k = (a.r * a.s - b.r * b.s) / l, h = sqrt(1 - k * k), n = [u[0] * k - u[1] * h, u[1] * k + u[0] * h]; return [[a.z + n[0] * a.r * a.s, a.y + n[1] * a.r * a.s], [b.z + n[0] * b.r * b.s, b.y + n[1] * b.r * b.s]]; };
    let pr = null; for (let i = 0; i < 3; i++) { const [p, q] = tg(C[i], C[i + 1]); if (pr) { const c = C[i]; let a = atan2(pr[1] - c.y, pr[0] - c.z), b = atan2(p[1] - c.y, p[0] - c.z), d = b - a; while (d * c.s > 0) d -= c.s * TAU; while (d * c.s < -TAU) d += c.s * TAU; for (let j = 1; j < 20; j++) { const t = a + d * j / 20; L.push([c.z + c.r * cos(t), c.y + c.r * sin(t)]); } } L.push(p, q); pr = q; }
    m = forma(); const R = .02, S = 10; for (let i = 0; i < L.length - 1; i++) { const [z0, y0] = L[i], [z1, y1] = L[i + 1], l = hypot(z1 - z0, y1 - y0); if (l < 1e-5) continue; const nz = -(y1 - y0) / l, ny = (z1 - z0) / l; for (let j = 0; j < S; j++) { const f = t => [cos(t), ny * sin(t), nz * sin(t)], a = f(j / S * TAU), b = f((j + 1) / S * TAU), P = (n, y, z) => [n[0] * R, y + n[1] * R, z + n[2] * R]; tri(m, P(a, y0, z0), P(b, y0, z0), P(b, y1, z1), a, b, b); tri(m, P(a, y0, z0), P(b, y1, z1), P(a, y1, z1), a, b, a); } } metti(m, ORO, 1, .15, 'carrello'); }
  } else { const [M, A, B] = MARCHIO; metti(estruso(M, -.2, .2), [1, 1, 1], 0, .28, 'marchio', { logo: 2 }); metti(estruso(B, -.2, .2, estruso(A, -.2, .2)), [194 / 255, 149 / 255, 54 / 255], 0, .28, 'marchio', { logo: 2 }); }
  metti({ p: [-30, -.32, -30, -30, -.32, 30, 30, -.32, 30, -30, -.32, -30, 30, -.32, 30, 30, -.32, -30], n: Array(6).fill([0, 1, 0]).flat() }, [0, 0, 0], 0, 1, 'fermo', { suolo: targa ? 1 : 2 });

  // Programmi. Marchio e logo escono con i colori ufficiali, senza che le luci li cambino
  const prog = (v, f) => { const p = gl.createProgram(); for (const [t, s] of [[gl.VERTEX_SHADER, v], [gl.FRAGMENT_SHADER, f]]) { const h = gl.createShader(t); gl.shaderSource(h, '#version 300 es\nprecision highp float;' + s); gl.compileShader(h); gl.attachShader(p, h); } gl.bindAttribLocation(p, 0, 'p'); gl.bindAttribLocation(p, 1, 'n'); gl.linkProgram(p); if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw Error(gl.getProgramInfoLog(p) || 'programma'); return new Proxy({}, { get: (c, k) => k === 'usa' ? () => gl.useProgram(p) : c[k] ??= gl.getUniformLocation(p, k) }); };
  let vero, ombra;
  try {
    ombra = prog('in vec3 p;uniform mat4 M,L;void main(){gl_Position=L*M*vec4(p,1);}', 'void main(){}');
    vero = prog('in vec3 p,n;uniform mat4 M,V,L;out vec3 w,k;out vec4 o;void main(){vec4 q=M*vec4(p,1);w=q.xyz;k=mat3(M)*n;o=L*vec4(q.xyz+normalize(k)*.03,1);gl_Position=V*q;}', `in vec3 w,k;in vec4 o;uniform vec3 E,C,S;uniform float A,R,G;uniform sampler2D U;uniform vec4 Q;uniform highp sampler2DShadow T;out vec4 f;
float box(float v,float a,float b,float s){return smoothstep(a-s,a+s,v)*(1.-smoothstep(b-s,b+s,v));}
vec3 cielo(vec3 r,float g){float s=.05+g*.5;vec3 c=mix(vec3(.012,.05,.032),vec3(.05,.2,.14),smoothstep(-.4,.7,r.y));
 c+=vec3(1.,.98,.94)*2.6*box(r.y,.42,.86,s)*box(r.x,-.75,.35,s+.05);c+=vec3(.8,1.,.95)*1.5*box(r.x,.55,.9,s)*box(r.y,-.1,.6,s+.1);c+=vec3(1.,.82,.5)*.9*box(r.x,-1.,-.72,s)*box(r.y,-.25,.5,s+.1);c+=vec3(.75,.95,.85)*.5*box(r.z,.6,1.1,s+.1)*box(r.y,-.2,.3,s+.1);return c/(1.+g*.7);}
void main(){vec3 q=o.xyz/o.w*.5+.5;float l=0.;for(int i=-2;i<=2;i++)for(int j=-2;j<=2;j++)l+=texture(T,vec3(q.xy+vec2(i,j)*.0011,q.z-.0012));l/=25.;
 if(G>.5){float d=length(w.xz-vec2(.4,-.6));f=vec4(0,.03,.015,1)*(1.-l)*.6*smoothstep(8.,3.,d);float c=box(w.x,-2.6,3.9,.5)*box(w.z,-3.,1.6,.5)*step(G,1.5);f=max(f,vec4(0,.02,.01,1)*c*.55);return;}
 vec3 D=C;float m=A;vec4 z=vec4(0);if(G<-.5&&G>-1.5&&w.y>.19&&w.y<.21){vec2 u=(w.xz-Q.xy)/Q.zw;vec4 t=texture(U,u)*step(0.,u.x)*step(u.x,1.)*step(0.,u.y)*step(u.y,1.);z=t;D=pow(t.rgb+pow(C,vec3(.4545))*(1.-t.a),vec3(2.2));m=A*(1.-t.a);}vec3 n=normalize(k),v=normalize(E-w);if(dot(n,v)<0.)n=-n;vec3 r=reflect(-v,n),h=normalize(v+S);float nl=max(dot(n,S),0.)*l,fr=pow(1.-max(dot(n,v),0.),5.);
 vec3 F=mix(vec3(.04),D,m);F+=(1.-F)*fr*(1.-R)*.7;float e=mix(900.,24.,sqrt(R)),sp=pow(max(dot(n,h),0.),e)*(e+8.)/40.*l;
 vec3 c=cielo(r,R)*F*mix(.62,1.,l)+D*(1.-m)*(nl*2.4+cielo(n,1.)*.9)+D*m*(nl*.28+.05)+F*sp*nl*1.2;
 c*=mix(.55,1.,smoothstep(-.3,1.,w.y+n.y*.4));c=c*(2.51*c+.03)/(c*(2.43*c+.59)+.14);f=vec4(pow(clamp(c,0.,1.),vec3(.4545)),1);
 if(G<-1.5)f.rgb=C*mix(.5,1.,pow(max(dot(n,v),0.),.6));else f.rgb=f.rgb*(1.-z.a)+z.rgb;}`);
  } catch (e) { console.warn('3D non disponibile:', e.message); return null; }
  for (const z of pezzi) { z.vao = gl.createVertexArray(); gl.bindVertexArray(z.vao); [z.m.p, z.m.n].forEach((d, i) => { gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer()); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(d), gl.STATIC_DRAW); gl.enableVertexAttribArray(i); gl.vertexAttribPointer(i, 3, gl.FLOAT, false, 0, 0); }); z.quanti = z.m.p.length / 3; delete z.m; }
  const LATO = 2048, tex = gl.createTexture(), fb = gl.createFramebuffer(); gl.bindTexture(gl.TEXTURE_2D, tex); gl.texStorage2D(gl.TEXTURE_2D, 1, gl.DEPTH_COMPONENT24, LATO, LATO); for (const [k, v] of [[gl.TEXTURE_COMPARE_MODE, gl.COMPARE_REF_TO_TEXTURE], [gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]]) gl.texParameteri(gl.TEXTURE_2D, k, v);
  gl.bindFramebuffer(gl.FRAMEBUFFER, fb); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.TEXTURE_2D, tex, 0); gl.drawBuffers([gl.NONE]); gl.readBuffer(gl.NONE); gl.enable(gl.DEPTH_TEST);
  const logo = gl.createTexture(), img = new Image(); gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, logo); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(4));
  img.onload = () => { gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true); gl.bindTexture(gl.TEXTURE_2D, logo); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img); gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE); const an = gl.getExtension('EXT_texture_filter_anisotropic'); if (an) gl.texParameterf(gl.TEXTURE_2D, an.TEXTURE_MAX_ANISOTROPY_EXT, 8); if (!id) disegna(tempo); }; if (targa) img.src = targa;
  // Matrici, per colonne
  const per = (a, b) => { const o = new Float32Array(16); for (let i = 0; i < 4; i++) for (let j = 0; j < 4; j++) for (let k = 0; k < 4; k++) o[i * 4 + j] += a[k * 4 + j] * b[i * 4 + k]; return o; }, norma = v => { const l = hypot(...v); return v.map(x => x / l); }, X = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]], D = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
  const guarda = (e, c) => { const z = norma(e.map((v, i) => v - c[i])), x = norma(X([0, 1, 0], z)), y = X(z, x); return [x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0, -D(x, e), -D(y, e), -D(z, e), 1]; }, ruota = (a, x, y, z) => [1, 0, 0, 0, 0, cos(a), sin(a), 0, 0, -sin(a), cos(a), 0, x, y, z, 1];
  const SOLE = norma([-.35, 1, .55]), LU = per([1 / 5.2, 0, 0, 0, 0, 1 / 5.2, 0, 0, 0, 0, -2 / 24, 0, 0, 0, -1, 1], guarda(SOLE.map((v, i) => v * 12 + [.4, .8, -.5][i]), [.4, .8, -.5]));
  let id = 0, prima = 0, fini = 1, media = 16, conta = 0, tempo = 0, mx = 0, mxv = 0;
  const muovi = e => { const r = canvas.getBoundingClientRect(); mx = (e.clientX - r.left) / r.width - .5; }; addEventListener('pointermove', muovi, { passive: true });
  function disegna(t) {
    const dpr = min(devicePixelRatio || 1, 2) * fini, W = canvas.clientWidth, H = canvas.clientHeight; if (!W || !H) return; const w = Math.round(W * dpr), h = Math.round(H * dpr); if (canvas.width !== w || canvas.height !== h) { canvas.width = w; canvas.height = h; }
    mxv += (mx - mxv) * .05; const th = t * .55, gira = th - .42 * sin(2 * th);   // rallenta quando è di fronte
    const giroB = t * 2.1, xg = -.12 + .66 * (2 / PI) * Math.asin(sin(t * .32)) * .98, a = targa ? -.72 + .13 * sin(t * .21) + mxv * .35 : mxv * .3, stretto = W < 701, medio = !stretto && W < 1200, dist = targa ? stretto ? 13.8 : 11.2 : stretto ? 11 : medio ? 12.5 : 9.5, c = targa ? [.35, 1.35, -.55] : [0, 1.02, 0], E = [c[0] + dist * sin(a) * .93, c[1] + dist * (targa ? .36 : .14), c[2] + dist * cos(a) * .93];
    const asp = W / H, f = stretto ? 1 / Math.tan(.29 * max(1, .62 / asp)) : 1 / Math.tan(.2), ox = stretto ? 0 : medio ? targa ? .54 : .66 : .47, oy = stretto ? targa ? -.27 : -.36 : targa ? .03 : 0, V = per([f / asp, 0, 0, 0, 0, f, 0, 0, -ox, -oy, -1.004, -1, 0, 0, -.2, 0], guarda(E, c));
    const M = z => z.moto === 'marchio' ? [cos(gira), 0, -sin(gira), 0, 0, 1, 0, 0, sin(gira), 0, cos(gira), 0, 0, 1.2 + .06 * sin(t), 0, 1] : z.moto === 'bobina' ? ruota(giroB, 0, Y, 0) : z.moto === 'carrello' ? ruota(0, xg, 0, 0) : z.moto === 'puleggia' ? ruota(giroB * RB / z.P.r * z.P.s, xg, z.P.y, z.P.z) : ruota(0, 0, 0, 0);
    gl.bindFramebuffer(gl.FRAMEBUFFER, fb); gl.viewport(0, 0, LATO, LATO); gl.clear(gl.DEPTH_BUFFER_BIT); ombra.usa(); gl.uniformMatrix4fv(ombra.L, false, LU); for (const z of pezzi) if (!z.suolo) { gl.uniformMatrix4fv(ombra.M, false, M(z)); gl.bindVertexArray(z.vao); gl.drawArrays(gl.TRIANGLES, 0, z.quanti); }
    gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.viewport(0, 0, w, h); gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); vero.usa(); gl.uniformMatrix4fv(vero.V, false, V); gl.uniformMatrix4fv(vero.L, false, LU); gl.uniform3fv(vero.E, E); gl.uniform3fv(vero.S, SOLE); gl.uniform1i(vero.T, 0); gl.uniform1i(vero.U, 1); gl.uniform4f(vero.Q, TX[0], TZ[0], TX[1] - TX[0], TZ[1] - TZ[0]);
    for (const z of pezzi) { gl.uniformMatrix4fv(vero.M, false, M(z)); gl.uniform3fv(vero.C, z.colore); gl.uniform1f(vero.A, z.metallo); gl.uniform1f(vero.R, z.ruvido); gl.uniform1f(vero.G, z.suolo || -(z.logo || 0)); gl.bindVertexArray(z.vao); gl.drawArrays(gl.TRIANGLES, 0, z.quanti); }
  }
  // Sui dispositivi lenti si abbassa la definizione, non la fluidità
  const passo = o => { media += (min(200, o - prima) - media) * .08; if (++conta > 25 && media > 30 && fini > .5) { fini *= .75; conta = 0; } tempo += min(.05, (o - prima) / 1000); prima = o; disegna(tempo); id = requestAnimationFrame(passo); };
  return { parti() { if (!id) { prima = performance.now(); media = 16; conta = 0; id = requestAnimationFrame(passo); } }, ferma() { cancelAnimationFrame(id); id = 0; }, disegna: t => disegna(tempo = t ?? tempo) };
}

{
  const fascia = document.querySelector('.apertura'), sfondi = [...fascia.querySelectorAll('.sfondo')], comandi = fascia.querySelector('.comandi'), [pausa, ...scelte] = [...comandi.querySelectorAll('button')].reverse(), viste = scelte.reverse(), pronte = [];
  let ora = 0, gira = !matchMedia('(prefers-reduced-motion:reduce)').matches, visibile = true, timer;
  const anima = () => pronte.forEach((m, i) => m && (i === ora && visibile && gira ? m.parti() : m.ferma()));
  // Senza 3D (o se si interrompe) resta la foto e i pulsanti spariscono
  const via = () => { pronte.forEach(m => m?.ferma()); pronte[1] = pronte[2] = null; comandi.hidden = true; gira = false; mostra(0); };
  function mostra(k) {
    if (k && pronte[k] === undefined) { const c = sfondi[k].querySelector('canvas'); pronte[k] = macchina(c, c.dataset.logo); if (!pronte[k]) return via(); c.addEventListener('webglcontextlost', via); }
    ora = k; sfondi.forEach((x, i) => x.classList.toggle('vivo', i === k)); viste.forEach((b, i) => b.setAttribute('aria-pressed', i === k)); pronte[k]?.disegna(); anima(); turno();
  }
  // Chi sta scrivendo nella ricerca non viene disturbato
  function turno() { clearTimeout(timer); if (gira) timer = setTimeout(() => { if (!visibile || document.hidden || fascia.querySelector('.cerca')?.contains(document.activeElement)) return turno(); let k = ora; do k = (k + 1) % viste.length; while (viste[k].hidden); mostra(k); }, ora ? 11000 : 6000); }
  const scritta = () => pausa.textContent = gira ? 'Ferma' : 'Anima';
  viste.forEach((b, i) => b.onclick = () => mostra(i));
  pausa.onclick = () => { gira = !gira; scritta(); anima(); turno(); };
  new IntersectionObserver(e => { visibile = e[0].isIntersecting; anima(); }).observe(fascia);
  addEventListener('resize', () => pronte[ora]?.disegna());
  scritta(); turno();
}

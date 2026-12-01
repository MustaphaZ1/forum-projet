const c = document.getElementById('c'), ctx = c.getContext('2d');
const radar = document.getElementById('radar'), rCtx = radar.getContext('2d');
const menu = document.getElementById('menu'), promptEl = document.getElementById('prompt'), crossEl = document.getElementById('cross');

let W = c.width = innerWidth, H = c.height = innerHeight;
onresize = () => { W = c.width = innerWidth; H = c.height = innerHeight; };

let p = { x: 11.5, y: 12.0, vx: 0, vy: 0, dir: 0, pitch: 0 };
let keys = {}, play = false, bob = 0, waveWaiting = false, zIdCounter = 0;
let hp = 100, score = 200, round = 1, zombies = [], drops = [], corpses = [], particles = [];
let lastHit = 0, lastT = performance.now(), targetDoor = null;

menu.onclick = () => { if (hp <= 0) location.reload(); c.requestPointerLock(); };
document.onpointerlockchange = () => { play = (document.pointerLockElement === c); menu.style.display = play ? 'none' : 'flex'; };
document.onmousemove = e => {
  if (!play) return;
  p.dir += e.movementX * 0.0028;
  p.pitch = Math.max(-H * 0.35, Math.min(H * 0.35, p.pitch - e.movementY * 0.85));
};
onmousedown = e => { if (e.button === 0 && play) { isFiring = true; tryShoot(); } };
onmouseup = e => { if (e.button === 0) isFiring = false; };
onkeyup = e => { keys[e.code] = false; if (e.code === 'Space') isFiring = false; };

onkeydown = e => {
  keys[e.code] = true;
  if (!play) return;
  if (e.code === 'Space') { isFiring = true; tryShoot(); }
  if (e.code === 'KeyR') reload();
  if (e.code === 'KeyF' && targetDoor && score >= 750) {
    score -= 750; worldMap[targetDoor.y][targetDoor.x] = 0; playSound('buy'); updateHUD();
  }
  if (e.code === 'Digit1' || e.code === 'Numpad1') buyOrEquip('shotgun', 500, 'p-shotgun', '');
  if (e.code === 'Digit2' || e.code === 'Numpad2') buyOrEquip('smg', 1000, 'p-smg', '');
  if (e.code === 'Digit3' || e.code === 'Numpad3') buyOrEquip('rifle', 2000, 'p-rifle', '');
  if ((e.code === 'Digit4' || e.code === 'Numpad4') && score >= 300 && hp < 100) {
    score -= 300; hp = Math.min(100, hp + 50); playSound('buy'); updateHUD();
  }
};

function updateHUD() {
  document.getElementById('s').innerText = score;
  document.getElementById('h').innerText = hp;
  document.getElementById('r').innerText = round;
  document.getElementById('w-name').innerText = curW.name;
  document.getElementById('ammo').innerText = reloading ? "..." : curW.ammo;
  document.getElementById('max-ammo').innerText = curW.max;
}

function spawnWave() {
  waveWaiting = false;
  const allSpots = [
    {x:10,y:2}, {x:13,y:2}, {x:10,y:21}, {x:13,y:21},
    {x:2,y:3}, {x:2,y:20}, {x:6,y:12},
    {x:21,y:3}, {x:21,y:20}, {x:17,y:12}
  ];

  let validSpots = allSpots.filter(s => {
    let dist = Math.hypot(s.x - p.x, s.y - p.y);
    if (s.x < 8 && worldMap !== 0) return false;
    if (s.x > 15 && worldMap !== 0) return false;
    return dist > 8.5;
  });
  if (validSpots.length === 0) validSpots = [{x:11, y:2}];

  let count = 4 + round * 2;
  for (let i = 0; i < count; i++) {
    let s = validSpots[i % validSpots.length];
    let isRunner = (round >= 4 && Math.random() < 0.25);
    let baseSpd = round === 1 ? 0.65 : (round === 2 ? 0.85 : (isRunner ? 2.0 + Math.min(1.1, round * 0.08) : 1.05 + Math.min(1.0, round * 0.07)));
    let maxHp = isRunner ? 1 + Math.floor(round * 0.4) : 2 + Math.floor(round * 0.7);
    zombies.push({
      id: zIdCounter++,
      x: s.x + (Math.random() - 0.5) * 1.2, y: s.y + (Math.random() - 0.5) * 1.2,
      hp: maxHp, maxHp: maxHp, spd: baseSpd, hit: 0, runner: isRunner,
      limping: false, limpPhase: Math.random() * 6, strafeDir: (Math.random() < 0.5 ? 1 : -1)
    });
  }
}

updateHUD(); spawnWave();

function loop(now) {
  requestAnimationFrame(loop);
  let dt = Math.min((now - lastT) / 1000, 0.1); lastT = now;

  if (play) {
    if (instaKillTimer > 0) instaKillTimer -= dt;
    if (isFiring && (curW === weapons.smg || curW === weapons.rifle)) tryShoot();

    if (keys.ArrowLeft) p.dir -= 2.6 * dt;
    if (keys.ArrowRight) p.dir += 2.6 * dt;

    let hitInfo = getTargetZone(0, curW.spread);
    if (hitInfo) {
      crossEl.style.borderColor = hitInfo.zone === 'head' ? '#ffdd00' : (hitInfo.zone === 'legs' ? '#ff8800' : '#ff2222');
      crossEl.style.transform = hitInfo.zone === 'head' ? 'translate(-50%,-50%) scale(1.35)' : 'translate(-50%,-50%) scale(1.15)';
    } else {
      crossEl.style.borderColor = 'rgba(255,255,255,0.85)';
      crossEl.style.transform = 'translate(-50%,-50%) scale(1)';
    }

    let accel = (keys.ShiftLeft || keys.ShiftRight) ? 42.0 : 28.0;
    let mx = 0, my = 0;
    if (keys.KeyW || keys.ArrowUp) { mx += Math.cos(p.dir); my += Math.sin(p.dir); }
    if (keys.KeyS || keys.ArrowDown) { mx -= Math.cos(p.dir); my -= Math.sin(p.dir); }
    if (keys.KeyA) { mx += Math.sin(p.dir); my -= Math.cos(p.dir); }
    if (keys.KeyD) { mx -= Math.sin(p.dir); my += Math.cos(p.dir); }

    let len = Math.hypot(mx, my);
    if (len > 0) { p.vx += (mx / len) * accel * dt; p.vy += (my / len) * accel * dt; }
    p.vx -= p.vx * 7.5 * dt; p.vy -= p.vy * 7.5 * dt;

    let curSpeed = Math.hypot(p.vx, p.vy);
    if (curSpeed > 0.1) {
      bob += dt * curSpeed * 2.2;
      let nx = p.x + p.vx * dt, ny = p.y + p.vy * dt;
      if (worldMap[Math.floor(p.y)][Math.floor(nx + Math.sign(p.vx) * 0.25)] === 0) p.x = nx; else p.vx = 0;
      if (worldMap[Math.floor(ny + Math.sign(p.vy) * 0.25)][Math.floor(p.x)] === 0) p.y = ny; else p.vy = 0;
    }

    let checkX = Math.floor(p.x + Math.cos(p.dir) * 1.3), checkY = Math.floor(p.y + Math.sin(p.dir) * 1.3);
    targetDoor = (worldMap[checkY] && worldMap[checkY][checkX] === 3) ? { x: checkX, y: checkY } : null;
    promptEl.innerText = "Appuyez sur [F] pour déblayer la barricade (750 pts)";
    promptEl.style.display = targetDoor ? 'block' : 'none';

    for (let i = drops.length - 1; i >= 0; i--) {
      let d = drops[i]; d.life -= dt;
      if (Math.hypot(d.x - p.x, d.y - p.y) < 0.85) {
        playSound('bonus');
        if (d.type === 'ammo') { Object.values(weapons).forEach(w => w.ammo = w.max); showBanner("MUNITIONS TROUVÉES !", "#0f0"); }
        if (d.type === 'insta') { instaKillTimer = 12; showBanner("RAGE DE SURVIE (12s) !", "#fd0"); }
        if (d.type === 'heal') { hp = Math.min(100, hp + 40); showBanner("BANDAGES APPLIQUÉS +40% !", "#f44"); }
        updateHUD(); drops.splice(i, 1);
      } else if (d.life <= 0) drops.splice(i, 1);
    }

    for (let i = corpses.length - 1; i >= 0; i--) { corpses[i].life -= dt; if (corpses[i].life <= 0) corpses.splice(i, 1); }
    for (let i = particles.length - 1; i >= 0; i--) {
      let pt = particles[i]; pt.life -= dt;
      pt.x += pt.vx * dt; pt.y += pt.vy * dt; pt.z += pt.vz * dt; pt.vz -= 9.8 * dt;
      if (pt.z < -0.45) { pt.z = -0.45; pt.vx *= 0.4; pt.vy *= 0.4; }
      if (pt.life <= 0) particles.splice(i, 1);
    }

    zombies.forEach((z, idx) => {
      if (z.hit > 0) z.hit--;
      if (z.limping) z.limpPhase += dt * 7;
      let dx = p.x - z.x, dy = p.y - z.y, d = Math.hypot(dx, dy);
      let sepX = 0, sepY = 0;
      zombies.forEach((other, oIdx) => {
        if (idx !== oIdx) {
          let odx = z.x - other.x, ody = z.y - other.y, od = Math.hypot(odx, ody);
          if (od < 0.7 && od > 0.01) { sepX += (odx / od) * 0.8; sepY += (ody / od) * 0.8; }
        }
      });

      if (d > 0.7) {
        let moveX = (dx / d) + sepX * 0.5, moveY = (dy / d) + sepY * 0.5;
        let mLen = Math.hypot(moveX, moveY);
        let effSpd = z.limping ? z.spd * (0.6 + 0.4 * Math.abs(Math.sin(z.limpPhase))) : z.spd;
        let vx = (moveX / mLen) * effSpd * dt, vy = (moveY / mLen) * effSpd * dt;
        if (worldMap[Math.floor(z.y)][Math.floor(z.x + vx + Math.sign(vx)*0.2)] === 0) z.x += vx;
        else z.y += z.strafeDir * effSpd * 0.7 * dt;
        if (worldMap[Math.floor(z.y + vy + Math.sign(vy)*0.2)][Math.floor(z.x)] === 0) z.y += vy;
        else z.x += z.strafeDir * effSpd * 0.7 * dt;
      } else if (now - lastHit > 1100) {
        hp -= 20; lastHit = now; playSound('zombie_hit'); updateHUD();
        document.getElementById('damage-flash').style.background = 'rgba(255,0,0,0.4)';
        setTimeout(() => document.getElementById('damage-flash').style.background = 'rgba(255,0,0,0)', 120);
        if (hp <= 0) {
          document.getElementById('title').innerText = "VOUS AVEZ ÉTÉ DÉVORÉ !";
          document.getElementById('msg').innerText = "Ressources : " + score + " | Vague : " + round + " - Cliquez pour retenter";
          document.exitPointerLock();
        }
      }
    });

    if (zombies.length === 0 && !waveWaiting) {
      waveWaiting = true; round++;
      showBanner("NOUVELLE HORDE (VAGUE " + round + ") DANS 4s...", "#e67e22");
      playSound('reload');
      setTimeout(() => { updateHUD(); spawnWave(); }, 4000);
    }
  }

  // --- CIEL D'ORAGE CRÉPUSCULAIRE ET SOL BITUME HUMIDE ---
  let horizon = H / 2 + p.pitch;
  let sky = ctx.createLinearGradient(0, 0, 0, Math.max(1, horizon));
  sky.addColorStop(0, '#090b0e'); sky.addColorStop(0.6, '#1c2226'); sky.addColorStop(1, '#2c3336');
  ctx.fillStyle = sky; ctx.fillRect(0, 0, W, Math.max(0, horizon));

  let flr = ctx.createLinearGradient(0, Math.max(0, horizon), 0, H);
  flr.addColorStop(0, '#121412'); flr.addColorStop(1, '#262926');
  ctx.fillStyle = flr; ctx.fillRect(0, Math.max(0, horizon), W, H - Math.max(0, horizon));

  // --- RAYCASTING HD 128x128 AVEC ÉCLAIRAGE LAMPE TORCHE ---
  const rays = 320, fov = Math.PI / 3, zBuf = [], stripW = Math.ceil(W / rays);
  for (let i = 0; i < rays; i++) {
    let ra = (p.dir - fov / 2) + (i / rays) * fov, rdx = Math.cos(ra), rdy = Math.sin(ra);
    let mx = Math.floor(p.x), my = Math.floor(p.y), ddx = Math.abs(1 / rdx), ddy = Math.abs(1 / rdy);
    let sx, sy, sdx, sdy, hit = 0, side;
    if (rdx < 0) { sx = -1; sdx = (p.x - mx) * ddx; } else { sx = 1; sdx = (mx + 1 - p.x) * ddx; }
    if (rdy < 0) { sy = -1; sdy = (p.y - my) * ddy; } else { sy = 1; sdy = (my + 1 - p.y) * ddy; }
    while (hit === 0) {
if (sdx < sdy) { sdx += ddx; mx += sx; side = 0; } else { sdy += ddy; my += sy; side = 1; }
if (worldMap[my] && worldMap[my][mx] > 0) hit = worldMap[my][mx];
}
let pwd = (side === 0) ? (sdx - ddx) : (sdy - ddy); zBuf[i] = pwd;
let lh = Math.floor(H / pwd), ds = Math.floor(horizon - lh / 2);
let wx = (side === 0) ? p.y + pwd * rdy : p.x + pwd * rdx; wx -= Math.floor(wx);
let tx = Math.floor(wx * TEX_SIZE);
// Faisceau de lampe torche plus lumineux au centre de l'écran
let centerFactor = 1 - Math.abs((i / rays) - 0.5) * 0.7;
let sh = Math.max(0.12, (1 - pwd / 18) * centerFactor) * (side === 1 ? 0.78 : 1);
let tex = textures[hit] || textures;
for (let ty = 0; ty < TEX_SIZE; ty += 4) {
let idx = (ty * TEX_SIZE + tx) * 4;
ctx.fillStyle = `rgb(${tex[idx]*sh|0},${tex[idx+1]*sh|0},${tex[idx+2]*sh|0})`;
ctx.fillRect(i * stripW, ds + (ty / TEX_SIZE) * lh, stripW, Math.ceil((4 / TEX_SIZE) * lh));
}
}
let ents = [
...corpses.map(cp => ({ ...cp, k: 'c' })),
...zombies.map(z => ({ ...z, k: 'z' })),
...drops.map(d => ({ ...d, k: 'd' })),
...particles.map(pt => ({ ...pt, k: 'p' }))
].sort((a, b) => Math.hypot(b.x - p.x, b.y - p.y) - Math.hypot(a.x - p.x, a.y - p.y));
ents.forEach(e => {
let dx = e.x - p.x, dy = e.y - p.y, d = Math.hypot(dx, dy), a = Math.atan2(dy, dx) - p.dir;
while (a > Math.PI) a -= Math.PI * 2; while (a < -Math.PI) a += Math.PI * 2;
if (Math.abs(a) < fov / 1.4 && d > 0.3) {
let sx = (0.5 + a / fov) * W, sh = H / d, sw = sh * 0.45, ri = Math.floor((sx / W) * rays);
if (ri >= 0 && ri < rays && zBuf[ri] > d) {
let top = horizon - sh / 2;
if (e.k === 'z') drawZombieSprite(ctx, sx, top, sh, sw, e, now);
else if (e.k === 'c') drawCorpseSprite(ctx, sx, horizon, sh, e);
else if (e.k === 'p') {
ctx.fillStyle = '#8a0808';
ctx.fillRect(sx, horizon - e.z * sh, Math.max(2, e.size / d), Math.max(2, e.size / d));
} else {
let bd = Math.sin(now * 0.005) * 10;
ctx.fillStyle = e.type === 'ammo' ? '#2ecc71' : (e.type === 'insta' ? '#f1c40f' : '#e74c3c');
ctx.fillRect(sx - sw * 0.2, top + sh * 0.55 + bd, sw * 0.4, sh * 0.25);
}
}
}
});
if (recoil > 0) recoil -= 2.5;
let bx = Math.cos(bob) * 10, by = Math.abs(Math.sin(bob)) * 10;
if (flash > 0) flash--;
drawFPSWeapon(ctx, W, H, curW, bx, by, recoil, flash, reloading);
// Vignettage sombre autour de l'écran (effet immersion / lampe torche)
let vig = ctx.createRadialGradient(W / 2, H / 2, H * 0.3, W / 2, H / 2, W * 0.65);
vig.addColorStop(0, 'rgba(0,0,0,0)');
vig.addColorStop(1, 'rgba(0,0,0,0.65)');
ctx.fillStyle = vig;
ctx.fillRect(0, 0, W, H);
rCtx.clearRect(0, 0, 150, 150);
for (let y = 0; y < MAP_SIZE; y++) {
for (let x = 0; x < MAP_SIZE; x++) {
if (worldMap[y][x] > 0) {
rCtx.fillStyle = worldMap[y][x] === 3 ? '#c87d32' : '#555';
rCtx.fillRect(75 + (x - p.x) * 6, 75 + (y - p.y) * 6, 6, 6);
}
}
}
zombies.forEach(z => { rCtx.fillStyle = z.runner ? '#fd0' : '#f22'; rCtx.fillRect(73 + (z.x - p.x) * 6, 73 + (z.y - p.y) * 6, 4, 4); });
rCtx.fillStyle = '#0f0'; rCtx.beginPath(); rCtx.arc(75, 75, 4, 0, 7); rCtx.fill();
rCtx.strokeStyle = '#0f0'; rCtx.beginPath(); rCtx.moveTo(75, 75); rCtx.lineTo(75 + Math.cos(p.dir) * 14, 75 + Math.sin(p.dir) * 14); rCtx.stroke();
}
requestAnimationFrame(loop);
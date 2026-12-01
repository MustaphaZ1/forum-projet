const weapons = {
  pistol:  { name: "PISTOLET 9MM", dmg: 1, ammo: 8, max: 8, rate: 240, spread: 0.05, pellets: 1, knockback: 0.45, legPower: 0.45, snd: 'shoot' },
  shotgun: { name: "FUSIL A POMPE", dmg: 2, ammo: 6, max: 6, rate: 650, spread: 0.15, pellets: 5, knockback: 1.3, legPower: 0.95, snd: 'shotgun', unlocked: false },
  smg:     { name: "MITRAILLETTE MP5", dmg: 1, ammo: 32, max: 32, rate: 95, spread: 0.065, pellets: 1, knockback: 0.28, legPower: 0.35, snd: 'shoot', unlocked: false },
  rifle:   { name: "FUSIL D'ASSAUT M4", dmg: 3, ammo: 30, max: 30, rate: 130, spread: 0.04, pellets: 1, knockback: 0.65, legPower: 0.85, snd: 'shotgun', unlocked: false }
};

let curW = weapons.pistol, lastShot = 0, reloading = false, isFiring = false;
let recoil = 0, flash = 0, instaKillTimer = 0;

function buyOrEquip(key, cost, elId, tag) {
  let w = weapons[key];
  if (w.unlocked) { curW = w; reloading = false; updateHUD(); return; }
  if (score >= cost) {
    score -= cost; w.unlocked = true; curW = w; reloading = false;
    let el = document.getElementById(elId);
    el.innerText = "ÉQUIPÉ " + tag; el.style.color = "#4f4";
    playSound('buy'); updateHUD();
  }
}

function reload() {
  if (reloading || curW.ammo === curW.max) return;
  reloading = true; playSound('reload'); updateHUD();
  setTimeout(() => { curW.ammo = curW.max; reloading = false; updateHUD(); }, 850);
}

function showBanner(text, color = '#ffdd00') {
  let b = document.getElementById('bonus-banner');
  b.innerText = text; b.style.color = color; b.style.opacity = 1;
  setTimeout(() => b.style.opacity = 0, 1800);
}

function triggerHitmarker(zone) {
  const hm = document.getElementById('hitmarker');
  if (!hm) return;
  hm.style.color = zone === 'head' ? '#ffdd00' : (zone === 'legs' ? '#ff8800' : '#ff3333');
  hm.style.transform = zone === 'head'
    ? 'translate(-50%, -50%) rotate(45deg) scale(1.45)'
    : 'translate(-50%, -50%) rotate(45deg) scale(1.0)';
  hm.style.opacity = 1;
  clearTimeout(hm.timer);
  hm.timer = setTimeout(() => { hm.style.opacity = 0; }, 140);
}

function getTargetZone(angleOffset = 0, maxSpread = 0.05) {
  let bestTarget = null, bestDist = 99, hitZone = null;

  zombies.forEach(z => {
    let dx = z.x - p.x, dy = z.y - p.y, d = Math.hypot(dx, dy);
    let a = Math.atan2(dy, dx) - (p.dir + angleOffset);
    while (a > Math.PI) a -= Math.PI * 2;
    while (a < -Math.PI) a += Math.PI * 2;

    let hitAngle = Math.min(0.24, (0.30 / d) + maxSpread * 0.5);
    if (Math.abs(a) < hitAngle && d < bestDist && !isWallBetween(p.x, p.y, z.x, z.y)) {
      let sh = H / d;
      let sc = z.runner ? 0.85 : 1.0;
      let horizon = H / 2 + p.pitch;
      let zTop = horizon - sh / 2 + sh * (1 - sc);
      let zHeight = sh * sc;
      let aimY = H / 2;

      if (aimY >= zTop - 10 && aimY <= zTop + zHeight + 10) {
        let relY = (aimY - zTop) / zHeight;
        bestDist = d;
        bestTarget = z;
        if (relY < 0.33) hitZone = 'head';
        else if (relY > 0.66) hitZone = 'legs';
        else hitZone = 'body';
      }
    }
  });
  return bestTarget ? { zombie: bestTarget, zone: hitZone } : null;
}

function isWallBetween(x1, y1, x2, y2) {
  let dist = Math.hypot(x2 - x1, y2 - y1);
  let steps = Math.floor(dist * 4);
  for (let i = 1; i < steps; i++) {
    let tx = Math.floor(x1 + (x2 - x1) * (i / steps));
    let ty = Math.floor(y1 + (y2 - y1) * (i / steps));
    if (worldMap[ty] && worldMap[ty][tx] > 0) return true;
  }
  return false;
}

function spawnBlood(x, y, count, isHeadshot) {
  for (let i = 0; i < count; i++) {
    particles.push({
      x: x, y: y,
      vx: (Math.random() - 0.5) * 3.5,
      vy: (Math.random() - 0.5) * 3.5,
      z: isHeadshot ? 0.35 : 0.05,
      vz: Math.random() * 2.5 + 1,
      life: 0.6 + Math.random() * 0.4,
      size: isHeadshot ? 6 : 4
    });
  }
}

function tryShoot() {
  let now = performance.now();
  if (reloading || now - lastShot < curW.rate) return;
  if (curW.ammo <= 0) { playSound('empty'); reload(); return; }

  lastShot = now; curW.ammo--; recoil = 26; flash = 3;
  playSound(curW.snd); updateHUD();

  for (let pellet = 0; pellet < curW.pellets; pellet++) {
    let spreadOffset = (Math.random() - 0.5) * (curW.pellets > 1 ? 0.14 : 0.012);
    let hitInfo = getTargetZone(spreadOffset, curW.spread);

    if (hitInfo) {
      let target = hitInfo.zombie;
      let zone = hitInfo.zone;
      let mult = (zone === 'head') ? 3 : 1;

      triggerHitmarker(zone);
      playSound(zone === 'head' ? 'headshot' : 'hit');
      target.hp -= (instaKillTimer > 0) ? 999 : (curW.dmg * mult);
      target.hit = 6;
      spawnBlood(target.x, target.y, zone === 'head' ? 15 : 5, zone === 'head');

      if (zone === 'legs' && !target.limping && Math.random() < curW.legPower) {
        target.limping = true;
        target.spd *= 0.48;
      }

      let pushX = target.x + Math.cos(p.dir) * curW.knockback;
      let pushY = target.y + Math.sin(p.dir) * curW.knockback;
      if (worldMap[Math.floor(target.y)][Math.floor(pushX)] === 0) target.x = pushX;
      if (worldMap[Math.floor(pushY)][Math.floor(target.x)] === 0) target.y = pushY;

      if (target.hp <= 0) {
        let explodedHead = (zone === 'head');
        if (explodedHead) showBanner("TIR EN PLEINE TÊTE ! +150", "#ffdd00");

        corpses.push({
          x: target.x, y: target.y,
          runner: target.runner,
          headless: explodedHead,
          life: 8.0
        });

        if (Math.random() < 0.22) {
          const types = ['ammo', 'insta', 'heal'];
          drops.push({ x: target.x, y: target.y, type: types[Math.floor(Math.random() * 3)], life: 18 });
        }

        zombies = zombies.filter(z => z !== target);
        score += explodedHead ? 150 : 100;
        updateHUD();
      }
    }
  }
}
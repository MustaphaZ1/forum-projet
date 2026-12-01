// --- GÉNÉRATION DE TEXTURES DE ZOMBIES HAUTE PRÉCISION (64x128) ---
function createZombieTexture(isRunner) {
  const cvs = document.createElement('canvas');
  cvs.width = 64; cvs.height = 128;
  const g = cvs.getContext('2d');

  // 1. Jean / Pantalon déchiré et sale
  g.fillStyle = isRunner ? '#221f26' : '#263240';
  g.fillRect(18, 72, 11, 56);
  g.fillRect(35, 72, 11, 56);
  // Salissures et genoux déchirés
  g.fillStyle = '#14171a';
  g.fillRect(19, 95, 9, 10);
  g.fillRect(36, 102, 9, 12);

  // 2. Torse / Chemise en lambeaux
  g.fillStyle = isRunner ? '#4a2525' : '#4f5952';
  g.fillRect(14, 32, 36, 42);
  // Déchirures et taches de sang séché sur le torse
  g.fillStyle = '#5e1111';
  g.fillRect(20, 42, 14, 18);
  g.fillRect(32, 55, 10, 12);
  g.fillStyle = '#2b332e';
  g.fillRect(14, 66, 8, 8);
  g.fillRect(40, 64, 10, 10);

  // 3. Bras tendus en décomposition
  g.fillStyle = isRunner ? '#735852' : '#6a7a68';
  g.fillRect(6, 35, 8, 36);
  g.fillRect(50, 35, 8, 36);
  // Mains ensanglantées
  g.fillStyle = '#591616';
  g.fillRect(6, 65, 8, 7);
  g.fillRect(50, 65, 8, 7);

  // 4. Tête décomposée, cheveux clairsemés et mâchoire sanglante
  g.fillStyle = isRunner ? '#82655e' : '#768773';
  g.fillRect(20, 6, 24, 25);
  // Cheveux en lambeaux
  g.fillStyle = '#1c1a18';
  g.fillRect(19, 5, 26, 6);
  g.fillRect(19, 11, 3, 9);
  g.fillRect(42, 11, 3, 8);
  // Orbites creuses et yeux vitreux
  g.fillStyle = '#1a1212';
  g.fillRect(23, 14, 6, 5);
  g.fillRect(35, 14, 6, 5);
  g.fillStyle = isRunner ? '#ffaa00' : '#d9d9c3';
  g.fillRect(25, 15, 2, 3);
  g.fillRect(37, 15, 2, 3);
  // Bouche ouverte et sang sur le menton
  g.fillStyle = '#3d0808';
  g.fillRect(26, 23, 12, 6);
  g.fillStyle = '#7a1212';
  g.fillRect(28, 29, 8, 5);

  // 5. Grain organique réaliste sur tout le sprite
  const img = g.getImageData(0, 0, 64, 128);
  for (let i = 0; i < img.data.length; i += 4) {
    if (img.data[i + 3] > 0) {
      let n = (Math.random() - 0.5) * 26;
      img.data[i] = Math.max(0, Math.min(255, img.data[i] + n));
      img.data[i + 1] = Math.max(0, Math.min(255, img.data[i + 1] + n));
      img.data[i + 2] = Math.max(0, Math.min(255, img.data[i + 2] + n));
    }
  }
  g.putImageData(img, 0, 0);
  return cvs;
}

const walkerTex = createZombieTexture(false);
const runnerTex = createZombieTexture(true);

// --- AFFICHAGE DU ZOMBIE TEXTURÉ ---
function drawZombieSprite(ctx, sx, top, sh, sw, z, now) {
  let sc = z.runner ? 0.88 : 1.0;
  let walkSway = Math.sin(now * (z.limping ? 0.004 : 0.007) + z.id) * (sw * 0.07);
  let limpTilt = z.limping ? Math.sin(z.limpPhase) * 0.16 : 0;
  let limpDrop = z.limping ? Math.abs(Math.sin(z.limpPhase)) * (sh * 0.07) : 0;
  let zt = top + sh * (1 - sc) + limpDrop;
  let zh = sh * sc - limpDrop;
  let zw = sw * 1.15;

  ctx.save();
  ctx.translate(sx + walkSway, zt + zh / 2);
  ctx.rotate(limpTilt);

  const tex = z.runner ? runnerTex : walkerTex;
  ctx.drawImage(tex, -zw / 2, -zh / 2, zw, zh);

  // Flash rouge d'impact quand touché
  if (z.hit > 0) {
    ctx.fillStyle = 'rgba(220, 20, 20, 0.45)';
    ctx.fillRect(-zw * 0.35, -zh * 0.45, zw * 0.7, zh * 0.9);
  }
  ctx.restore();

  // Barre de vie fine et discrète
  ctx.fillStyle = 'rgba(0, 0, 0, 0.75)';
  ctx.fillRect(sx - sw * 0.32, zt - 10, sw * 0.64, 4);
  ctx.fillStyle = '#c92a2a';
  ctx.fillRect(sx - sw * 0.32, zt - 10, (sw * 0.64) * (z.hp / z.maxHp), 4);
}

// --- CADAVRE TEXTURÉ AU SOL ---
function drawCorpseSprite(ctx, sx, horizon, sh, cp) {
  ctx.save();
  ctx.globalAlpha = Math.min(1, cp.life / 2.5);
  let floorY = horizon + sh * 0.37;

  // Flaque de sang sombre
  ctx.fillStyle = '#470909';
  ctx.beginPath();
  ctx.ellipse(sx, floorY + sh * 0.1, sh * 0.45, sh * 0.06, 0, 0, Math.PI * 2);
  ctx.fill();

  // Corps couché avec texture
  const tex = cp.runner ? runnerTex : walkerTex;
  ctx.translate(sx, floorY + sh * 0.06);
  ctx.rotate(Math.PI / 2);
  let cropY = cp.headless ? 32 : 6;
  ctx.drawImage(tex, 0, cropY, 64, 128 - cropY, -sh * 0.08, -sh * 0.38, sh * 0.16, sh * 0.72);
  ctx.restore();
}

// --- ARMES FPS MÉTALLIQUES ET BOIS RÉALISTES ---
function drawFPSWeapon(ctx, W, H, curW, bx, by, recoil, flash, reloading) {
  let reloadOffset = reloading ? 85 : 0;
  let wx = W * 0.60 + bx;
  let wy = H * 0.65 + by + recoil + reloadOffset;

  // Flash de tir réaliste
  if (flash > 0) {
    let grad = ctx.createRadialGradient(wx + 28, wy - 15, 5, wx + 28, wy - 15, 55);
    grad.addColorStop(0, 'rgba(255, 240, 180, 0.95)');
    grad.addColorStop(0.5, 'rgba(255, 140, 20, 0.6)');
    grad.addColorStop(1, 'rgba(255, 80, 0, 0)');
    ctx.fillStyle = grad;
    ctx.beginPath(); ctx.arc(wx + 28, wy - 15, 55, 0, Math.PI * 2); ctx.fill();
  }

  // Avant-bras et gant en cuir usé
  ctx.fillStyle = '#3b2f26';
  ctx.fillRect(wx + 14, wy + 72, 54, H * 0.32);
  ctx.fillStyle = '#1f1b18';
  ctx.fillRect(wx + 12, wy + 55, 58, 22);

  if (curW.name === "PISTOLET 9MM") {
    let metal = ctx.createLinearGradient(wx + 10, 0, wx + 46, 0);
    metal.addColorStop(0, '#2a2e33'); metal.addColorStop(0.5, '#6c737d'); metal.addColorStop(1, '#1e2124');
    ctx.fillStyle = metal;
    ctx.fillRect(wx + 14, wy - 10, 28, 72);
    ctx.fillStyle = '#111';
    ctx.fillRect(wx + 23, wy - 15, 10, 6);
  } else if (curW.name === "FUSIL A POMPE") {
    // Crosse et pompe en bois verni veiné
    ctx.fillStyle = '#5c3317';
    ctx.fillRect(wx + 4, wy + 22, 54, 70);
    ctx.fillStyle = '#3d200d';
    ctx.fillRect(wx + 8, wy + 30, 46, 6);
    ctx.fillRect(wx + 8, wy + 44, 46, 6);
    // Double canon acier brossé
    ctx.fillStyle = '#3a4047';
    ctx.fillRect(wx + 12, wy - 32, 16, 56);
    ctx.fillRect(wx + 32, wy - 32, 16, 56);
  } else if (curW.name === "MITRAILLETTE MP5") {
    ctx.fillStyle = '#1c2024';
    ctx.fillRect(wx + 8, wy + 4, 46, 85);
    ctx.fillStyle = '#2d333b';
    ctx.fillRect(wx + 21, wy - 34, 18, 40);
    // Chargeur courbe
    ctx.fillStyle = '#14171a';
    ctx.fillRect(wx - 24, wy + 32, 34, 15);
  } else if (curW.name === "FUSIL D'ASSAUT M4") {
    // Garde-main tactique rail Picatinny
    ctx.fillStyle = '#25292e';
    ctx.fillRect(wx + 6, wy - 8, 50, 92);
    ctx.fillStyle = '#141619';
    ctx.fillRect(wx + 23, wy - 48, 14, 42);
    // Viseur holographique avec point rouge
    ctx.fillStyle = '#1a1d21';
    ctx.fillRect(wx + 14, wy + 12, 32, 22);
    ctx.fillStyle = '#ff2222';
    ctx.fillRect(wx + 28, wy + 20, 4, 4);
  }
}
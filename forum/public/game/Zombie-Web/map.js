const MAP_SIZE = 24;
const worldMap = [];

// 0 = Vide, 1 = Mur Béton, 2 = Pilier Rouillé, 3 = Barricade Bois (750 pts)
for (let y = 0; y < MAP_SIZE; y++) {
  let row = [];
  for (let x = 0; x < MAP_SIZE; x++) {
    let isOuterWall = (x === 0 || y === 0 || x === MAP_SIZE - 1 || y === MAP_SIZE - 1);
    let isInnerWall = (x === 8 || x === 15) && (y > 2 && y < MAP_SIZE - 3);
    let isDoor = ((x === 8 && y === 12) || (x === 15 && y === 12));
    let isPillar = ((x === 4 || x === 11 || x === 19) && (y === 6 || y === 17));

    if (isOuterWall || (isInnerWall && !isDoor)) row.push(1);
    else if (isDoor) row.push(3);
    else if (isPillar) row.push(2);
    else row.push(0);
  }
  worldMap.push(row);
}

// --- GÉNÉRATION DE TEXTURES HAUTE DÉFINITION 128x128 ---
const TEX_SIZE = 128;
const textures = {
  1: new Uint8ClampedArray(TEX_SIZE * TEX_SIZE * 4),
  2: new Uint8ClampedArray(TEX_SIZE * TEX_SIZE * 4),
  3: new Uint8ClampedArray(TEX_SIZE * TEX_SIZE * 4)
};

for (let y = 0; y < TEX_SIZE; y++) {
  for (let x = 0; x < TEX_SIZE; x++) {
    let idx = (y * TEX_SIZE + x) * 4;
    let grain = (Math.random() - 0.5) * 24;
    let grime = Math.sin(x * 0.08) * Math.cos(y * 0.08) * 15;

    // 1. Béton fissuré, humidité au sol et traces de sang séché
    let isCrack = (Math.abs((x * 3 + y * 2) % 97 - 48) < 2 && y > 30 && y < 110);
    let isDamp = y > 95 ? (y - 95) * 0.8 : 0;
    let isBloodStain = (Math.hypot(x - 64, y - 105) < 18 + Math.sin(x * 0.4) * 5);

    let r1 = 78 + grain + grime - isDamp;
    let g1 = 76 + grain + grime - isDamp * 0.7;
    let b1 = 70 + grain + grime - isDamp;
    if (isCrack) { r1 *= 0.45; g1 *= 0.45; b1 *= 0.45; }
    if (isBloodStain) { r1 = 68 + grain * 0.5; g1 = 18; b1 = 18; }

    textures[1][idx] = Math.max(0, Math.min(255, r1));
    textures[1][idx + 1] = Math.max(0, Math.min(255, g1));
    textures[1][idx + 2] = Math.max(0, Math.min(255, b1));
    textures[1][idx + 3] = 255;

    // 2. Tôle d'acier rouillée avec coulures
    let rustStreak = Math.sin(x * 0.25) * 25 + (y * 0.2);
    let isRust = rustStreak > 18;
    let isRivet = (x % 32 === 4 && y % 32 === 4);

    let r2 = isRust ? 105 + grain : 62 + grain;
    let g2 = isRust ? 52 + grain * 0.6 : 66 + grain;
    let b2 = isRust ? 28 + grain * 0.4 : 70 + grain;
    if (isRivet) { r2 += 35; g2 += 35; b2 += 35; }

    textures[2][idx] = Math.max(0, Math.min(255, r2));
    textures[2][idx + 1] = Math.max(0, Math.min(255, g2));
    textures[2][idx + 2] = Math.max(0, Math.min(255, b2));
    textures[2][idx + 3] = 255;

    // 3. Barricade de planches en bois clouées (horizontales et diagonales)
    let plankGap = (y % 24 < 3);
    let woodGrain = Math.sin(y * 1.5 + Math.sin(x * 0.1) * 3) * 12;
    let isDiagonalBoard = (Math.abs((x + y) - 128) < 12);
    let isNail = (y % 24 === 12 && (x === 14 || x === 114));

    let r3 = plankGap ? 15 : (isDiagonalBoard ? 115 : 92) + woodGrain + grain * 0.7;
    let g3 = plankGap ? 12 : (isDiagonalBoard ? 78 : 60) + woodGrain * 0.8 + grain * 0.5;
    let b3 = plankGap ? 10 : (isDiagonalBoard ? 45 : 35) + woodGrain * 0.5 + grain * 0.4;
    if (isNail) { r3 = 40; g3 = 40; b3 = 45; }

    textures[3][idx] = Math.max(0, Math.min(255, r3));
    textures[3][idx + 1] = Math.max(0, Math.min(255, g3));
    textures[3][idx + 2] = Math.max(0, Math.min(255, b3));
    textures[3][idx + 3] = 255;
  }
}
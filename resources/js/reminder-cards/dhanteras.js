/**
 * Reminder Card: Dhanteras Festival Greeting
 * Exponit Labs - Call Reminder Card System
 * 
 * Clean, festive Dhanteras template with gold & royal plum aesthetic.
 * Displays ONLY the doctor's name prefixed with 'Dr.' and NO specialty.
 */
import { loadImage } from './shared.js';

export const DHANTERAS_THEME = {
  templateUrl: '/images/festival-templates/dhanteras_clean.png',
  textColor: '#3a1042',
  fontFamily: '"Playfair Display", Georgia, "Times New Roman", serif',
  baselineRatio: 582 / 1024, // Exact vertical baseline on template
  maxWidthRatio: 500 / 937   // Max width inside the central floral rosette
};

export async function drawDhanterasCard(ctx, W, H, data) {
  // 1. Load and paint high-res clean background
  const bgImg = await loadImage(DHANTERAS_THEME.templateUrl);
  if (bgImg) {
    ctx.drawImage(bgImg, 0, 0, W, H);
  } else {
    // Elegant warm cream fallback if image fails to load
    ctx.fillStyle = '#faf7f2';
    ctx.fillRect(0, 0, W, H);
  }

  // 2. Clean and format doctor name with 'Dr.' prefix
  let rawName = (data.docName || 'Doctor').trim();
  while (/^dr\.?\s*/i.test(rawName)) {
    rawName = rawName.replace(/^dr\.?\s*/i, '');
  }
  const formattedDocName = 'Dr. ' + (rawName || 'Doctor');

  // 3. Compute dynamic sizing and positioning
  const targetY = Math.round(H * DHANTERAS_THEME.baselineRatio);
  const maxWidth = Math.round(W * DHANTERAS_THEME.maxWidthRatio);

  ctx.save();
  ctx.textAlign = 'center';
  ctx.textBaseline = 'alphabetic';
  ctx.fillStyle = DHANTERAS_THEME.textColor;

  // Auto-scale font size for longer names
  let fontSize = Math.round(W * 0.035); // ~37px on 1080px canvas, ~33px on 937px
  const minFontSize = Math.round(W * 0.021); // ~20px minimum

  ctx.font = `bold ${fontSize}px ${DHANTERAS_THEME.fontFamily}`;
  while (ctx.measureText(formattedDocName).width > maxWidth && fontSize > minFontSize) {
    fontSize -= 1;
    ctx.font = `bold ${fontSize}px ${DHANTERAS_THEME.fontFamily}`;
  }

  // Draw ONLY doctor name (NO specialty as requested)
  ctx.fillText(formattedDocName, W / 2, targetY);
  ctx.restore();
}

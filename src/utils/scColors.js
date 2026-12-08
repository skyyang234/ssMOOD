// 人脑 snRNA 46 亚型论文配色（F-5）：species 或标签特征判定人脑数据集
import colorMap from '@/components/color_map.js';
import { humanSnrnaSubtypeColors, HUMAN_SNRNA_ORDER } from '@/components/paper_colors.js';

export { humanSnrnaSubtypeColors };

// 标签命中 46 亚型表即视为论文版人脑 snRNA（species 未加载时的兜底）
export function isHumanSnrnaLabels(labels) {
  return labels.some(l => Object.prototype.hasOwnProperty.call(humanSnrnaSubtypeColors, l));
}

export function resolveIsHumanSnrna(labels, species) {
  if (String(species || '').toLowerCase() === 'human') return true;
  return isHumanSnrnaLabels(labels);
}

// 人脑按论文顺序（Figure 4 / S17），小鼠保持数字前缀排序
export function sortSnrnaLabels(labels, isHuman) {
  if (!isHuman) {
    return [...labels].sort((a, b) => {
      const pa = a.match(/\d+/), pb = b.match(/\d+/);
      if (pa && pb) return parseInt(pa[0], 10) - parseInt(pb[0], 10);
      if (pa) return -1;
      if (pb) return 1;
      return a.localeCompare(b);
    });
  }
  const idx = new Map(HUMAN_SNRNA_ORDER.map((l, i) => [l, i]));
  return [...labels].sort((a, b) =>
    ((idx.has(a) ? idx.get(a) : 999) - (idx.has(b) ? idx.get(b) : 999)) || a.localeCompare(b));
}

export function buildSnrnaColors(labels, isHuman) {
  return labels.reduce((acc, label) => {
    acc[label] = isHuman
      ? (humanSnrnaSubtypeColors[label] || colorMap[label] || 'rgb(128,128,128)')
      : (colorMap[label] || 'rgb(128,128,128)');
    return acc;
  }, {});
}

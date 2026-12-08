// ST 注释轴共享逻辑（STPage / studySTPage 共用）
// 论文配色与标签顺序来自 ssmood_update_20261130/website_colors（生成于 paper_colors.js）
import {
  mouseDomainColors, mouseDomainInfo, mouseSubtypeColors,
  humanCelltypeV9Colors, humanCellClassColors, humanLayerColors,
  QC_GREY, LOW_QUALITY_GREY, QC_LABELS,
  DOMAIN_LABEL_ORDER, HUMAN_V9_ORDER, HUMAN_CLASS_ORDER, HUMAN_LAYER_ORDER,
  conditionDisplayMap, regionDisplayMap,
} from '@/components/paper_colors.js';
import colorMap from '@/components/color_map.js';

export { QC_GREY, LOW_QUALITY_GREY, QC_LABELS, conditionDisplayMap, regionDisplayMap };

// domain 全称（B-4）：domain 名 → Allen CCF 全称
export const domainFullNameMap = (() => {
  const m = new Map();
  mouseDomainInfo.forEach(d => { if (!m.has(d.label)) m.set(d.label, d.fullName); });
  return m;
})();

// Color by 选项：小鼠 celltype(默认)/domain；人脑 celltype_v9(默认)/class_v9/layer/celltype(旧版 previous)
export function annotationOptionsFor(isHuman) {
  return isHuman ? [
    { value: 'celltype_v9', key: 'ann_v9' },
    { value: 'class_v9', key: 'ann_class' },
    { value: 'layer', key: 'ann_layer' },
    { value: 'celltype', key: 'ann_previous' },
  ] : [
    { value: 'celltype', key: 'ann_celltype' },
    { value: 'domain', key: 'ann_domain' },
  ];
}

export const defaultAnnotationFor = (isHuman) => isHuman ? 'celltype_v9' : 'celltype';

// 图例排序：论文固定顺序优先（domain/v9/class/layer），亚型走数字前缀
const FIXED_ORDERS = {
  domain: DOMAIN_LABEL_ORDER,
  layer: [...HUMAN_LAYER_ORDER, 'Low quality (QC)'],
  class_v9: [...HUMAN_CLASS_ORDER, 'Low quality (QC)'],
  celltype_v9: HUMAN_V9_ORDER,
};

export function sortAnnotationLabels(labels, annotation) {
  const order = FIXED_ORDERS[annotation];
  if (!order) {
    return [...labels].sort((a, b) => {
      const pa = a.match(/\d+/), pb = b.match(/\d+/);
      if (pa && pb) return parseInt(pa[0], 10) - parseInt(pb[0], 10);
      if (pa) return -1;
      if (pb) return 1;
      return a.localeCompare(b);
    });
  }
  const idx = new Map(order.map((l, i) => [l, i]));
  return [...labels].sort((a, b) =>
    ((idx.has(a) ? idx.get(a) : 999) - (idx.has(b) ? idx.get(b) : 999)) || a.localeCompare(b));
}

// 按注释轴构建配色；QC/NA 标签统一灰显（domain #D9D9D9，人脑低质量 #C8C8C8）
const ANNOTATION_COLOR_MAPS = {
  domain: mouseDomainColors,
  celltype_v9: humanCelltypeV9Colors,
  class_v9: humanCellClassColors,
  layer: humanLayerColors,
};

export function buildAnnotationColors(labels, annotation, isHuman) {
  if (annotation === 'celltype') {
    return labels.reduce((acc, label) => {
      if (isHuman) {
        acc[label] = colorMap[label] || LOW_QUALITY_GREY; // 人脑旧注释沿用旧配色
      } else {
        acc[label] = mouseSubtypeColors[label] || colorMap[label] || 'rgb(128,128,128)'; // 论文亚型配色（含大类 fallback）
      }
      return acc;
    }, {});
  }
  const map = ANNOTATION_COLOR_MAPS[annotation] || {};
  return labels.reduce((acc, label) => {
    if (QC_LABELS.has(label)) {
      acc[label] = annotation === 'domain' ? QC_GREY : LOW_QUALITY_GREY;
      return acc;
    }
    acc[label] = map[label] || colorMap[label] || 'rgb(128,128,128)';
    return acc;
  }, {});
}

// A-3：阶段名数据库值 → 论文写法（N (day 0) / ES (day 3) / ...；人脑 Control/MDD 保持原样）
export const conditionDisplay = (species, cond) => species === 'mouse' ? (conditionDisplayMap[cond] || cond) : cond;
// A-4：脑区写法 I · mPFC / II · Stri / III · HIP / IV · VTA / V · DRN
export const regionDisplay = (area) => regionDisplayMap[area] || area;

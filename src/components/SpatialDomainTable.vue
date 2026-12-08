<template>
  <div>
    <NavigationBar />

    <main>
      <section class="page-section">
        <!-- Hero -->
        <div class="sd-hero">
          <div class="eyebrow">{{ $t('sd_eyebrow') }}</div>
          <h1 class="sd-title">{{ $t('sd_title') }}</h1>
          <p class="sd-lead">{{ $t('sd_sub') }}</p>
          <p class="sd-hint">{{ $t('sd_hint') }}</p>
        </div>

        <!-- 按切片筛选 -->
        <div class="sd-filters">
          <button class="sd-chip" :class="{ active: sectionFilter === 'all' }" @click="sectionFilter = 'all'">
            {{ $t('sd_filter_all') }} ({{ rows.length }})
          </button>
          <button v-for="s in sections" :key="s.section" class="sd-chip" :class="{ active: sectionFilter === s.section }"
            @click="sectionFilter = s.section">
            {{ s.section }} · {{ s.region }} ({{ s.count }})
          </button>
        </div>

        <!-- 概览表：78 行，对应论文 Figure 1C / Table S1 -->
        <el-table :data="filteredRows" stripe style="width: 100%" :default-sort="{ prop: 'order', order: 'ascending' }"
          v-loading="loading" class="sd-table">
          <el-table-column prop="domain" :label="$t('sd_col_domain')" min-width="150" fixed>
            <template #default="{ row }">
              <span class="sd-swatch" :style="{ background: row.color }"></span>
              <span class="sd-domain-link clickable" :title="row.fullName"
                @click="goToDomain(row)">{{ row.domain }}</span>
            </template>
          </el-table-column>
          <el-table-column prop="fullName" :label="$t('sd_col_fullname')" min-width="240" show-overflow-tooltip />
          <el-table-column prop="section" :label="$t('sd_col_section')" width="80" align="center" />
          <el-table-column prop="region" :label="$t('sd_col_region')" width="90" align="center" />
          <el-table-column v-for="st in stages" :key="st" :label="stageDisplays[st]" :prop="'stageCells.' + st"
            width="105" align="right" sortable>
            <template #default="{ row }">
              <span v-if="stageDotColors[st]" class="stage-dot" :style="{ background: stageDotColors[st] }"></span>
              {{ (row.stageCells[st] || 0).toLocaleString() }}
            </template>
          </el-table-column>
          <el-table-column prop="total" :label="$t('sd_col_total')" width="110" align="right" sortable>
            <template #default="{ row }">{{ row.total.toLocaleString() }}</template>
          </el-table-column>
          <el-table-column :label="$t('sd_col_comp')" min-width="160">
            <template #default="{ row }">
              <div class="sd-stack">
                <div v-for="seg in stackSegments(row)" :key="seg.name" class="sd-seg"
                  :style="{ width: seg.pct + '%', background: seg.color }"
                  :title="`${seg.name}: ${seg.n.toLocaleString()} (${seg.pct.toFixed(1)}%)`">
                </div>
              </div>
            </template>
          </el-table-column>
        </el-table>

        <BackToTop />
      </section>
    </main>

    <BackToTop />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import NavigationBar from './general/NavigationBar.vue';
import BackToTop from './general/BackToTop.vue';

const router = useRouter();

const rows = ref([]);
const stages = ref([]);
const stageDisplays = ref({});
const superclassOrder = ref([]);
const superclassColors = ref({});
const sections = ref([]);
const sectionFilter = ref('all');
const loading = ref(true);

// 阶段表头色点（stage_colors.csv 论文配色）
const stageDotColors = {
  N: '#F8EFCF', ES: '#AFDAC1', SS: '#98BDE1', R: '#8A73A6', S: '#DAACB1',
};

const filteredRows = computed(() => sectionFilter.value === 'all'
  ? rows.value
  : rows.value.filter(r => r.section === sectionFilter.value));

// 每行一个细胞大类组成的小堆叠条（按 superclass，论文配色）
const stackSegments = (row) => {
  const names = superclassOrder.value.filter(name => row.superclass[name]);
  const rest = Object.keys(row.superclass).filter(n => !names.includes(n));
  const all = [...names, ...rest];
  return all.map(name => ({
    name,
    n: row.superclass[name],
    color: superclassColors.value[name] || '#B7AFC9',
    pct: row.total ? (row.superclass[name] / row.total) * 100 : 0,
  }));
};

// 点 domain 跳到该脑区代表切片的 domain 视图，并高亮该 domain
const goToDomain = (row) => {
  if (!row.sample) return;
  router.push({
    name: 'STPage',
    params: { id: row.sample },
    query: { annotation: 'domain', highlight: `${row.region}::${row.domain}` },
  });
};

onMounted(async () => {
  try {
    const res = await fetch('data/mouse_domains.json');
    const data = await res.json();
    rows.value = data.rows || [];
    stages.value = data.stages || [];
    stageDisplays.value = data.stageDisplays || {};
    superclassOrder.value = data.superclassOrder || [];
    superclassColors.value = data.superclassColors || {};

    const bySection = new Map();
    rows.value.forEach(r => {
      if (!bySection.has(r.section)) bySection.set(r.section, { section: r.section, region: r.region, count: 0 });
      bySection.get(r.section).count++;
    });
    sections.value = [...bySection.values()];
  } catch (e) {
    console.error('Error loading spatial domains:', e);
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
@import 'css/MainStyles.css';

.page-section {
  width: 100%;
  max-width: 1200px;
  margin-left: auto;
  margin-right: auto;
}

.sd-hero {
  margin: 0 auto 24px;
  max-width: 820px;
  text-align: center;
}
.sd-title {
  font-size: 30px;
  font-weight: 600;
  color: var(--ss-navy);
  margin: 4px 0 10px;
  letter-spacing: -0.02em;
}
.sd-lead {
  font-size: 14.5px;
  color: var(--ss-text-2);
  line-height: 1.65;
  margin: 0;
}
.sd-hint {
  font-size: 12.5px;
  color: var(--ss-text-3, #999);
  margin: 8px 0 0;
}

.sd-filters {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  justify-content: center;
  margin-bottom: 18px;
}
.sd-chip {
  border: 1px solid #DCDFE6;
  background: #fff;
  border-radius: 16px;
  padding: 5px 14px;
  font-size: 13px;
  cursor: pointer;
  color: #606266;
  transition: all 0.15s;
}
.sd-chip:hover {
  border-color: var(--ss-navy, #1f3a5f);
  color: var(--ss-navy, #1f3a5f);
}
.sd-chip.active {
  background: var(--ss-navy, #1f3a5f);
  border-color: var(--ss-navy, #1f3a5f);
  color: #fff;
}

.sd-swatch {
  display: inline-block;
  width: 13px;
  height: 13px;
  border-radius: 3px;
  margin-right: 8px;
  vertical-align: -2px;
  border: 1px solid rgba(0, 0, 0, 0.15);
}
.sd-domain-link {
  font-weight: 600;
}
.clickable {
  cursor: pointer;
}
.clickable:hover {
  text-decoration: underline;
}

.stage-dot {
  display: inline-block;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  margin-right: 4px;
  vertical-align: middle;
  border: 1px solid rgba(0, 0, 0, 0.12);
}

.sd-stack {
  display: flex;
  height: 14px;
  width: 100%;
  border-radius: 4px;
  overflow: hidden;
}
.sd-seg {
  height: 100%;
  min-width: 1px;
}
</style>

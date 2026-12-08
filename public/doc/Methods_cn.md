## 差异表达流程

### 1. 过滤数据
```python
valid = adata.obs[cluster_key].value_counts()
valid = valid[valid > 3].index          # 仅保留 ≥4 个细胞的类型
adata   = adata[adata.obs[cluster_key].isin(valid)]
```

> 目的：去掉细胞数过少的类，避免 wilcoxon 检验失真。

### 2. 差异分析
```python
sc.tl.rank_genes_groups(
    adata,
    groupby = cluster_key,
    method  = 'wilcoxon',   # 非参秩和检验
    key_added = 'rank_genes_groups'
)
```
Scanpy 对每个类型分别计算：  
- log2FC（当前类 vs 其余全部细胞）  
- p 值 → BH 校正得 p-adj

### 3. pct.1 / pct.2 计算
```python
X = adata.raw.X                      # 稀疏矩阵
for g in groups:
    grp_idx = np.where(obs == g)[0]
    oth_idx = np.setdiff1d(all_idx, grp_idx)
    pct1[g] = np.asarray(X[grp_idx ].astype(bool).mean(0)).ravel()
    pct2[g] = np.asarray(X[oth_idx].astype(bool).mean(0)).ravel()
```
pct.1 = 当前类中该基因检出比例  
pct.2 = 其余类中该基因检出比例


## 离线富集分析流程

### 1. 输入
```json
{
  "significant_genes": [...],   // 差异基因列表
  "background_genes": [...],    // 背景基因列表
  "gene_sets": "GO_bp.gmt"      // GMT 文件名
}
```
> 支持 JSON 字符串或列表。

### 2. GMT文件
```bash
wget -O KEGG_2019_Human.gmt "http://maayanlab.cloud/Enrichr/geneSetLibrary?mode=text&libraryName=KEGG_2019_Human"
wget -O go_bp_2018.gmt "http://maayanlab.cloud/Enrichr/geneSetLibrary?mode=text&libraryName=GO_Biological_Process_2018"
wget -O go_mf_2018.gmt "http://maayanlab.cloud/Enrichr/geneSetLibrary?mode=text&libraryName=GO_Molecular_Function_2018"
wget -O go_cc_2018.gmt "http://maayanlab.cloud/Enrichr/geneSetLibrary?mode=text&libraryName=GO_Cellular_Component_2018"

```


### 3. 富集分析
```python
enrich_results = gp.enrich(
    gene_list   = significant_genes,
    gene_sets   = gene_sets_list,
    background  = background_genes,
    verbose     = False
)
```
- 方法：`gseapy 0.10+` 的 `enrich`（超几何检验）。  
- 背景用于计算 odds ratio 与 p 值。

### 4. 过滤 & 输出
```python
df = enrich_results.results
df = df[df['Adjusted P-value'] <= 0.05]   # 保留显著
df = df.rename(columns={
    'Term':'t',
    'Adjusted P-value':'p',
    'Odds Ratio':'o',
    'Combined Score':'c',
    'Genes':'g'
})
print(df.to_json(orient='records'))
```
返回字段：`t` 通路名称，`p` 校正后 p 值，`o` 比值比，`c` 综合评分，`g` 命中基因。

## 空间结构域注释（小鼠 Stereo-seq）

小鼠 Stereo-seq 切片按论文口径注释**空间结构域**（Figure 1C、Table S1）。每张冠状切片（I–V：mPFC、Stri、HIP、VTA、DRN）被划分为细胞类型组成一致、空间连续的组织区域，五张切片共定义 78 个结构域，命名遵循 Allen CCF 解剖学命名。

* **结构域视图**：每张小鼠切片页的*着色方式*切换器可在默认的细胞类型视图与空间结构域视图之间切换。配色、图例顺序与悬停信息（细胞条码 + 结构域 Allen CCF 全称）均与论文一致。
* **QC 处理**：论文中标记为低质量的 bin 以灰色显示为 *Not in paper (QC)*，默认隐藏；勾选*显示 NA / QC* 后可见。
* **组成汇总**：[空间结构域](/browse/SpatialDomains)概览表按 结构域 × 条件（每种条件两只鼠）汇总细胞数，与论文 Table S1 一致；每个结构域的大类组成以色条展示。

## 人脑 snRNA-seq 注释：细胞类型（v9）、大类与分层

人脑 dlPFC（BA9 / BA11 / BA12 / BA46）snRNA-seq 细胞核在三个层级上注释；*v9* 注释为论文最终版。

* **细胞类型 (v9)**：细粒度亚型，配色与排序采用论文官方配色；低质量核以 *Low quality (QC)* 灰显。
* **细胞大类**：更粗的大类（如谷氨酸能神经元、GABA 能神经元、非神经元等），配色与论文一致。
* **皮层分层**：细胞核按论文的分层结果映射到皮层层级。
* **旧版注释**：v9 之前的细胞类型标签通过*细胞类型（旧版）*保留，以保证与早期版本连续；单细胞模块中的 46 个人脑 snRNA-seq 亚型同样采用论文官方配色。


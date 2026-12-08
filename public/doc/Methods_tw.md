## 差異表達流程

### 1. 過濾資料
```python
valid = adata.obs[cluster_key].value_counts()
valid = valid[valid > 3].index          # 僅保留 ≥4 個細胞的類型
adata   = adata[adata.obs[cluster_key].isin(valid)]
```

> 目的：去掉細胞數過少的類，避免 wilcoxon 檢驗失真。

### 2. 差異分析
```python
sc.tl.rank_genes_groups(
    adata,
    groupby = cluster_key,
    method  = 'wilcoxon',   # 非參秩和檢驗
    key_added = 'rank_genes_groups'
)
```
Scanpy 對每個類型分別計算：  
- log2FC（當前類 vs 其餘全部細胞）  
- p 值 → BH 校正得 p-adj

### 3. pct.1 / pct.2 計算
```python
X = adata.raw.X                      # 稀疏矩陣
for g in groups:
    grp_idx = np.where(obs == g)[0]
    oth_idx = np.setdiff1d(all_idx, grp_idx)
    pct1[g] = np.asarray(X[grp_idx ].astype(bool).mean(0)).ravel()
    pct2[g] = np.asarray(X[oth_idx].astype(bool).mean(0)).ravel()
```
pct.1 = 當前類中該基因檢出比例  
pct.2 = 其餘類中該基因檢出比例


## 離線富集分析流程

### 1. 輸入
```json
{
  "significant_genes": [...],   // 差異基因列表
  "background_genes": [...],    // 背景基因列表
  "gene_sets": "GO_bp.gmt"      // GMT 檔案名
}
```
> 支援 JSON 字串或列表。

### 2. GMT 檔案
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
- 方法：`gseapy 0.10+` 的 `enrich`（超幾何檢驗）。  
- 背景用於計算 odds ratio 與 p 值。

### 4. 過濾 & 輸出
```python
df = enrich_results.results
df = df[df['Adjusted P-value'] <= 0.05]   # 保留顯著
df = df.rename(columns={
    'Term':'t',
    'Adjusted P-value':'p',
    'Odds Ratio':'o',
    'Combined Score':'c',
    'Genes':'g'
})
print(df.to_json(orient='records'))
```
返回欄位：`t` 通路名稱，`p` 校正後 p 值，`o` 比值比，`c` 綜合評分，`g` 命中基因。

## 空間結構域註釋（小鼠 Stereo-seq）

小鼠 Stereo-seq 切片按論文口徑註釋**空間結構域**（Figure 1C、Table S1）。每張冠狀切片（I–V：mPFC、Stri、HIP、VTA、DRN）被劃分為細胞類型組成一致、空間連續的組織區域，五張切片共定義 78 個結構域，命名遵循 Allen CCF 解剖學命名。

* **結構域視圖**：每張小鼠切片頁的*著色方式*切換器可在預設的細胞類型視圖與空間結構域視圖之間切換。配色、圖例順序與懸停資訊（細胞條碼 + 結構域 Allen CCF 全稱）均與論文一致。
* **QC 處理**：論文中標記為低品質的 bin 以灰色顯示為 *Not in paper (QC)*，預設隱藏；勾選*顯示 NA / QC* 後可見。
* **組成彙總**：[空間結構域](/browse/SpatialDomains)總覽表按 結構域 × 條件（每種條件兩隻鼠）彙總細胞數，與論文 Table S1 一致；每個結構域的大類組成以色條展示。

## 人腦 snRNA-seq 註釋：細胞類型（v9）、大類與分層

人腦 dlPFC（BA9 / BA11 / BA12 / BA46）snRNA-seq 細胞核在三個層級上註釋；*v9* 註釋為論文最終版。

* **細胞類型 (v9)**：細粒度亞型，配色與排序採用論文官方配色；低品質核以 *Low quality (QC)* 灰顯。
* **細胞大類**：更粗的大類（如麩胺酸能神經元、GABA 能神經元、非神經元等），配色與論文一致。
* **皮質分層**：細胞核按論文的分層結果映射到皮質層級。
* **舊版註釋**：v9 之前的細胞類型標籤透過*細胞類型（舊版）*保留，以保證與早期版本連續；單細胞模組中的 46 個人腦 snRNA-seq 亞型同樣採用論文官方配色。


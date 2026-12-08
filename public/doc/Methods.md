# **Methods**
   
---

## Differential Expression Workflow

### 1. Import And Filter Data
Python Version: 3.10.12
```python
import scanpy as sc #Version 1.9.8
import pandas as pd #Version 2.3.1
import os
import matplotlib.pyplot as plt #Version 3.7.5
import scipy.sparse #Version 1.10.1

adata = sc.read_h5ad("file.h5ad")
valid = adata.obs[cluster_key].value_counts()
valid = valid[valid > 3].index          # Keep only types with ≥4 cells
adata   = adata[adata.obs[cluster_key].isin(valid)]
```

> Purpose: Remove clusters with too few cells to avoid distortion in the Wilcoxon test.

### 2. Differential Analysis

```python
sc.tl.rank_genes_groups(
    adata,
    groupby = cluster_key,
    method  = 'wilcoxon',   # Non-parametric rank-sum test
    key_added = 'rank_genes_groups'
)
```

Scanpy computes for each cluster:

* log2FC (current cluster vs. all other cells)
* p-value → BH correction → adjusted p-value

### 3. pct.1 / pct.2 Calculation

```python
X = adata.raw.X                      # Sparse matrix
for g in groups:
    grp_idx = np.where(obs == g)[0]
    oth_idx = np.setdiff1d(all_idx, grp_idx)
    pct1[g] = np.asarray(X[grp_idx ].astype(bool).mean(0)).ravel()
    pct2[g] = np.asarray(X[oth_idx].astype(bool).mean(0)).ravel()
```

* **pct.1** = detection rate of the gene in the current cluster
* **pct.2** = detection rate of the gene in all other clusters

---

## Enrichment Analysis Workflow 

### 1. Import Library
Python Version: 3.10.12

```python
import os
import sys
import json
import pandas as pd #Version 2.3.1
import gseapy as gp #Version 1.1.9
```

---

### 2. GMT Files

Download link: [http://maayanlab.cloud/Enrichr](http://maayanlab.cloud/Enrichr). 

We used the following four files:

```text
KEGG_2019_Human.gmt
go_bp_2018.gmt
go_mf_2018.gmt
go_cc_2018.gmt
```

> These files are also included in our GitHub repository, located in **php/offline\_enrich\_db/**.

### 3. Input

```json
{
  "significant_genes": [...],   // List of DEGs
  "background_genes": [...],    // Background gene list
  "gene_sets": "GO_bp.gmt"      // GMT file name
}
```


### 4. Enrichment Analysis

```python
enrich_results = gp.enrich(
    gene_list   = significant_genes,
    gene_sets   = gene_sets_list,
    background  = background_genes,
    verbose     = False
)
```

* Method: `enrich` in **gseapy 0.10+** (hypergeometric test).
* The background list is used for computing odds ratio and p-value.

### 5. Filtering & Output

```python
df = enrich_results.results
df = df[df['Adjusted P-value'] <= 0.05]   # Keep significant terms
df = df.rename(columns={
    'Term':'t',
    'Adjusted P-value':'p',
    'Odds Ratio':'o',
    'Combined Score':'c',
    'Genes':'g'
})
print(df.to_json(orient='records'))
```

Returned fields:

* `t` = pathway name
* `p` = adjusted p-value
* `o` = odds ratio
* `c` = combined score
* `g` = matched genes

## Spatial Domain Annotation (Mouse Stereo-seq)

The mouse Stereo-seq sections are annotated with **spatial domains** following the manuscript (Figure 1C, Table S1). Each coronal section (I–V: mPFC, Stri, HIP, VTA, DRN) is segmented into contiguous tissue regions that share a consistent cell-type composition; 78 domains are defined in total across the five sections, and each domain name follows Allen CCF anatomy.

* **Domain view**: On every mouse slice page, the *Color by* switcher selects between the default cell-type view and the spatial domain view. Colors, legend order and hover information (cell barcode plus the domain's full Allen CCF name) follow the paper.
* **QC handling**: Bins flagged as low quality in the manuscript are rendered in gray as *Not in paper (QC)* and are hidden by default; the *Show NA / QC* checkbox makes them visible.
* **Composition summary**: The [Spatial domains](/browse/SpatialDomains) overview table reports cell counts per domain × condition (two mice per condition), matching Table S1 of the manuscript; the superclass composition of each domain is shown as a color bar.

## Human snRNA-seq Annotation: Cell Types (v9), Classes and Layers

Human dlPFC (BA9 / BA11 / BA12 / BA46) snRNA-seq nuclei are annotated at three levels; the *v9* annotation is the manuscript's final version.

* **Cell type (v9)**: fine-grained subtypes with the manuscript's official palette and ordering; low-quality nuclei are grayed as *Low quality (QC)*.
* **Cell class**: broader classes (e.g. glutamatergic neurons, GABAergic neurons, non-neurons), colored per the paper.
* **Cortical layer**: nuclei are mapped to cortical layers according to the manuscript's layer assignments.
* **Previous annotation**: the pre-v9 cell-type labels remain available via *Cell type (previous)* for continuity with earlier releases; the 46 human snRNA-seq subtypes in the single-cell module also use the manuscript's official palette.



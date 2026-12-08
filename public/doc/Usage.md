# Usage

---

## 1. Overview of Page Functions

### **Home**

The **Home** page provides a comprehensive overview of the database and highlights its core features:

* **Bar Chart of Dataset Counts**: Displays the number of datasets available across different categories, offering a quick snapshot of the data distribution.

* **Species Proportion Pie Chart**: Shows the distribution of species in the database, giving users a clear understanding of the species representation.

* **Single-cell vs ST Proportion**: A comparison chart illustrating the proportion of single-cell data versus spatial transcriptomics (ST) data within the database.

* **UMAP of Human and Mouse Single-cell Data**: Visualizes the clustering of single-cell data for both human and mouse species using UMAP (Uniform Manifold Approximation and Projection).

* **ST Spatial Location Map for Human and Mouse**: Displays the spatial positioning of human and mouse samples within the context of spatial transcriptomics.

* **Integrated Datasets**: Showcases the integration of various datasets, providing a holistic view of the available data across species and techniques.


---

### **Browse**

The **Browse** section enables users to explore datasets in two primary categories:

* **Single-cell datasets**
  Includes both integrated datasets (aggregated from multiple studies) and individual datasets. The paper-reported total is 619,193 nuclei (278,988 mouse + 340,205 human).

* **ST datasets**
  Also includes both integrated and individual datasets, supporting both cross-study comparisons and single-study analyses. The paper-reported total is 3.85 million spatially resolved bins across 58 sections (50 mouse + 8 human), with 78 spatial domains defined in the mouse data.

* **Spatial domains**
  A dedicated overview table of all 78 mouse spatial domains (Figure 1C / Table S1): colors, Allen CCF full names, cell counts per condition and superclass composition. Clicking a domain opens its slice with the domain highlighted.

This section is designed to provide intuitive access to raw and processed data, facilitating downstream analyses.

---

### **About**

The **About** section provides comprehensive background information:

* **Methods**
  Describes the experimental protocols and computational pipelines used for data generation, preprocessing, and integration.

* **Usage**
  Offers guidance on accessing and analyzing datasets, including search, filtering, and visualization features.

* **Contact Us**
  Provides contact information for technical support, collaborative inquiries, and data contribution requests.

---

### **Download**

The **Download** section provides direct access to:

* **Raw datasets**
  Single-cell and spatial transcriptomics datasets in h5ad format, to be released upon publication.

* **Source code**
  The complete source code of the web application, enabling reproducibility, local deployment, and further customization.

---

## 2. Browse — Single-Cell List (also applies to the ST List page)

![bp](./doc/img/1.png "bp")

\[1]. **Top Navigation**
* The top navigation bar provides access to **Home**, **Browse** and **About**, and stays visible across all screen sizes.

\[2]. **Language Switcher**
* Supports Simplified Chinese, Traditional Chinese, and English.

\[3]. **Integrated Datasets**
* Integrated datasets are presented as overview cards, one per species.
* Click **All samples** to open the full integrated view, or use the buttons for experimental conditions and brain region / diagnosis groups to jump directly to a specific subset.

\[4]. **Single Datasets**
* Individual datasets are listed in the table, showing species, sex, condition, region, age, cell count and method.
* Click a dataset ID to view details of a specific dataset.

\[5]. **Condition Filter**
* Filter datasets by **Species**, **Region** and **Sex** using the dropdown selectors.

---

## 3. Dataset Page

Taking the **single-cell integrated dataset page** as an example:
![bp](./doc/img/2.png "bp")

\[1]. **Included Datasets**

* Clicking on a dataset redirects to the corresponding dataset page.

   > *Note: Available only for integrated datasets.*

---

![bp](./doc/img/3.1.png "bp")

![bp](./doc/img/3.2.png "bp")

* For **ST datasets**, the page displays a **spatial location map**.
* For **single-cell datasets**, the page displays a **UMAP plot**.
* Interaction and usage are consistent across both types.

---

### **Interactive Components**

\[1]. **Point Size**
* Adjust the size of the points in the plot.

\[2]. **Download Button**
* Save the current plot as a PNG image.

\[3]. **Reset Button**
* Restore the default view after zooming or panning.

\[4]. **Interactive Plot**
* Use mouse dragging to zoom into a selected region.

\[5]. **Gene Search Box**

* Case-insensitive search.
* Enter a gene name and click **Search** to generate the corresponding expression plot.

\[6]. **Gene Expression Plot**

* Visualizes the relative expression levels of a selected gene across individual cells.
* A continuous color gradient is applied, where lighter shades denote lower expression and darker shades indicate higher expression.

\[7]. **Interactive Legend**

* Provides flexible selection and combination of specific cell clusters for customized visualization.
* The UMAP (or spatial coordinates) and the gene expression plot are dynamically linked, ensuring synchronized updates across views.

\[8]. **Color by (Spatial Transcriptomics)**

Human slices — annotation options:

![color by human](./doc/img/color_by_human.png "color by (human)")

* Human slice pages: switch between **Cell type (v9)** (default), **Cell class**, **Cortical layer**, and the previous annotation (**Cell type (previous)**). All palettes and legend orders follow the paper.

Mouse slices — annotation options:

![color by mouse](./doc/img/color_by_mouse.png "color by (mouse)")

* Mouse slice pages: switch between **Cell type** (default) and **Spatial domain**. In the domain view, hovering a cell shows its barcode and the domain's full Allen CCF name; NA / QC bins are grayed out and hidden by default — tick *Show NA / QC* to display them.
* Switching the annotation rebuilds the spatial map, and if a gene has been searched, the expression plot is rebuilt as well. A domain-mode extra panel shows the searched gene's mean expression across spatial domains.




---

![bp](./doc/img/4.png "bp")

\[1]. **Cell Counts per Cluster Plot**

* Displays the number of cells in each cluster using a bar chart, providing an overview of cluster size distribution.

\[2]. **Heatmap of Cell Counts Across Expression Levels and Clusters**

* isualizes the distribution of cell counts across varying expression levels and clusters using a heatmap. **This heatmap only appears after selecting and searching for specific genes**, enabling a focused comparative assessment of expression patterns among cell types.


---

![bp](./doc/img/5.png "bp")

\[1]. **Group Selector**

* Allows the selection of the differential analysis group of interest.
* Currently supports only *One Cell Type vs. Other Cell Types*.

\[2]. **Cell Cluster Selector**

* Enables the selection of a specific cell cluster for analysis.

\[3]. **LogFC Cutoff**

* Adjustable threshold for log fold change, ranging from **0 to 10**.

\[4]. **Adjusted p-value Cutoff**

* Adjustable significance threshold, ranging from **1×10⁻⁶ to 0.5**.

\[5]. **LogFC Direction**

* Allows filtering of results by upregulated genes, downregulated genes, or all genes.

\[6]. **Filter**

* Enables case-insensitive search for specific genes.

\[7]. **Sorting**

* Clicking a column header sorts the results according to that column.

\[8]. **Download**

* Exports the differential analysis results as a CSV file.

\[9]. **Gene Enrichment Analysis**

* Performs real-time gene enrichment analysis based on the differential expression results.
* Enrichment analysis must be rerun if the differential expression results are updated.

---

![bp](./doc/img/6.png "bp")


\[1]. **Filter**

* Provides a case-insensitive search function for pathway names.

\[2]. **Gene Links**

* Clicking a gene name redirects to the corresponding external database for detailed information.
* UNIPROT link: https://www.uniprot.org/uniprotkb/
* GENECARDS link: https://www.genecards.org/cgi-bin/carddisp.pl


\[3]. **Download**

* Exports the enrichment analysis results as a CSV file for offline use.


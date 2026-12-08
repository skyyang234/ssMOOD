<?php
include 'config.php';

// 创建连接
$conn = new mysqli($servername, $username, $password, $dbname);

// 检查连接
if ($conn->connect_error) {
    die("连接失败: " . $conn->connect_error);
}

// 初始化结果数组
$results = [];

// 查询单细胞数量
$sql = "SELECT COUNT(*) as count FROM cells";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $results['cellNum'] = $row['count'];
} else {
    $results['cellNum'] = 0;
}

// 查询类别数量
$sql = "SELECT COUNT(*) as count FROM datasets";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $results['clusterNum'] = $row['count'];
} else {
    $results['clusterNum'] = 0;
}
// 查询唯一基因数量
$sql = "SELECT COUNT(DISTINCT gene_id) as count FROM genes";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $results['geneNum'] = $row['count'];
} else {
    $results['geneNum'] = 0;
}


$sql = "SELECT COUNT(*) as count FROM spatial_cells";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $results['spatialNum'] = $row['count'];
} else {
    $results['spatialNum'] = 0;
}

// 首页空间转录组细胞数：论文口径（TASKS A-7 / D-4）。
// 全部空间转录组 = 小鼠 Stereo-seq 3,022,775（Table S1 口径）+ 人脑 Stereo-seq 828,475 = 3,850,250。
// 说明：库内有坐标的细胞 = COUNT(spatial_cells) = 5,506,379（含 165 万个论文 QC 剔除的 bins）；
// 与单细胞卡片（619,193 = 278,988 + 340,205）合计 4,469,443 ≈ 论文摘要 4.47 million。
// 如需恢复网站实际库容口径，改回上面的 COUNT(*) 即可。
$results['spatialNum'] = 3850250;

// 关闭连接
$conn->close();

// 返回JSON结果
echo json_encode($results);
?>
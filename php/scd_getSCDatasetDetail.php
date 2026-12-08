<?php
include 'config.php';
// 创建数据库连接
$conn = new mysqli($servername, $username, $password, $dbname);

// 检查连接
if ($conn->connect_error) {
    die("连接失败: " . $conn->connect_error);
}
$datasetId = $_GET['id'] ?? '';
// SQL 查询
// display_name：优先读 datasets.display_name（人工覆盖列），为空时与 bsc_getSCDatasetList.php 同规则拼接
// cells：优先 cells_paper（论文口径）
// clusters：论文口径 = 本数据集 DISTINCT subtype（v9 亚型，全局 46 类）
$sql = "SELECT d.dataset_id, d.species, d.age, d.sex, d.conditions, d.area,
COALESCE(d.cells_paper, d.cells) AS cells,
(SELECT COUNT(DISTINCT c2.subtype) FROM cells c2 WHERE c2.dataset_id = d.dataset_id) AS clusters,
d.detail, d.scorst, d.information,
COALESCE(
    NULLIF(d.display_name, ''),
    CONCAT(
        CASE d.sex WHEN 'female' THEN 'F' WHEN 'male' THEN 'M' ELSE UPPER(LEFT(COALESCE(d.sex,'NA'),1)) END,
        '_', COALESCE(d.area,'NA'),
        '_', COALESCE(d.conditions,'NA'),
        '_rep', (SELECT COUNT(*) FROM datasets d2 WHERE d2.scorst = d.scorst AND d2.species = d.species AND d2.area = d.area AND d2.sex = d.sex AND d2.conditions = d.conditions AND d2.dataset_id <= d.dataset_id)
    )
) AS display_name
FROM datasets d WHERE d.dataset_id = '$datasetId' AND d.scorst = 'sc'";

// 执行查询
$result = $conn->query($sql);

// 初始化数组来存储结果
$datasets = array();

// 检查结果
if ($result) {
    // 遍历结果集
    while ($row = $result->fetch_assoc()) {
        // 将每行数据添加到数组中
        $datasets[] = $row;
    }
    
    // 释放结果集
    $result->free();
    
    // 将数组转换为 JSON 格式
    echo json_encode($datasets);
} else {
    echo "错误: " . $conn->error;
}

// 关闭连接
$conn->close();
?>
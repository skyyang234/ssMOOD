<?php
include 'config.php';


// 创建数据库连接
$conn = new mysqli($servername, $username, $password, $dbname);

// 检查连接
if ($conn->connect_error) {
    die("连接失败: " . $conn->connect_error);
}

// SQL 查询
// display_name：优先读 datasets.display_name（人工覆盖列，12 行，与论文 rep 顺序一致），为空时按 {性别}_{脑区}_{条件}_rep{组内序号} 拼接
// cells：优先读 cells_paper（论文口径），无则回退 cells
// 注意：v1 库无 project_id 字段，用 scorst+species 分区等价于 v2 的 project 维度
$sql = "SELECT dataset_id, species, age, sex, conditions, area,
COALESCE(cells_paper, cells) AS cells, way, scorst,
COALESCE(
    NULLIF(display_name, ''),
    CONCAT(
        CASE sex WHEN 'female' THEN 'F' WHEN 'male' THEN 'M' ELSE UPPER(LEFT(COALESCE(sex,'NA'),1)) END,
        '_', COALESCE(area,'NA'),
        '_', COALESCE(conditions,'NA'),
        '_rep', ROW_NUMBER() OVER (PARTITION BY scorst, species, area, sex, conditions ORDER BY dataset_id)
    )
) AS display_name
FROM datasets WHERE scorst = 'st'";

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
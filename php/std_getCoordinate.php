<?php
ini_set('memory_limit', '512M');

include 'config.php';
// 创建数据库连接
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo "Database connection failed: " . $conn->connect_error;
    exit;
}

$datasetId = $_GET['id'] ?? '';
if (empty($datasetId)) {
    http_response_code(400);
    echo "Invalid or missing 'id' parameter.";
    exit;
}

// 注释轴参数：celltype(默认,现状) | domain(小鼠 ST, st_cell_domain) | layer|celltype_v9|class_v9(人脑 ST v9, st_cell_annotation_v9)
$annotation = $_GET['annotation'] ?? 'celltype';
if (!in_array($annotation, ['celltype', 'domain', 'layer', 'celltype_v9', 'class_v9'], true)) {
    $annotation = 'celltype';
}

// 目标注释表对该数据集无覆盖时（如小鼠数据集请求 layer），回退默认 celltype
if ($annotation !== 'celltype') {
    $annTable = ($annotation === 'domain') ? 'st_cell_domain' : 'st_cell_annotation_v9';
    $chk = $conn->prepare("SELECT COUNT(*) AS n FROM $annTable WHERE dataset_id = ?");
    $chk->bind_param("s", $datasetId);
    $chk->execute();
    $nCover = (int)($chk->get_result()->fetch_assoc()['n'] ?? 0);
    $chk->close();
    if ($nCover === 0) {
        $annotation = 'celltype';
    }
}

// 按 annotation 选择 label 列与 JOIN；QC 行以独立标签返回（domain 表 'Not in paper (QC)' / v9 低质量 'Low quality (QC)'），前端可灰显
switch ($annotation) {
    case 'domain':
        $joinSql = "LEFT JOIN st_cell_domain x ON x.dataset_id = c.dataset_id AND x.cell_id = c.spatial_cell_id";
        $labelSql = "COALESCE(x.domain, 'Unannotated')";
        break;
    case 'layer':
        $joinSql = "LEFT JOIN st_cell_annotation_v9 x ON x.dataset_id = c.dataset_id AND x.cell_id = c.spatial_cell_id";
        $labelSql = "COALESCE(x.layer_final, 'Low quality (QC)')";
        break;
    case 'celltype_v9':
        $joinSql = "LEFT JOIN st_cell_annotation_v9 x ON x.dataset_id = c.dataset_id AND x.cell_id = c.spatial_cell_id";
        $labelSql = "COALESCE(x.celltype_final, 'Low quality (QC)')";
        break;
    case 'class_v9':
        $joinSql = "LEFT JOIN st_cell_annotation_v9 x ON x.dataset_id = c.dataset_id AND x.cell_id = c.spatial_cell_id";
        $labelSql = "COALESCE(x.cell_class_final, 'Low quality (QC)')";
        break;
    default:
        $joinSql = "";
        $labelSql = "c.cluster_label2";
}

$sql = "SELECT c.spatial_cell_id, c.x_coordinate, c.y_coordinate, $labelSql AS label
        FROM spatial_cells c
        $joinSql
        WHERE c.dataset_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo "SQL Prepare failed: " . $conn->error;
    exit;
}

$stmt->bind_param("s", $datasetId);
$stmt->execute();
$result = $stmt->get_result();

$umap_data = array();
$cluster_labels = array();
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $umap_data[] = array(
            'i' => $row['spatial_cell_id'],
            'x' => $row['x_coordinate'],
            'y' => $row['y_coordinate'],
            'c' => $row['label'],
        );
        $cluster_labels[$row['label']] = true;
    }
} else {
    echo "0 results";
    $conn->close();
    exit;
}

$conn->close();

$cluster_labels = array_keys($cluster_labels);
$response = json_encode(['coordinate_data' => $umap_data, 'cluster_labels' => $cluster_labels, 'annotation' => $annotation]);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo "JSON Error: " . json_last_error_msg();
    exit;
}

if (!function_exists('zlib_encode')) {
    http_response_code(500);
    echo "Zlib compression not available.";
    exit;
}

$compressed = zlib_encode($response, ZLIB_ENCODING_GZIP);
//header('Content-Type: application/json');
// 返回 JSON 数据
header('Content-Type: application/octet-stream');
    // 清除缓冲区并关闭输出缓冲
ob_clean();
flush();
echo $compressed;

//内存统计
//$peakMemory = memory_get_peak_usage();
// 将峰值内存使用情况写入日志文件
//$logEntry = date("Y-m-d H:i:s") . "[". __FILE__ ."] - 峰值内存使用量：" . $peakMemory/1024 . " KB\n";
//file_put_contents($logFile, $logEntry, FILE_APPEND);
?>

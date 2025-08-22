<?php
// api_vt_delete.php
header('Content-Type: application/json; charset=utf-8');

// (Tuỳ chọn CORS khi mở HTML khác origin)
// header('Access-Control-Allow-Origin: http://127.0.0.1');
// header('Access-Control-Allow-Headers: Content-Type');
// if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

include 'config.php';               // tạo $conn = new mysqli(...)
$conn->set_charset('utf8mb4');

// Lấy MaC từ JSON/POST/GET
$payload = [];
$ct = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
if (stripos($ct, 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $payload = json_decode($raw, true) ?: [];
}
$MaC = trim($payload['MaC'] ?? $_POST['MaC'] ?? $_GET['MaC'] ?? '');

if ($MaC === '') {
  http_response_code(400);
  echo json_encode(['status'=>'error','message'=>'Thiếu tham số MaC']);
  $conn->close();
  exit;
}

$stmt = $conn->prepare('DELETE FROM CayTrong WHERE MaC = ?');
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['status'=>'error','message'=>'Lỗi prepare: '.$conn->error]);
  $conn->close();
  exit;
}
$stmt->bind_param('s', $MaC);

if (!$stmt->execute()) {
  if ($stmt->errno == 1451) { // ràng buộc FK
    http_response_code(409);
    echo json_encode(['status'=>'error','message'=>'Không thể xoá MaC='.$MaC.' do ràng buộc FK (còn dữ liệu liên quan).']);
  } else {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'Lỗi khi xoá: '.$stmt->error]);
  }
  $stmt->close();
  $conn->close();
  exit;
}

if ($stmt->affected_rows > 0) {
  echo json_encode(['status'=>'success','message'=>'Đã xoá MaC='.$MaC]);
} else {
  // Tránh nhầm với 404 "không tìm thấy file" của Apache -> trả 200 + not_found
  echo json_encode(['status'=>'not_found','message'=>'Không tìm thấy MaC='.$MaC]);
}

$stmt->close();
$conn->close();

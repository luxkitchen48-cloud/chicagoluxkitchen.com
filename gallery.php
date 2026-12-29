<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
$private=dirname(__DIR__,2).'/private'; $config=$private.'/hostinger-db.php';
if (!is_file($config)) { http_response_code(503); exit; }
try {
 $db=require $config;
 $pdo=new PDO('mysql:host='.$db['host'].';dbname='.$db['database'].';charset=utf8mb4',$db['username'],$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 if (isset($_GET['image'])) {
  $id=filter_input(INPUT_GET,'image',FILTER_VALIDATE_INT);
  if (!$id) { http_response_code(404); exit; }
  $q=$pdo->prepare('SELECT image_file FROM staging_gallery_projects WHERE id=?');$q->execute([$id]);$name=$q->fetchColumn();
  if (!is_string($name) || !preg_match('/^[a-f0-9]{48}\\.jpg$/D',$name) || !is_file($private.'/staging-project-images/'.$name)) { http_response_code(404); exit; }
  header('Content-Type: image/jpeg'); header('Cache-Control: public, max-age=3600'); readfile($private.'/staging-project-images/'.$name); exit;
 }
 header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
 echo json_encode($pdo->query('SELECT id,title,location,description FROM staging_gallery_projects ORDER BY id DESC')->fetchAll(),JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) { http_response_code(503); header('Content-Type: application/json'); echo '[]'; }

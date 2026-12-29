<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('CLK_STAGE');
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict','path'=>'/']);
session_start();
$private = dirname(__DIR__, 3) . '/private';
$dbFile = $private . '/hostinger-db.php';
$authFile = $private . '/staging-admin-auth.php';
if (!is_file($dbFile) || !is_file($authFile)) { http_response_code(503); exit('Dashboard setup is incomplete.'); }
$db = require $dbFile;
$auth = require $authFile;
if (!is_array($db) || !is_array($auth) || empty($auth['password_hash']) || empty($auth['email'])) { http_response_code(503); exit('Dashboard setup is incomplete.'); }
try {
    $pdo = new PDO('mysql:host='.$db['host'].';dbname='.$db['database'].';charset=utf8mb4', $db['username'], $db['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
} catch (Throwable $e) { http_response_code(503); exit('Dashboard is temporarily unavailable.'); }
function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function textField(string $key, int $limit): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || mb_strlen($value) > $limit) throw new RuntimeException('Check the length of the project fields.');
    return trim($value);
}
function redirectSelf(): never { header('Location: /preview/admin/'); exit; }
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) { http_response_code(403); exit('Request expired. Reload and try again.'); }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'login') {
            $key = hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), (string)$auth['password_hash']);
            $pdo->exec("DELETE FROM staging_dashboard_login_failures WHERE attempted_at < NOW() - INTERVAL 1 DAY");
            $q=$pdo->prepare("SELECT COUNT(*) FROM staging_dashboard_login_failures WHERE attempt_key=? AND attempted_at > NOW() - INTERVAL 15 MINUTE");
            $q->execute([$key]);
            $email=textField('email',254); $password=$_POST['password'] ?? '';
            if ((int)$q->fetchColumn() >= 8) throw new RuntimeException('Too many attempts. Try again in 15 minutes.');
            if (!is_string($password) || strlen($password)>1024 || !hash_equals(strtolower((string)$auth['email']),strtolower($email)) || !password_verify($password,(string)$auth['password_hash'])) {
                $q=$pdo->prepare('INSERT INTO staging_dashboard_login_failures (attempt_key) VALUES (?)'); $q->execute([$key]);
                throw new RuntimeException('Email or password is incorrect.');
            }
            session_regenerate_id(true); $_SESSION['authenticated']=true; $_SESSION['last_activity']=time(); $_SESSION['csrf']=bin2hex(random_bytes(32)); redirectSelf();
        }
        if (empty($_SESSION['authenticated']) || time()-(int)($_SESSION['last_activity'] ?? 0)>1800) { session_destroy(); http_response_code(401); exit('Session expired. Please sign in again.'); }
        $_SESSION['last_activity']=time();
        if ($action === 'logout') { $_SESSION=[]; session_destroy(); redirectSelf(); }
        if ($action === 'save') {
            $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT) ?: 0;
            $title=textField('title',120); $location=textField('location',120); $description=textField('description',2000);
            if ($title==='') throw new RuntimeException('Enter a project title.');
            $image=null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file=$_FILES['photo'];
                if ($file['error']!==UPLOAD_ERR_OK || $file['size']>8*1024*1024 || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Choose an image under 8 MB.');
                $info=@getimagesize($file['tmp_name']);
                if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true) || $info[0]*$info[1]>24000000) throw new RuntimeException('Choose a JPEG, PNG or WebP image under 24 megapixels.');
                $source=@imagecreatefromstring((string)file_get_contents($file['tmp_name']));
                if (!$source) throw new RuntimeException('Could not read that image.');
                $width=imagesx($source); $height=imagesy($source); $ratio=min(1,2000/max($width,$height));
                $resized=imagecreatetruecolor((int)max(1,$width*$ratio),(int)max(1,$height*$ratio));
                imagefill($resized,0,0,imagecolorallocate($resized,255,255,255));
                imagecopyresampled($resized,$source,0,0,0,0,imagesx($resized),imagesy($resized),$width,$height);
                $folder=$private.'/staging-project-images';
                if (!is_dir($folder) && !mkdir($folder,0700,true) && !is_dir($folder)) throw new RuntimeException('Image storage is unavailable.');
                $image=bin2hex(random_bytes(24)).'.jpg';
                if (!imagejpeg($resized,$folder.'/'.$image,82)) throw new RuntimeException('Could not save the image.');
                imagedestroy($source); imagedestroy($resized);
            }
            if ($id>0) {
                $q=$pdo->prepare('SELECT image_file FROM staging_gallery_projects WHERE id=?'); $q->execute([$id]); $old=$q->fetchColumn();
                if ($old===false) throw new RuntimeException('Project not found.');
                $q=$pdo->prepare('UPDATE staging_gallery_projects SET title=?,location=?,description=?,image_file=? WHERE id=?');
                $q->execute([$title,$location,$description,$image ?: $old,$id]);
                if ($image && is_string($old) && preg_match('/^[a-f0-9]{48}\\.jpg$/D',$old)) @unlink($private.'/staging-project-images/'.$old);
            } else {
                if (!$image) throw new RuntimeException('Choose a photo for the project.');
                $q=$pdo->prepare('INSERT INTO staging_gallery_projects (title,location,description,image_file) VALUES (?,?,?,?)'); $q->execute([$title,$location,$description,$image]);
            }
            redirectSelf();
        }
        if ($action === 'delete') {
            $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Project not found.');
            $q=$pdo->prepare('SELECT image_file FROM staging_gallery_projects WHERE id=?'); $q->execute([$id]); $old=$q->fetchColumn();
            if ($old===false) throw new RuntimeException('Project not found.');
            $q=$pdo->prepare('DELETE FROM staging_gallery_projects WHERE id=?'); $q->execute([$id]);
            if (is_string($old) && preg_match('/^[a-f0-9]{48}\\.jpg$/D',$old)) @unlink($private.'/staging-project-images/'.$old);
            redirectSelf();
        }
        throw new RuntimeException('Unknown action.');
    } catch (RuntimeException $e) { $error=$e->getMessage(); }
      catch (Throwable $e) { error_log('Gallery dashboard request failed'); $error='The request could not be completed. Please try again.'; }
}
$logged=!empty($_SESSION['authenticated']) && time()-(int)($_SESSION['last_activity'] ?? 0)<=1800;
if ($logged) $_SESSION['last_activity']=time();
$projects=[];
if ($logged) { try { $projects=$pdo->query('SELECT id,title,location,description FROM staging_gallery_projects ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { $error='The gallery database tables are not configured.'; } }
$csrf=esc($_SESSION['csrf']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Project dashboard | Chicago Luxe Kitchens and Baths</title><style>
body{font:16px system-ui,sans-serif;color:#232820;background:#f5f3ee;margin:0}main{max-width:900px;margin:auto;padding:24px}h1,h2{font-family:Georgia,serif}form,article{background:white;padding:20px;border:1px solid #dedbd3;border-radius:8px;margin:16px 0}label{display:block;margin:12px 0}input,textarea{box-sizing:border-box;width:100%;padding:10px;border:1px solid #777;border-radius:4px;font:inherit}button{padding:11px 17px;background:#394632;color:#fff;border:0;border-radius:4px;font:inherit;cursor:pointer}.danger{background:#8b302b}.error{color:#8b302b}img{width:140px;max-width:100%;border-radius:4px}details{margin:10px 0}summary{cursor:pointer}
</style></head><body><main><h1>Project dashboard</h1>
<?php if ($error!==''): ?><p class="error" role="alert"><?=esc($error)?></p><?php endif; ?>
<?php if (!$logged): ?><form method="post"><h2>Sign in</h2><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="action" value="login"><label>Email<input name="email" type="email" required autocomplete="username"></label><label>Password<input name="password" type="password" required autocomplete="current-password"></label><button>Sign in</button></form>
<?php else: ?><form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="action" value="logout"><button>Sign out</button></form><p><a href="/preview/admin/inquiries.php">Manage inquiries</a> · <a href="/preview/admin/pages.php">Edit page text</a> · <a href="/preview/admin/metadata.php">Edit search details</a> · <a href="/preview/admin/images.php">Edit website images</a> · <a href="/preview/admin/source.php">Advanced website editor</a></p><h2>Completed projects</h2><p>Add photos of work your business completed. Project information appears in the public gallery.</p>
<form method="post" enctype="multipart/form-data"><h2>Add a project</h2><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="action" value="save"><label>Project title<input name="title" maxlength="120" required></label><label>Location (optional)<input name="location" maxlength="120"></label><label>Description (optional)<textarea name="description" maxlength="2000"></textarea></label><label>Project photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><button>Add project</button></form>
<?php foreach($projects as $p): ?><article><img src="/preview/gallery.php?image=<?= (int)$p['id'] ?>" alt=""><h3><?=esc($p['title'])?></h3><p><?=esc($p['location'])?></p><details><summary>Edit project</summary><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><label>Title<input name="title" maxlength="120" required value="<?=esc($p['title'])?>"></label><label>Location<input name="location" maxlength="120" value="<?=esc($p['location'])?>"></label><label>Description<textarea name="description" maxlength="2000"><?=esc($p['description'])?></textarea></label><label>Replace photo (optional)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><button>Save changes</button></form></details><form method="post" onsubmit="return confirm('Delete this project?')"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button class="danger">Delete project</button></form></article><?php endforeach; endif; ?>
</main></body></html>

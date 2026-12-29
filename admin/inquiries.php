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
if (empty($_SESSION['authenticated']) || time()-(int)($_SESSION['last_activity'] ?? 0)>1800) {
    $_SESSION=[]; session_destroy(); header('Location: /preview/admin/'); exit;
}
$_SESSION['last_activity']=time();
$config=dirname(__DIR__,3).'/private/hostinger-db.php';
if (!is_file($config)) { http_response_code(503); exit('Inquiry storage is unavailable.'); }
try {
    $db=require $config;
    $pdo=new PDO('mysql:host='.$db['host'].';dbname='.$db['database'].';charset=utf8mb4',$db['username'],$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
} catch (Throwable $e) { http_response_code(503); exit('Inquiry storage is unavailable.'); }
function esc(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function input(string $name,int $max): string {
    $value=$_POST[$name]??'';
    if (!is_string($value) || mb_strlen($value)>$max) throw new RuntimeException('Check the inquiry fields.');
    return trim($value);
}
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $csrf=$_POST['csrf']??'';
    if (!is_string($csrf) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],$csrf)) { http_response_code(403); exit('Request expired. Reload and try again.'); }
    try {
        $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
        if (!$id || $id<1) throw new RuntimeException('Invalid inquiry.');
        $action=$_POST['action']??'';
        if ($action==='delete') {
            $q=$pdo->prepare('DELETE FROM staging_website_inquiries WHERE id=?');$q->execute([$id]);
        } elseif ($action==='update') {
            $name=input('full_name',120);$email=input('email',254);$phone=input('phone',40);$address=input('address',255);$description=input('description',5000);
            if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || $address==='') throw new RuntimeException('Enter a name, valid email and address.');
            $q=$pdo->prepare('UPDATE staging_website_inquiries SET full_name=?,email=?,phone=?,address=?,description=? WHERE id=?');$q->execute([$name,$email,$phone,$address,$description,$id]);
        } else throw new RuntimeException('Unknown action.');
        header('Location: /preview/admin/inquiries.php');exit;
    } catch (RuntimeException $e) { $error=$e->getMessage(); }
      catch (Throwable $e) { error_log('Inquiry dashboard request failed');$error='The request could not be completed.'; }
}
try { $rows=$pdo->query('SELECT id,created_at,full_name,email,phone,address,services,description,timeline FROM staging_website_inquiries ORDER BY id DESC LIMIT 100')->fetchAll(); }
catch (Throwable $e) { $rows=[];$error='Inquiries are temporarily unavailable.'; }
$csrf=esc((string)($_SESSION['csrf']??''));
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inquiries | Chicago Luxe Kitchens and Baths</title><style>
body{font:16px system-ui,sans-serif;color:#232820;background:#f5f3ee;margin:0}main{max-width:900px;margin:auto;padding:24px}h1{font-family:Georgia,serif}article{background:white;padding:20px;border:1px solid #dedbd3;border-radius:8px;margin:16px 0}label{display:block;margin:12px 0}input,textarea{box-sizing:border-box;width:100%;padding:10px;border:1px solid #777;border-radius:4px;font:inherit}button{padding:11px 17px;background:#394632;color:white;border:0;border-radius:4px;font:inherit;cursor:pointer}.danger{background:#8b302b}.error{color:#8b302b}summary{cursor:pointer}p{overflow-wrap:anywhere}
</style></head><body><main><p><a href="/preview/admin/">Back to dashboard</a></p><h1>Inquiries</h1><p>Showing the 100 most recent inquiries.</p><?php if ($error!==''):?><p class="error" role="alert"><?=esc($error)?></p><?php endif; ?>
<?php if (!$rows && $error===''):?><p>No inquiries yet.</p><?php endif; ?>
<?php foreach($rows as $r):?><article><h2><?=esc($r['full_name'])?></h2><p>Received <?=esc($r['created_at'])?></p><p><?=esc($r['email'])?> · <?=esc($r['phone'])?></p><p><?=esc($r['address'])?></p><p>Services: <?=esc($r['services'])?></p><p>Timeline: <?=esc($r['timeline'])?></p><p><?=nl2br(esc($r['description']))?></p><details><summary>Edit inquiry details</summary><form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><label>Name<input name="full_name" maxlength="120" required value="<?=esc($r['full_name'])?>"></label><label>Email<input name="email" type="email" maxlength="254" required value="<?=esc($r['email'])?>"></label><label>Phone<input name="phone" maxlength="40" value="<?=esc($r['phone'])?>"></label><label>Address<input name="address" maxlength="255" required value="<?=esc($r['address'])?>"></label><label>Project details<textarea name="description" maxlength="5000"><?=esc($r['description'])?></textarea></label><button>Save changes</button></form></details><form method="post" onsubmit="return confirm('Permanently delete this inquiry?')"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="danger">Delete inquiry</button></form></article><?php endforeach; ?></main></body></html>

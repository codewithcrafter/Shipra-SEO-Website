<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('contact_enquiries');
$pdo = db();
$detail = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $action = $_POST['action'] ?? '';
    if ($action === 'delete' && $id) {
        $pdo->prepare('DELETE FROM contact_enquiries WHERE id=?')->execute([$id]);
        header('Location: enquiries.php?deleted=1'); exit;
    }
    if (in_array($action, ['read','unread'], true) && $id) {
        $value = $action === 'read' ? 1 : 0;
        $pdo->prepare('INSERT INTO contact_enquiry_reads(enquiry_id,is_read) VALUES(?,?) ON DUPLICATE KEY UPDATE is_read=VALUES(is_read)')->execute([$id,$value]);
        header('Location: enquiries.php?id='.$id); exit;
    }
    if ($action === 'status' && $id && in_array($_POST['status'] ?? '', ['New','Contacted','Completed'], true)) {
        $pdo->prepare('UPDATE contact_enquiries SET status=? WHERE id=?')->execute([$_POST['status'],$id]);
        header('Location: enquiries.php?id='.$id.'&updated=1'); exit;
    }
}

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
if ($id) {
    $q=$pdo->prepare('SELECT e.*,COALESCE(r.is_read,0) is_read FROM contact_enquiries e LEFT JOIN contact_enquiry_reads r ON r.enquiry_id=e.id WHERE e.id=?');
    $q->execute([$id]); $detail=$q->fetch() ?: null; if($detail!==null)$detail['phone']=trim((string)($detail['phone']??''));
}
$search=trim($_GET['q']??''); $status=$_GET['status']??''; $readFilter=$_GET['read']??'';
$page=max(1,(int)($_GET['page']??1)); $perPage=15; $where=[]; $params=[];
if($search!==''){$where[]='(e.full_name LIKE ? OR e.email LIKE ? OR e.phone LIKE ? OR e.project_name LIKE ? OR e.message LIKE ?)';for($i=0;$i<5;$i++)$params[]="%$search%";}
if(in_array($status,['New','Contacted','Completed'],true)){$where[]='e.status=?';$params[]=$status;}
if($readFilter==='unread')$where[]='(r.is_read IS NULL OR r.is_read=0)';elseif($readFilter==='read')$where[]='r.is_read=1';
$condition=$where?' WHERE '.implode(' AND ',$where):'';
$q=$pdo->prepare('SELECT COUNT(*) FROM contact_enquiries e LEFT JOIN contact_enquiry_reads r ON r.enquiry_id=e.id'.$condition);$q->execute($params);$total=(int)$q->fetchColumn();
$pages=max(1,(int)ceil($total/$perPage));$page=min($page,$pages);
$q=$pdo->prepare('SELECT e.id,e.full_name,e.email,e.phone,e.has_website,e.website_url,e.project_name,e.selected_service,e.message,e.status,e.form_source,COALESCE(r.is_read,0) is_read,e.created_at FROM contact_enquiries e LEFT JOIN contact_enquiry_reads r ON r.enquiry_id=e.id'.$condition.' ORDER BY e.created_at DESC LIMIT '.$perPage.' OFFSET '.(($page-1)*$perPage));$q->execute($params);$rows=$q->fetchAll();foreach($rows as &$phoneRow)$phoneRow['phone']=trim((string)($phoneRow['phone']??''));unset($phoneRow);
$title='Contact Enquiries';
require __DIR__ . '/_header.php';
?>
<div class="page-heading"><div><h1>Contact enquiries</h1><p>Review and manage messages received through the website.</p></div></div>
<?php if(isset($_GET['deleted'])):?><div class="alert">Enquiry deleted.</div><?php elseif(isset($_GET['updated'])):?><div class="alert">Enquiry status updated.</div><?php endif;?>
<?php if($detail):
$dProj = trim((string)($detail['project_name'] ?? ''));
$dSvc = trim((string)($detail['selected_service'] ?? ''));
$detailProject = $dProj !== '' ? $dProj : ($dSvc !== '' && strcasecmp($dSvc, 'Callback Request') !== 0 ? $dSvc : '—');
?>
<section class="card"><div class="card-heading"><div><h2><?=e($detail['full_name'])?></h2><span class="notice">Enquiry #<?=$detail['id']?> - <?=e(date('F j, Y g:i a',strtotime($detail['created_at'])))?></span></div><span class="badge badge-<?=e(strtolower($detail['status']))?>"><?=e($detail['status'])?></span></div>
<div class="form-grid"><p><b>Email</b><br><a href="mailto:<?=e($detail['email'])?>"><?=e($detail['email'])?></a></p><p><b>Phone</b><br><?php if($detail['phone']!==''):?><a href="tel:<?=e(preg_replace('/[^0-9+]/','',$detail['phone']))?>"><?=e($detail['phone'])?></a><?php else:?>&mdash;<?php endif;?></p><p><b>Project</b><br><?=e($detailProject)?></p><p><b>Form source</b><br><?=e(ucfirst($detail['form_source']?:'contact'))?></p></div>
<div class="actions-row"><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$detail['id']?>"><select name="status" aria-label="Enquiry status"><option <?= $detail['status']==='New'?'selected':''?>>New</option><option <?= $detail['status']==='Contacted'?'selected':''?>>Contacted</option><option <?= $detail['status']==='Completed'?'selected':''?>>Completed</option></select><button class="btn btn-small"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>Update status</button></form>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="<?=$detail['is_read']?'unread':'read'?>"><input type="hidden" name="id" value="<?=$detail['id']?>"><button class="btn btn-light btn-small"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>Mark <?=$detail['is_read']?'unread':'read'?></button></form>
<form method="post" data-confirm="Delete this enquiry permanently?"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$detail['id']?>"><button class="btn btn-danger btn-small"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>Delete</button></form><a class="btn btn-light btn-small" href="enquiries.php"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>Back to inbox</a></div></section>
<?php endif;?>
<section class="card"><form method="get" class="toolbar"><label>Search<input name="q" value="<?=e($search)?>" placeholder="Name, email, phone, message"></label><label>Status<select name="status"><option value="">All statuses</option><?php foreach(['New','Contacted','Completed'] as $s):?><option <?=$status===$s?'selected':''?>><?=$s?></option><?php endforeach;?></select></label><label>Read state<select name="read"><option value="">All</option><option value="unread" <?=$readFilter==='unread'?'selected':''?>>Unread</option><option value="read" <?=$readFilter==='read'?'selected':''?>>Read</option></select></label><button class="btn btn-light"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>Filter</button><a class="btn btn-light" href="enquiries.php"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8M3 3v5h5"/></svg>Reset</a></form>
<div class="card-heading"><h2>Inbox <span class="notice">(<?=$total?>)</span></h2></div>
<?php if(!$rows):?><div class="empty-state">No enquiries match these filters.</div><?php else:?>
<div class="table-wrap"><table class="inbox-table"><thead><tr><th>Name</th><th>Contact</th><th>Project</th><th>Source</th><th>Received</th><th>Status</th><th>Read</th><th></th></tr></thead><tbody>
<?php foreach($rows as $row):
$projText = trim((string)($row['project_name'] ?? ''));
$svcText = trim((string)($row['selected_service'] ?? ''));
$msgText = trim((string)($row['message'] ?? ''));
$projectDisplay = $projText !== '' ? $projText : ($svcText !== '' && strcasecmp($svcText, 'Callback Request') !== 0 ? $svcText : '—');
$showMsg = $msgText !== '' && strcasecmp($msgText, 'Callback Request') !== 0 && strcasecmp($msgText, $svcText) !== 0 && strcasecmp($msgText, $projectDisplay) !== 0;
?><tr><td data-label="Name"><a class="table-primary" href="enquiries.php?id=<?=$row['id']?>"><?=e($row['full_name'])?></a></td><td data-label="Contact"><?=e($row['email'])?><div class="table-sub"><?=e($row['phone']!==''?$row['phone']:'—')?></div></td><td data-label="Project"><?=e($projectDisplay)?><?php if($row['has_website']!==null||!empty($row['website_url'])):?><div class="table-sub">Website: <?=$row['has_website']===null?'':((int)$row['has_website']===1?'Yes':'No')?><?=!empty($row['website_url'])?(($row['has_website']!==null?' · ':'').e($row['website_url'])):''?></div><?php endif;?><?php if($showMsg):?><div class="table-sub"><?=e(mb_strimwidth($msgText,0,70,'...'))?></div><?php endif;?></td><td data-label="Source"><?=e(ucfirst($row['form_source']?:'contact'))?></td><td data-label="Received"><?=e(date('M j, Y g:i a',strtotime($row['created_at'])))?></td><td data-label="Status"><span class="badge badge-<?=e(strtolower($row['status']))?>"><?=e($row['status'])?></span></td><td data-label="Read"><span class="badge <?=$row['is_read']?'':'badge-unread'?>"><?=$row['is_read']?'Read':'Unread'?></span></td><td data-label="Action"><a class="btn btn-light btn-small" href="enquiries.php?id=<?=$row['id']?>"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>Open</a></td></tr><?php endforeach;?>
</tbody></table></div><div class="pagination"><span>Page <?=$page?> of <?=$pages?> - <?=$total?> enquiries</span><div class="pagination-links"><?php if($page>1):?><a href="?<?=http_build_query(['q'=>$search,'status'=>$status,'read'=>$readFilter,'page'=>$page-1])?>"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>Previous</a><?php endif;?><?php if($page<$pages):?><a href="?<?=http_build_query(['q'=>$search,'status'=>$status,'read'=>$readFilter,'page'=>$page+1])?>">Next<svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a><?php endif;?></div></div><?php endif;?></section>
<?php require __DIR__ . '/_footer.php'; ?>

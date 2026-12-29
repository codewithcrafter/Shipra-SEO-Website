<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/blog_markdown.php';
require_permission('blog_management');
$error = '';
$edit = null;
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    if ($action === 'delete' && $id > 0) {
        $q = $pdo->prepare('SELECT slug, featured_image FROM blogs WHERE id=?'); $q->execute([$id]); $oldRow = $q->fetch();
        $oldImage = $oldRow['featured_image'] ?? '';
        $oldSlug = $oldRow['slug'] ?? '';
        $pdo->prepare('DELETE FROM blogs WHERE id=?')->execute([$id]);
        if ($oldImage && str_starts_with($oldImage, 'uploads/blogs/')) { $path=realpath(__DIR__.'/../'.$oldImage); $dir=realpath(__DIR__.'/../uploads/blogs'); if($path&&$dir&&str_starts_with($path,$dir.DIRECTORY_SEPARATOR)){@unlink($path);} }
        blog_sync_all($pdo, __DIR__ . '/..', $oldSlug);
        header('Location: blogs.php?deleted=1'); exit;
    }
    if ($action === 'toggle_status' && $id > 0) {
        $nextStatus = ($_POST['status'] ?? '') === 'published' ? 'published' : 'unpublished';
        $pdo->prepare('UPDATE blogs SET status=?, published_at=IF(?="published",COALESCE(published_at,NOW()),published_at) WHERE id=?')->execute([$nextStatus, $nextStatus, $id]);
        blog_sync_all($pdo, __DIR__ . '/..');
        header('Location: blogs.php?saved=1'); exit;
    }
    if ($action === 'save') {
        $titleText=trim($_POST['title']??''); $desc=trim($_POST['description']??''); $content=trim($_POST['content']??'');
        $category=trim($_POST['category']??''); $tags=trim($_POST['tags']??''); $author=trim($_POST['author_name']??'');
        $status=$_POST['status']??'draft'; $slug=slugify(trim($_POST['slug']??'')?:$titleText); $image=null;
        if (!in_array($status,['draft','published','unpublished'],true)) $status='draft';
        if (mb_strlen($titleText)<3 || $desc==='' || $content==='' || $author==='') $error='Title, description, content and author are required.';
        if (!$error && isset($_FILES['featured_image']) && $_FILES['featured_image']['error']!==UPLOAD_ERR_NO_FILE) {
            $file=$_FILES['featured_image']; $mime=is_uploaded_file($file['tmp_name'])?(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']):'';
            $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            if ($file['error']!==UPLOAD_ERR_OK || $file['size']>5*1024*1024 || !isset($allowed[$mime]) || @getimagesize($file['tmp_name'])===false) $error='Choose a valid JPEG, PNG or WebP image smaller than 5 MB.';
            else { $fileName=bin2hex(random_bytes(16)).'.'.$allowed[$mime]; if(!move_uploaded_file($file['tmp_name'],__DIR__.'/../uploads/blogs/'.$fileName))$error='Image upload failed.';else $image='uploads/blogs/'.$fileName; }
        } elseif (!$error && !empty($_POST['existing_featured_image'])) {
            $selectedRel = ltrim(str_replace('\\', '/', trim((string)$_POST['existing_featured_image'])), '/');
            if ((str_starts_with($selectedRel, 'uploads/blogs/') || str_starts_with($selectedRel, 'assets/images/')) && !str_contains($selectedRel, '..')) {
                $resolvedSel = realpath(__DIR__ . '/../' . $selectedRel);
                if ($resolvedSel && is_file($resolvedSel)) {
                    $image = $selectedRel;
                }
            }
        }
        if (!$error) {
            try {
                $previousSlug = null;
                if ($id) {
                    $q=$pdo->prepare('SELECT slug, featured_image FROM blogs WHERE id=?');$q->execute([$id]);$prevRow=$q->fetch();$previousImage=$prevRow['featured_image']??'';$previousSlug=$prevRow['slug']??null;
                    $sql='UPDATE blogs SET title=?,slug=?,description=?,content=?,category=?,tags=?,author_name=?,status=?,published_at=IF(?="published",COALESCE(published_at,NOW()),NULL)';$args=[$titleText,$slug,$desc,$content,$category,$tags,$author,$status,$status];
                    if($image){$sql.=',featured_image=?';$args[]=$image;}$sql.=' WHERE id=?';$args[]=$id;$pdo->prepare($sql)->execute($args);
                    if($image&&$previousImage&&str_starts_with($previousImage,'uploads/blogs/')){$old=realpath(__DIR__.'/../'.$previousImage);$dir=realpath(__DIR__.'/../uploads/blogs');if($old&&$dir&&str_starts_with($old,$dir.DIRECTORY_SEPARATOR)){@unlink($old);}}
                } else {
                    $pdo->prepare('INSERT INTO blogs(title,slug,description,content,category,tags,author_name,featured_image,status,published_at) VALUES(?,?,?,?,?,?,?,?,?,IF(?="published",NOW(),NULL))')->execute([$titleText,$slug,$desc,$content,$category,$tags,$author,$image,$status,$status]);
                }
                blog_sync_all($pdo, __DIR__ . '/..', ($previousSlug && $previousSlug !== $slug) ? $previousSlug : null);
                header('Location: blogs.php?saved=1'); exit;
            } catch (Throwable $e) { if($image){@unlink(__DIR__.'/../'.$image);} $error='Could not save the post. Check the slug and database schema.'; }
        }
    }
}
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) { $q=$pdo->prepare('SELECT * FROM blogs WHERE id=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch()?:null; }
$categoryNames=$pdo->query('SELECT name FROM blog_categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$mediaOptions=[];
foreach(glob(__DIR__.'/../uploads/blogs/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}',GLOB_BRACE)?:[] as $mp){$mediaOptions['uploads/blogs/'.basename($mp)]=basename($mp);}
foreach($pdo->query("SELECT DISTINCT featured_image FROM blogs WHERE featured_image IS NOT NULL AND featured_image != ''")->fetchAll(PDO::FETCH_COLUMN) as $mRel){$mRel=ltrim((string)$mRel,'/');if(is_file(__DIR__.'/../'.$mRel)&&!isset($mediaOptions[$mRel])){$mediaOptions[$mRel]=basename($mRel);}}
$defaultAuthor=$pdo->query("SELECT setting_value FROM admin_settings WHERE setting_key='default_blog_author'")->fetchColumn() ?: $_SESSION['admin']['name'];
$search=trim($_GET['q']??'');$statusFilter=$_GET['status']??'';$page=max(1,(int)($_GET['page']??1));$perPage=12;$conditions=[];$params=[];
if($search!==''){$conditions[]='(title LIKE ? OR slug LIKE ? OR tags LIKE ?)';array_push($params,"%$search%","%$search%","%$search%");}
if(in_array($statusFilter,['draft','published','unpublished'],true)){$conditions[]='status=?';$params[]=$statusFilter;}
$where=$conditions?' WHERE '.implode(' AND ',$conditions):'';$count=$pdo->prepare('SELECT COUNT(*) FROM blogs'.$where);$count->execute($params);$total=(int)$count->fetchColumn();$pages=max(1,(int)ceil($total/$perPage));$page=min($page,$pages);
$query=$pdo->prepare('SELECT id,title,slug,featured_image,status,category,author_name,published_at,updated_at FROM blogs'.$where.' ORDER BY COALESCE(published_at, updated_at) DESC LIMIT '.$perPage.' OFFSET '.(($page-1)*$perPage));$query->execute($params);$posts=$query->fetchAll();
$title='Manage Blogs';require __DIR__.'/_header.php';
?>
<div class="page-heading"><div><h1>Manage blogs</h1><p>Create, edit and publish your website articles.</p></div><a class="btn" href="blogs.php?new=1"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>New blog post</a></div>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php elseif(isset($_GET['saved'])):?><div class="alert">Blog post saved.</div><?php elseif(isset($_GET['deleted'])):?><div class="alert">Blog post deleted.</div><?php endif;?>
<?php if(isset($_GET['new'])||isset($_GET['edit'])||$error):?>
<section class="card"><div class="card-heading"><h2><?=$edit?'Edit blog post':'Add a blog post'?></h2><?php if($edit):?><a href="../blog/<?=rawurlencode($edit['slug'])?>" target="_blank" rel="noopener"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6ZM12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z"/></svg>Preview</a><?php endif;?></div><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e((string)($edit['id']??''))?>"><div class="form-grid"><label>Title<input name="title" required maxlength="240" value="<?=e($edit['title']??$_POST['title']??'')?>"></label><label>URL slug<input name="slug" maxlength="260" value="<?=e($edit['slug']??$_POST['slug']??'')?>" placeholder="Generated from the title"></label><label>Category<select name="category"><option value="">Choose a category</option><?php foreach($categoryNames as $cat):?><option <?=($edit['category']??$_POST['category']??'')===$cat?'selected':''?>><?=e($cat)?></option><?php endforeach;?></select></label><label>Tags<input name="tags" maxlength="500" value="<?=e($edit['tags']??$_POST['tags']??'')?>" placeholder="SEO, strategy, guides"></label><label>Author name<input name="author_name" required value="<?=e($edit['author_name']??$_POST['author_name']??$defaultAuthor)?>"></label><label>Publication status<select name="status"><?php foreach(['draft'=>'Draft','published'=>'Published','unpublished'=>'Unpublished'] as $key=>$label):?><option value="<?=$key?>" <?=($edit['status']??$_POST['status']??'draft')===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select></label><label class="form-full">Short description<textarea name="description" required rows="3"><?=e($edit['description']??$_POST['description']??'')?></textarea></label><label class="form-full">Full article content<textarea name="content" required rows="10"><?=e($edit['content']??$_POST['content']??'')?></textarea></label><label class="form-full">Featured image<input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp"><?php if(!empty($edit['featured_image'])):?><span class="notice">Current image: <?=e(basename($edit['featured_image']))?></span><?php endif;?></label><label class="form-full">Or choose from Media Library<select name="existing_featured_image"><option value="">-- Keep current / use uploaded file --</option><?php foreach($mediaOptions as $mVal=>$mLabel):?><option value="<?=e($mVal)?>" <?=($edit['featured_image']??'')===$mVal?'selected':''?>><?=e($mLabel)?></option><?php endforeach;?></select></label></div><button class="btn" type="submit"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1ZM8 4v6h8V4M8 20v-6h8v6"/></svg>Save post</button> <a class="btn btn-light" href="blogs.php"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>Cancel</a></form></section>
<?php endif;?>
<section class="card"><form method="get" class="toolbar"><label>Search posts<input name="q" value="<?=e($search)?>" placeholder="Title, slug or tags"></label><label>Status<select name="status"><option value="">All statuses</option><?php foreach(['draft','published','unpublished'] as $state):?><option value="<?=$state?>" <?=$statusFilter===$state?'selected':''?>><?=ucfirst($state)?></option><?php endforeach;?></select></label><button class="btn btn-light" type="submit"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>Filter</button><a class="btn btn-light" href="blogs.php"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8M3 3v5h5"/></svg>Reset</a></form><div class="card-heading"><h2>All posts <span class="notice">(<?=$total?>)</span></h2></div><?php if(!$posts):?><div class="empty-state">No blog posts match this search.</div><?php else:?><div class="table-wrap"><table><thead><tr><th>Title</th><th>Category</th><th>Published</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($posts as $post):?><tr><td data-label="Title"><div style="display:flex;align-items:center;gap:12px;"><?php if(!empty($post['featured_image'])):?><img src="../<?=e(ltrim($post['featured_image'],'/'))?>" alt="" style="width:52px;height:36px;object-fit:cover;border-radius:6px;flex-shrink:0;border:1px solid #eadfd9;"><?php endif;?><div><span class="table-primary"><?=e($post['title'])?></span><div class="table-sub">/blog/<?=e($post['slug'])?></div></div></div></td><td data-label="Category"><?=e($post['category']?:'Uncategorised')?></td><td data-label="Published"><?=e($post['published_at']?date('M j, Y',strtotime($post['published_at'])):'—')?></td><td data-label="Status"><span class="badge badge-<?=e($post['status'])?>"><?=e(ucfirst($post['status']))?></span></td><td data-label="Actions"><div class="actions-row"><a class="btn btn-light btn-small" href="blogs.php?edit=<?=$post['id']?>"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20l4.5-1 10-10a2.8 2.8 0 0 0-4-4l-10 10L4 20Z"/></svg>Edit</a><form method="post" style="display:inline;"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?=$post['id']?>"><input type="hidden" name="status" value="<?=$post['status']==='published'?'unpublished':'published'?>"><button class="btn btn-light btn-small" type="submit"><?=$post['status']==='published'?'Unpublish':'Publish'?></button></form><?php if($post['status']==='published'):?><a class="btn btn-light btn-small" target="_blank" rel="noopener" href="../blog/<?=rawurlencode($post['slug'])?>"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6ZM12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z"/></svg>Preview</a><?php endif;?><form method="post" data-confirm="Delete this blog post? This cannot be undone."><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$post['id']?>"><button class="btn btn-danger btn-small" type="submit"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>Delete</button></form></div></td></tr><?php endforeach;?></tbody></table></div><div class="pagination"><span>Page <?=$page?> of <?=$pages?> · <?=$total?> posts</span><div class="pagination-links"><?php if($page>1):?><a href="?<?=http_build_query(['q'=>$search,'status'=>$statusFilter,'page'=>$page-1])?>"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>Previous</a><?php endif;?><?php if($page<$pages):?><a href="?<?=http_build_query(['q'=>$search,'status'=>$statusFilter,'page'=>$page+1])?>">Next<svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a><?php endif;?></div></div><?php endif;?></section>
<?php require __DIR__.'/_footer.php'; ?>

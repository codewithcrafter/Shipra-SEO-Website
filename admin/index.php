<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$title = 'Dashboard';
$stats = [];
$pdo = db();
if (can('blog_management')) {
    $blogCounts = $pdo->query("SELECT COUNT(*) AS all_blogs, COALESCE(SUM(CASE WHEN status='published' THEN 1 ELSE 0 END),0) AS published, COALESCE(SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END),0) AS drafts FROM blogs")->fetch();
    $stats['all_blogs'] = (int)$blogCounts['all_blogs'];
    $stats['published'] = (int)$blogCounts['published'];
    $stats['drafts'] = (int)$blogCounts['drafts'];
    $recentBlogs = $pdo->query('SELECT title,slug,category,status,updated_at FROM blogs ORDER BY updated_at DESC LIMIT 6')->fetchAll();
}
if (can('contact_enquiries')) {
    $stats['enquiries'] = (int)$pdo->query('SELECT COUNT(*) FROM contact_enquiries')->fetchColumn();
    $stats['new_leads'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_enquiries WHERE status='New'")->fetchColumn();
    $stats['contacted_leads'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_enquiries WHERE status='Contacted'")->fetchColumn();
    $stats['completed_leads'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_enquiries WHERE status='Completed'")->fetchColumn();
    $recentEnquiries = $pdo->query('SELECT id,full_name,email,selected_service,status,created_at FROM contact_enquiries ORDER BY created_at DESC LIMIT 6')->fetchAll();
}
require __DIR__ . '/_header.php';
?>
<style id="dashboard-ui-fix">
/* Dashboard-only sizing and outline icon compatibility. */
.stat-icon > svg,.inline-icon{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.stat-icon > svg{display:block;width:1em;height:1em}
.grid-two .inline-icon{display:inline-block;width:1em;height:1em;vertical-align:middle}
.grid-two .card-heading{flex-wrap:wrap}
.grid-two .card-heading a{display:inline-flex;align-items:center;gap:5px;flex:none;white-space:nowrap}
.grid-two{grid-template-columns:minmax(0,1.3fr) minmax(400px,.7fr)}
.grid-two > .card,.grid-two .table-wrap{min-width:0;max-width:100%}
.grid-two table{width:100%;min-width:0}
.grid-two th,.grid-two td,.grid-two .table-primary,.grid-two .table-sub{overflow-wrap:anywhere;white-space:normal}
.grid-two th,.grid-two .badge{white-space:nowrap;overflow-wrap:normal}
@media(max-width:1200px){.grid-two{grid-template-columns:minmax(0,1fr)}}
@media(max-width:680px){.grid-two td[data-label="Contact"] .table-sub{grid-column:2;min-width:0}}
@media(max-width:380px){html{min-width:0}}
</style>
<div class="page-heading"><div><h1>Good to see you, Shipra Chauhan</h1><p>Here is what is happening with your website.</p></div><div class="quick-actions"><?php if(can('blog_management')):?><a class="btn" href="blogs.php?new=1"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>  Add blog post</a><?php endif;?><?php if(can('contact_enquiries')):?><a class="btn btn-light" href="enquiries.php"><svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>View inbox</a><?php endif;?></div></div>
<section class="stats-grid">
<?php if(can('blog_management')): ?><article class="stat-card"><div class="stat-head">Total blogs<span class="stat-icon stat-icon--blogs"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3.5h9l5 5V20a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z"/><path d="M14 3.5V9h5M8 13h8M8 17h8"/></svg></span></div><div class="stat-value"><?= $stats['all_blogs'] ?></div><div class="stat-note">All saved posts</div></article><article class="stat-card"><div class="stat-head">Published blogs<span class="stat-icon stat-icon--published"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg></span></div><div class="stat-value"><?= $stats['published'] ?></div><div class="stat-note">Visible to public</div></article><article class="stat-card"><div class="stat-head">Draft blogs<span class="stat-icon stat-icon--drafts"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20l4.5-1 10-10a2.8 2.8 0 0 0-4-4l-10 10L4 20Z"/><path d="M4 20h16"/></svg></span></div><div class="stat-value"><?= $stats['drafts'] ?></div><div class="stat-note">Saved for later</div></article><?php endif;?>
<?php if(can('contact_enquiries')): ?><article class="stat-card"><div class="stat-head">Total leads<span class="stat-icon stat-icon--leads"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span></div><div class="stat-value"><?= $stats['enquiries'] ?></div><div class="stat-note">All saved enquiries</div></article><article class="stat-card"><div class="stat-head">New leads<span class="stat-icon stat-icon--new"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></div><div class="stat-value"><?= $stats['new_leads'] ?></div><div class="stat-note">Awaiting follow-up</div></article><article class="stat-card"><div class="stat-head">Contacted leads<span class="stat-icon stat-icon--contacted"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/></svg></span></div><div class="stat-value"><?= $stats['contacted_leads'] ?></div><div class="stat-note">Follow-up in progress</div></article><article class="stat-card"><div class="stat-head">Completed leads<span class="stat-icon stat-icon--completed"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span></div><div class="stat-value"><?= $stats['completed_leads'] ?></div><div class="stat-note">Successfully completed</div></article><?php endif;?>
</section>
<div class="grid-two">
<?php if(can('blog_management')): ?><section class="card"><div class="card-heading"><h2>Recent blog posts</h2><a href="blogs.php">View all <svg class="inline-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></div><?php if(!$recentBlogs):?><div class="empty-state">No blog posts yet. Add your first post to get started.</div><?php else:?><div class="table-wrap"><table><thead><tr><th>Post</th><th>Category</th><th>Status</th><th>Updated</th></tr></thead><tbody><?php foreach($recentBlogs as $row):?><tr><td data-label="Post"><span class="table-primary"><?=e($row['title'])?></span></td><td data-label="Category"><?=e($row['category']?:'Uncategorised')?></td><td data-label="Status"><span class="badge badge-<?=e($row['status'])?>"><?=e(ucfirst($row['status']))?></span></td><td data-label="Updated"><?=e(date('M j, Y',strtotime($row['updated_at'])))?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><?php endif;?>
<?php if(can('contact_enquiries')): ?><section class="card"><div class="card-heading"><h2>Recent enquiries</h2><a href="enquiries.php">Open inbox <svg class="inline-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></div><?php if(!$recentEnquiries):?><div class="empty-state">No enquiries have been received yet.</div><?php else:?><div class="table-wrap"><table><thead><tr><th>Contact</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach($recentEnquiries as $row):?><tr><td data-label="Contact"><a class="table-primary" href="enquiries.php?id=<?=$row['id']?>"><?=e($row['full_name'])?></a><div class="table-sub"><?=e($row['email'])?></div></td><td data-label="Status"><span class="badge badge-<?=e(strtolower($row['status']))?>"><?=e($row['status'])?></span></td><td data-label="Date"><?=e(date('M j, Y',strtotime($row['created_at'])))?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><?php endif;?>
</div>
<?php if(!can('blog_management')&&!can('contact_enquiries')):?><section class="card"><div class="empty-state">Your account has no workspace permissions. Ask a Super Admin to grant access.</div></section><?php endif;?>
<?php require __DIR__ . '/_footer.php'; ?>


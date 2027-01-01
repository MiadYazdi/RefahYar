<?php
/** 6.18.2 — reversible soft deletion. Original requests and documents never move. */
if (!defined('ABSPATH')) exit;
function pz_lm_recycle_install() {
 if(get_option('pz_lm_recycle_schema')==='1')return;
 global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$t=$wpdb->prefix.'pz_loan_recycle';$c=$wpdb->get_charset_collate();
 dbDelta("CREATE TABLE {$t} (
 req_id bigint unsigned NOT NULL,
 deleted_by varchar(64) NOT NULL,
 deleted_at datetime NOT NULL,
 PRIMARY KEY  (req_id)
 ) {$c};");
 if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$t))===$t)update_option('pz_lm_recycle_schema','1',false);
}
add_action('init','pz_lm_recycle_install',6);
function pz_lm_is_trashed($id) {global $wpdb;return (bool)$wpdb->get_var($wpdb->prepare('SELECT req_id FROM '.$wpdb->prefix.'pz_loan_recycle WHERE req_id=%d',$id));}
function pz_lm_recycle_action($id,$restore=false) {
 if(!pz_lm_owner())return 'انتقال به سطل بازیافت و بازیابی فقط در اختیار مدیر اصلی است.';
 global $wpdb;$t=$wpdb->prefix.'pz_loan_recycle';$req=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_loan_reqs_table().' WHERE id=%d',$id),ARRAY_A);
 if(!$req)return 'پرونده یافت نشد.';
 $trashed=pz_lm_is_trashed($id);
 if($restore){
  if(!$trashed)return 'پرونده در سطل بازیافت نیست.';
  $cancel=$wpdb->get_var($wpdb->prepare('SELECT state FROM '.pz_lm_table('cancellations').' WHERE req_id=%d',$id));
  if($cancel!=='approved'){
   $q=pz_loan_prov_quota_info($req['province'],$req['loan_num']);
   if((int)$req['amount_mln']>$q['remaining_mln'])return 'بودجهٔ باقی‌ماندهٔ این دوره برای بازیابی پرونده کافی نیست.';
   $check=pz_loan_check_borrower($req['b_nid'],$req['province'],false,$id);
   if(!$check['ok'])return 'بازیابی مجاز نیست: '.$check['msg'];
   if($req['g_nid']){$g=pz_loan_check_guarantor($req['g_nid'],$req['b_nid'],$req['province'],$id);if(!$g['ok'])return 'بازیابی مجاز نیست: '.$g['msg'];}
  }
  $ok=$wpdb->delete($t,['req_id'=>$id],['%d']);
 }else{
  if($trashed)return 'پرونده قبلاً به سطل بازیافت منتقل شده است.';
  $ok=$wpdb->insert($t,['req_id'=>$id,'deleted_by'=>pz_lm_actor()['nid'],'deleted_at'=>current_time('mysql')]);
 }
 if(!$ok)return 'عملیات انجام نشد.';
 pz_lm_audit($restore?'restore_request':'trash_request',['req_id'=>$id,'loan_num'=>$req['loan_num']]);return '';
}
function pz_lm_recycle_ui($num) {
 if(!pz_lm_owner()){echo '<p>این بخش مخصوص مدیر اصلی است.</p>';return;}
 global $wpdb;$t=$wpdb->prefix.'pz_loan_recycle';$r=pz_loan_reqs_table();
 $rows=$wpdb->get_results($wpdb->prepare("SELECT r.*,t.deleted_at,t.deleted_by FROM {$r} r INNER JOIN {$t} t ON t.req_id=r.id WHERE r.loan_num=%d ORDER BY t.deleted_at DESC",$num),ARRAY_A);
 echo '<div class="lm-table-scroll"><table><thead><tr><th>شمارهٔ پرونده</th><th>وام‌گیرنده</th><th>استان</th><th>مبلغ</th><th>زمان انتقال</th><th>توسط</th><th>عملیات</th></tr></thead><tbody>';
 foreach($rows as $row){echo '<tr><td>'.(int)$row['id'].'</td><td>'.esc_html($row['b_first_name'].' '.$row['b_last_name']).'<small>'.esc_html($row['b_nid']).'</small></td><td>'.esc_html($row['province']).'</td><td>'.pz_lm_money($row['amount_mln']).'</td><td>'.esc_html($row['deleted_at']).'</td><td>'.esc_html($row['deleted_by']).'</td><td><div class="lm-recycle-actions">';pz_lm_form('restore_request',$num);echo '<input type="hidden" name="req_id" value="'.(int)$row['id'].'"><button class="pzl-btn" data-lm-confirm="پرونده با همان شناسه و اطلاعات قبلی بازگردانده شود؟">بازگردانی پرونده</button></form>';pz_lm_form('purge_request',$num);echo '<input type="hidden" name="req_id" value="'.(int)$row['id'].'"><input name="purge_confirm" required inputmode="numeric" autocomplete="off" pattern="'.(int)$row['id'].'" placeholder="شمارهٔ '.(int)$row['id'].' را وارد کنید" aria-label="برای تأیید حذف، شمارهٔ پروندهٔ '.(int)$row['id'].' را وارد کنید"><button type="submit" class="pzl-btn danger" data-lm-confirm="هشدار: پرونده و همهٔ مدارک اختصاصی آن برای همیشه حذف می‌شوند و بازگردانی ممکن نیست. ادامه می‌دهید؟">حذف دائمی پرونده و مدارک</button></form></div></td></tr>';}
 if(!$rows)echo '<tr><td colspan="7">سطل بازیافت این دوره خالی است.</td></tr>';echo '</tbody></table></div>';
}

/** Permanent purge is restricted to already-trashed cases and an explicit ID confirmation. */
function pz_lm_purge_request($id,$confirmation) {
 if(!pz_lm_owner())return 'حذف دائمی فقط برای مدیر اصلی مجاز است.';
 if((string)$id!==trim(pz_loan_en_num($confirmation)))return 'برای تأیید حذف دائمی، شمارهٔ ستون «شمارهٔ پرونده» را وارد کنید.';
 if(!pz_lm_is_trashed($id))return 'ابتدا پرونده را به سطل بازیافت منتقل کنید.';
 global $wpdb;$r=pz_loan_reqs_table();$row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$r} WHERE id=%d",$id),ARRAY_A);
 if(!$row)return 'پرونده یافت نشد.';
 $up=wp_upload_dir();$base=realpath($up['basedir'].'/pz-loan-forms');$files=[];
 // Delete only generated, request-specific files inside our own upload directory; never follow symlinks.
 if($base){foreach(glob($base.'/*/loan-'.$id.'-*')?:[] as $file){$real=realpath($file);if(is_link($file)||!$real||strpos($real,$base.DIRECTORY_SEPARATOR)!==0||!is_file($real))return 'مسیر مدرک ایمن نیست؛ حذف متوقف شد.';$files[]=$real;}}
 if(!empty($row['signed_form_path'])){
  $prefix=rtrim($up['baseurl'],'/').'/';
  if(strpos($row['signed_form_path'],$prefix)!==0)return 'مدرک خارج از فضای محلی است؛ حذف دائمی متوقف شد.';
  $expected=$up['basedir'].'/'.substr($row['signed_form_path'],strlen($prefix));
  if(file_exists($expected) && !in_array(realpath($expected),$files,true))return 'مالکیت فایل پیوست احراز نشد؛ حذف متوقف شد.';
 }
 foreach($files as $file){$url=rtrim($up['baseurl'],'/').'/'.ltrim(substr($file,strlen(realpath($up['basedir']))),'/');if($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$r} WHERE signed_form_path=%s AND id!=%d",$url,$id)))return 'فایل مدرک در پروندهٔ دیگری استفاده شده است؛ حذف متوقف شد.';}
 foreach($files as $file){if(!is_writable(dirname($file)))return 'مجوز پاک‌کردن مدارک روی سرور وجود ندارد.';}
 foreach($files as $file){if(!unlink($file))return 'پاک‌کردن یکی از مدارک انجام نشد؛ پرونده برای بررسی نگه داشته شد.';}
 $wpdb->query('START TRANSACTION');
 if($wpdb->delete($r,['id'=>$id])===false || $wpdb->delete(pz_lm_table('cancellations'),['req_id'=>$id])===false || $wpdb->delete($wpdb->prefix.'pz_loan_recycle',['req_id'=>$id])===false){$wpdb->query('ROLLBACK');return 'حذف اطلاعات انجام نشد.';}
 $wpdb->query('COMMIT');pz_lm_audit('purge_request',['req_id'=>$id,'loan_num'=>$row['loan_num'],'files_deleted'=>count($files)]);return '';
}

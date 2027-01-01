<?php
/** Access-only patch for the user-supplied 6.18.7 baseline. No schema/UI layout changes. */
if (!defined('ABSPATH')) exit;

function pz_lr_policy() { return get_option('pz_loan_approved_roster_v1', []); }
function pz_lr_live() { $p=pz_lr_policy();return !empty($p['state']); }
function pz_lr_clean($nid) {return preg_replace('/\D/','',pz_loan_en_num((string)$nid));}
function pz_lr_exception($nid) {
 $p=pz_lr_policy();return in_array(pz_lr_clean($nid),(array)($p['exceptions']??[]),true);
}
function pz_lr_allowed($nid) {
 $nid=pz_lr_clean($nid);if(strlen($nid)!==10)return false;
 $p=pz_lr_policy();
 if(in_array($nid,(array)($p['exceptions']??[]),true))return true;
 if(($p['state']??'')!=='ready' || empty($p['members'][$nid]))return false;
 $disabled=get_option('pz_lm_disabled_reps',[]);if(!empty($disabled[$nid]))return false;
 global $wpdb;
 return (bool)$wpdb->get_var($wpdb->prepare('SELECT id FROM '.pz_acc_table('loan').' WHERE nid=%s AND active=1',$nid));
}
function pz_lr_current_nid() {
 $me=function_exists('pz_hr_current')?pz_hr_current():null;
 if(!empty($me['nid']))return pz_lr_clean($me['nid']);
 return function_exists('pz_car_current_nid')?pz_lr_clean(pz_car_current_nid()):'';
}
function pz_lr_ceos() {
 global $wpdb;return $wpdb->get_results('SELECT nid,first_name,last_name FROM '.pz_hr_table('staff')." WHERE role='ceo' AND active=1",ARRAY_A);
}
function pz_lr_save_policy($p) {
 update_option('pz_loan_approved_roster_v1',$p,false);
 if(pz_lr_policy()!==$p)throw new RuntimeException('policy write');
}
/** MyISAM-safe staging: no claim of rollback. Existing rows are never deleted.
 * Back up before each write; publish the final allow-list only after all rows verify.
 * Interrupted operations stay fail-closed for provincial access and can be retried.
 */
function pz_lr_apply($ceo_nid,$extra=null) {
 if(!current_user_can('manage_options') || !pz_lm_owner())return ['ok'=>false,'msg'=>'فقط مدیر اصلی اجازه دارد.'];
 global $wpdb;
 $key=$wpdb->prefix.'pz_loan_roster_v1';
 if(!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,10)',$key)))return ['ok'=>false,'msg'=>'عملیات دیگری در جریان است؛ دوباره تلاش کنید.'];
 $count=0;
 try {
  $before=pz_lr_policy();
  if(!$extra && ($before['state']??'')==='importing' && !empty($before['pending_extra']))$extra=$before['pending_extra'];
  if(!$extra && ($before['state']??'')==='ready')return ['ok'=>true,'msg'=>'فهرست قبلاً اعمال شده؛ دوباره بازنویسی نشد.'];
  if($extra && ($before['state']??'')!=='ready' && (($before['pending_extra']??null)!==$extra))throw new RuntimeException('ابتدا اعمال فهرست ۲۹ نفره را کامل کنید.');
  if(!$extra) {
   $ceos=array_column(pz_lr_ceos(),'nid');$ceo_nid=pz_lr_clean($ceo_nid);
   if(!in_array($ceo_nid,$ceos,true))throw new RuntimeException('حساب موجود محمد یزدی را از فهرست مدیران اصلی انتخاب کنید.');
   $rows=require __DIR__.'/approved-roster-data.php';
   if(count($rows)!==29)throw new RuntimeException('فایل فهرست معتبر نیست.');
   $exceptions=array_values(array_unique(['4480185471','4609973545',$ceo_nid]));
   if(count($exceptions)!==3)throw new RuntimeException('سه حساب استثنا باید مستقل باشند.');
  } else {$rows=[$extra];$exceptions=$before['exceptions'];}
  foreach($rows as $row) {
   if(!preg_match('/^[0-9]{10}$/',$row['nid']) || !preg_match('/^09[0-9]{9}$/',$row['mobile']) || !$row['first_name'] || !$row['last_name'] || !in_array($row['province'],pz_loan_provinces_list(),true))throw new RuntimeException('کد ملی۱۰رقمی، همراه۰۹، نام و استان معتبر لازم است.');
   if(in_array($row['nid'],$exceptions,true))throw new RuntimeException('حساب استثنا از این فرم تغییر نمی‌کند.');
  }
  pz_people_ready();pz_acc_ready();pz_loan_ensure_tables();
  $pt=pz_people_table();$at=pz_acc_table('loan');$rt=pz_loan_reps_table();
  foreach([$pt,$at,$rt] as $t)if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($t)))!==$t)throw new RuntimeException('جدول لازم موجود نیست؛ هیچ داده‌ای وارد نشد.');
  $backup_key=$extra?'pz_loan_roster_extra_backup_'.hash('sha256',$extra['nid']):'pz_loan_roster_original_backup_v1';
  $backup=['policy'=>$before,'disabled'=>get_option('pz_lm_disabled_reps',[]),'tables'=>[],'created_at'=>current_time('mysql')];
  foreach([$pt,$at,$rt] as $t)foreach($rows as $row){
   $old=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t} WHERE nid=%s",$row['nid']),ARRAY_A);
   if($wpdb->last_error)throw new RuntimeException('خواندن پشتیبان ناموفق بود.');
   $backup['tables'][$t][$row['nid']]=$old;
  }
  if(!get_option($backup_key)) {
   if(!add_option($backup_key,$backup,'',false))throw new RuntimeException('پشتیبان داخلی ثبت نشد.');
  }
  // Preserve a retry's original backup. No other service/employee rows are touched.
  $staged=$before;$staged['state']='importing';$staged['exceptions']=$exceptions;
  $staged['members']=$before['members']??[];if($extra)$staged['pending_extra']=$extra;pz_lr_save_policy($staged);
  foreach($rows as $row){
   $nid=$row['nid'];
   $data=['nid'=>$nid,'first_name'=>$row['first_name'],'last_name'=>$row['last_name'],'mobile'=>$row['mobile'],'region'=>$row['province'],'active'=>1];
   pz_lr_upsert($pt,$nid,$data);
   $data=['nid'=>$nid,'first_name'=>$row['first_name'],'last_name'=>$row['last_name'],'mobile'=>$row['mobile'],'active'=>1];
   pz_lr_upsert($at,$nid,$data);
   $data=['nid'=>$nid,'full_name'=>$row['first_name'].' '.$row['last_name'],'mobile'=>$row['mobile'],'province'=>$row['province'],'is_super'=>0];
   pz_lr_upsert($rt,$nid,$data);
   $staged['members'][$nid]=true;$count++;
  }
  $disabled=get_option('pz_lm_disabled_reps',[]);foreach($rows as $row)$disabled[$row['nid']]=0;
  update_option('pz_lm_disabled_reps',$disabled,false);
  if(get_option('pz_lm_disabled_reps',[])!==$disabled)throw new RuntimeException('ثبت وضعیت مسئولان کامل نشد.');
  unset($staged['pending_extra']);$staged['state']='ready';$staged['updated_at']=current_time('mysql');pz_lr_save_policy($staged);
  return ['ok'=>true,'msg'=>$extra?'فرد به ورود سایت و مجوز کارت و ثبت وام استان افزوده شد.':'۲۹ نفر با موفقیت ثبت شدند؛ مجوز مؤثر وام فقط برای فهرست و سه استثنا فعال است.'];
 } catch(Throwable $e) {
  return ['ok'=>false,'msg'=>'عملیات کامل نشد: '.$e->getMessage().' تعداد ردیف کامل‌شده: '.$count.'. در MyISAM بازگشت تراکنشی نداریم؛ اطلاعات ثبت‌شده و پشتیبان محفوظ‌اند. اگر مرحلهٔ نوشتن شروع شده، دسترسی وام مسئولان تا تکمیل مجدد بسته می‌ماند. همان عملیات را دوباره اجرا کنید.'];
 } finally {$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$key));}
}
function pz_lr_upsert($table,$nid,$data) {
 global $wpdb;
 $old=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE nid=%s",$nid),ARRAY_A);
 if($wpdb->last_error)throw new RuntimeException('خواندن ردیف ناموفق بود.');
 if($old)$ok=$wpdb->update($table,$data,['id'=>$old['id']]);
 else $ok=$wpdb->insert($table,$data);
 if($ok===false)throw new RuntimeException('ذخیرهٔ یکی از ردیف‌ها ناموفق بود.');
 $check=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE nid=%s",$nid),ARRAY_A);
 foreach($data as $k=>$v)if(!isset($check[$k]) || (string)$check[$k]!== (string)$v)throw new RuntimeException('تأیید ردیف ذخیره‌شده ناموفق بود.');
}
// The temporary parallel page is retired; old bookmarks go to the existing tab.
add_action('admin_init',function(){
 if(($_GET['page']??'')==='pz-approved-roster' && current_user_can('manage_options')){
  wp_safe_redirect(admin_url('admin.php?page=pz-people&tab=loan'));exit;
 }
});

/** Existing service add/import/toggle entry points use this one enrollment path. */
function pz_lr_existing_grant($nid) {
 if(!pz_lm_owner())return ['ok'=>false,'code'=>'forbidden','msg'=>'تغییر مجوز وام فقط توسط مدیر اصلی مجاز است.'];
 $nid=pz_lr_clean($nid);$policy=pz_lr_policy();
 if(($policy['state']??'')!=='ready')return ['ok'=>false,'code'=>'invalid','msg'=>'عملیات قبلی کامل نشده است؛ ابتدا وضعیت ورود فهرست را با مدیر فنی بررسی کنید.'];
 if(pz_lr_exception($nid) || pz_lr_allowed($nid))return ['ok'=>false,'code'=>'dup','msg'=>'این فرد از قبل مجاز است.'];
 $person=pz_people_get($nid);
 if(!$person)return ['ok'=>false,'code'=>'notfound','msg'=>'این فرد در فهرست کارکنان فعال نیست یا وجود ندارد؛ اول در زبانهٔ «فهرست کارکنان» او را با نام، موبایل و استان کامل و فعال کنید.'];
 $person=(array)$person;
 if(trim((string)($person['first_name']??''))==='' || trim((string)($person['last_name']??''))==='')return ['ok'=>false,'code'=>'invalid','msg'=>'نام یا نام خانوادگی این فرد در فهرست کارکنان خالی است؛ اول در زبانهٔ «فهرست کارکنان» اصلاح کنید.'];
 if(!preg_match('/^09[0-9]{9}$/',pz_lr_clean($person['mobile']??'')))return ['ok'=>false,'code'=>'invalid','msg'=>'شمارهٔ موبایل این فرد معتبر نیست (باید ۱۱ رقم و با ۰۹ شروع شود)؛ اول در زبانهٔ «فهرست کارکنان» اصلاح کنید.'];
 global $wpdb;
 $rep=$wpdb->get_row($wpdb->prepare('SELECT province FROM '.pz_loan_reps_table().' WHERE nid=%s',$nid),ARRAY_A);
 $province=trim((string)($person['region']??''));
 $province=['چهارمحال'=>'چهارمحال و بختیاری','کهگیلویه و بویر احمد'=>'کهگیلویه و بویراحمد'][$province]??$province;
 if(!in_array($province,pz_loan_provinces_list(),true))$province=$rep['province']??'';
 if(!in_array($province,pz_loan_provinces_list(),true))return ['ok'=>false,'code'=>'invalid','msg'=>'استان فرد مشخص نیست؛ در فهرست کارکنان، استان/منطقه را اصلاح و دوباره اضافه کنید.'];
 $row=['nid'=>$nid,'first_name'=>$person['first_name']??'','last_name'=>$person['last_name']??'','mobile'=>$person['mobile']??'','province'=>$province];
 $res=pz_lr_apply('',$row);
 return ['ok'=>$res['ok'],'code'=>$res['ok']?'added':'invalid','msg'=>$res['msg']];
}
function pz_lr_existing_revoke($id) {
 if(!pz_lm_owner())return false;
 global $wpdb;$table=pz_acc_table('loan');
 $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id=%d",$id),ARRAY_A);
 if(!$row || pz_lr_exception($row['nid']))return false;
 $key=$wpdb->prefix.'pz_loan_roster_v1';
 if(!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,10)',$key)))return false;
 try{
  $p=pz_lr_policy();if(($p['state']??'')!=='ready')return false;
  $backup=['policy'=>$p,'access_row'=>$row,'created_at'=>current_time('mysql')];
  if(!add_option('pz_lr_revoke_'.wp_generate_uuid4(),$backup,'',false))return false;
  unset($p['members'][$row['nid']]);pz_lr_save_policy($p);
  // Soft revoke only: do not delete login, representative or historical case rows.
  return $wpdb->update($table,['active'=>0],['id'=>$id])!==false;
 }catch(Throwable $e){return false;}
 finally{$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$key));}
}
function pz_lr_effective_rows($query='',$limit=300) {
 global $wpdb;$p=pz_lr_policy();$ids=array_unique(array_merge(array_keys($p['members']??[]),$p['exceptions']??[]));$out=[];
 foreach($ids as $nid){
  $nid=(string)$nid;if(!pz_lr_allowed($nid))continue;
  $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_acc_table('loan').' WHERE nid=%s',$nid),ARRAY_A);
  if(!$row){
   $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_people_table().' WHERE nid=%s',$nid),ARRAY_A);
   if(!$row)$row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_hr_table('staff').' WHERE nid=%s',$nid),ARRAY_A);
   $row=$row?:['nid'=>$nid];$row['id']=0;
  }
  $row=array_merge(['id'=>0,'nid'=>$nid,'first_name'=>'','last_name'=>'','mobile'=>'','unit'=>''],$row);
  if($query!=='' && stripos(implode(' ',[$row['nid'],$row['first_name'],$row['last_name'],$row['mobile']]),$query)===false)continue;
  $row['pz_lr_exception']=pz_lr_exception($nid);$out[]=(object)$row;
 }
 usort($out,function($a,$b){return strcmp($a->last_name,$b->last_name);});
 return array_slice($out,0,$limit);
}

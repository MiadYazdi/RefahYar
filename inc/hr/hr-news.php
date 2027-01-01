<?php
/** مدیریت خبرها از داخل کارتابل HR؛ دسترسی انحصاری به کد ملی مجاز. */
if ( ! defined( 'ABSPATH' ) ) exit;

function pz_hr_news_allowed() {
	$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	return is_array( $me ) && isset( $me['nid'] ) && (string) $me['nid'] === '0077587782';
}
function pz_hr_news_url( $args = [] ) {
	$url = function_exists( 'pz_hr_page_url' ) ? pz_hr_page_url() : home_url( '/hr/' );
	return add_query_arg( array_merge( [ 'view' => 'news' ], $args ), $url );
}
/** بارگذاری رسانهٔ خبر با سقف قطعی ۲۰ مگابایت و نوع فایل محدود. */
function pz_hr_news_upload_attachment( $key, $kind ) {
	if ( empty( $_FILES[ $key ] ) || empty( $_FILES[ $key ]['name'] ) ) return 0;
	$file = $_FILES[ $key ];
	if ( ! empty( $file['error'] ) ) wp_die( 'بارگذاری فایل انجام نشد؛ خطای انتخاب/انتقال فایل را بررسی کنید.' );
	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) wp_die( 'فایل بارگذاری‌شده معتبر نیست.' );
	if ( (int) $file['size'] > 20 * MB_IN_BYTES ) wp_die( 'حجم هر تصویر یا فیلم حداکثر ۲۰ مگابایت است.' );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$mimes = $kind === 'video'
		? [ 'mp4' => 'video/mp4', 'webm' => 'video/webm' ]
		: [ 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' ];
	$upload = wp_handle_upload( $file, [ 'test_form' => false, 'mimes' => $mimes ] );
	if ( ! empty( $upload['error'] ) ) wp_die( 'بارگذاری فایل انجام نشد: ' . esc_html( $upload['error'] ) );
	$expected = $kind === 'video' ? [ 'video/mp4', 'video/webm' ] : [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ];
	if ( ! in_array( $upload['type'], $expected, true ) ) {
		wp_delete_file( $upload['file'] );
		wp_die( $kind === 'video' ? 'فقط فایل MP4 یا WebM پذیرفته می‌شود.' : 'قالب تصویر پذیرفته نمی‌شود.' );
	}
	$attachment = [
		'post_mime_type' => $upload['type'],
		'post_title'     => sanitize_text_field( pathinfo( $upload['file'], PATHINFO_FILENAME ) ),
		'post_status'    => 'inherit',
	];
	$id = wp_insert_attachment( $attachment, $upload['file'], 0, true );
	if ( is_wp_error( $id ) ) wp_die( 'ثبت فایل در کتابخانهٔ رسانه انجام نشد.' );
	$metadata = wp_generate_attachment_metadata( $id, $upload['file'] );
	if ( is_array( $metadata ) ) wp_update_attachment_metadata( $id, $metadata );
	return absint( $id );
}

add_action( 'template_redirect', 'pz_hr_news_handle', 1 );
function pz_hr_news_handle() {
	if ( strtoupper( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' || empty( $_POST['pz_hr_news_action'] ) ) return;
	if ( ! pz_hr_news_allowed() ) wp_die( 'اجازهٔ مدیریت خبر را ندارید.', 'دسترسی غیرمجاز', [ 'response' => 403 ] );
	$action = sanitize_key( wp_unslash( $_POST['pz_hr_news_action'] ) );
	if ( ! in_array( $action, [ 'save', 'delete' ], true ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_pz_hr_news_nonce'] ?? '' ) ), 'pz_hr_news_' . $action ) ) {
		wp_die( 'درخواست معتبر نیست یا زمان آن پایان یافته است.', 'درخواست نامعتبر', [ 'response' => 403 ] );
	}
	if ( ! function_exists( 'pz_news_table_ready' ) || ! pz_news_table_ready() ) wp_die( 'جدول اخبار آماده نیست.' );
	global $wpdb;
	$table = pz_news_table();
	$id = absint( $_POST['id'] ?? 0 );
	if ( $action === 'delete' ) {
		$wpdb->delete( $table, [ 'id' => $id ], [ '%d' ] );
		wp_safe_redirect( pz_hr_news_url( [ 'newsmsg' => 'deleted' ] ) ); exit;
	}
	$title = pz_news_kses_rich( wp_unslash( $_POST['title'] ?? '' ) );
	$lead = pz_news_kses_rich( wp_unslash( $_POST['lead'] ?? '' ) );
	$source = pz_news_kses_rich( wp_unslash( $_POST['source'] ?? '' ) );
	$content = pz_news_kses_rich( wp_unslash( $_POST['content'] ?? '' ) );
	$category = sanitize_key( wp_unslash( $_POST['category'] ?? 'image' ) );
	if ( ! isset( pz_news_categories()[ $category ] ) ) $category = 'image';
	$image_id = absint( $_POST['image_id'] ?? 0 );
	$video_id = absint( $_POST['video_id'] ?? 0 );
	if ( ! empty( $_POST['remove_image'] ) ) $image_id = 0;
	if ( ! empty( $_POST['remove_video'] ) ) $video_id = 0;
	$new_image = pz_hr_news_upload_attachment( 'news_image', 'image' );
	$new_video = pz_hr_news_upload_attachment( 'news_video', 'video' );
	if ( $new_image ) $image_id = $new_image;
	if ( $new_video ) $video_id = $new_video;
	$has_image = $image_id && wp_attachment_is_image( $image_id );
	$video_mime = $video_id ? (string) get_post_mime_type( $video_id ) : '';
	$has_video = $video_id && in_array( $video_mime, [ 'video/mp4', 'video/webm' ], true );
	if ( ! $has_image && ! $has_video ) wp_die( 'برای انتشار باید دست‌کم یک تصویر معتبر یا یک فیلم MP4/WebM بارگذاری یا نگه‌داری شود.' );
	$featured = sanitize_key( wp_unslash( $_POST['featured_media'] ?? '' ) );
	if ( $has_image && $has_video ) {
		if ( ! in_array( $featured, [ 'image', 'video' ], true ) ) wp_die( 'وقتی تصویر و فیلم هر دو موجودند، رسانهٔ نمایشی در کارت خبر را انتخاب کنید.' );
	} else {
		$featured = $has_video ? 'video' : 'image';
	}
	if ( trim( wp_strip_all_tags( $title ) ) === '' || trim( wp_strip_all_tags( $lead ) ) === '' || trim( wp_strip_all_tags( $source ) ) === '' || trim( wp_strip_all_tags( $content ) ) === '' ) {
		wp_die( 'تیتر، لید، متن خبر و منبع خبر را کامل کنید.' );
	}
	$now = current_time( 'mysql' );
	$data = [ 'title' => $title, 'lead_text' => $lead, 'source_text' => $source, 'content' => $content, 'category' => $category, 'image_id' => $has_image ? $image_id : 0, 'video_id' => $has_video ? $video_id : 0, 'featured_media' => $featured, 'updated_at' => $now ];
	$formats = [ '%s','%s','%s','%s','%s','%d','%d','%s','%s' ];
	if ( $id ) {
		if ( ! pz_news_get( $id ) ) wp_die( 'خبر موردنظر پیدا نشد.' );
		$result = $wpdb->update( $table, $data, [ 'id' => $id ], $formats, [ '%d' ] );
	} else {
		$data['published_at'] = $now; $data['created_at'] = $now;
		$formats[] = '%s'; $formats[] = '%s';
		$result = $wpdb->insert( $table, $data, $formats );
	}
	if ( false === $result ) wp_die( 'ذخیرهٔ خبر انجام نشد: ' . esc_html( $wpdb->last_error ) );
	wp_safe_redirect( pz_hr_news_url( [ 'newsmsg' => 'saved' ] ) ); exit;
}

function pz_hr_news_view() {
	if ( ! pz_hr_news_allowed() ) { echo '<section class="pz-hr-card"><h2>دسترسی ندارید</h2><p>این بخش فقط برای حساب مجاز در دسترس است.</p></section>'; return; }
	if ( function_exists( 'pz_back_link' ) && function_exists( 'pz_hr_page_url' ) ) echo pz_back_link( add_query_arg( 'dash_section', 'management', pz_hr_page_url() ), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( ! pz_news_table_ready() ) { echo '<section class="pz-hr-card"><h2>مدیریت خبرها</h2><p>جدول اخبار آماده نیست؛ لطفاً با مدیر سامانه تماس بگیرید.</p></section>'; return; }
	$id = absint( $_GET['id'] ?? 0 );
	$item = $id ? pz_news_get( $id ) : null;
	$editing = $id && $item;
	global $wpdb;
	$per_page = 5;
	$news_page = max( 1, absint( $_GET['news_page'] ?? 1 ) );
	$news_total = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . pz_news_table() ); // phpcs:ignore WordPress.DB.PreparedSQL
	$news_pages = max( 1, (int) ceil( $news_total / $per_page ) );
	$news_page = min( $news_page, $news_pages );
	$news_offset = ( $news_page - 1 ) * $per_page;
	$rows = $wpdb->get_results( $wpdb->prepare(
		'SELECT id,title,category,image_id,video_id,featured_media,published_at FROM ' . pz_news_table() . ' ORDER BY published_at DESC,id DESC LIMIT %d OFFSET %d',
		$per_page,
		$news_offset
	) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$cats = pz_news_categories();
	?>
	<section class="pz-hr-card pz-hr-news">
		<header class="pz-hr-news-head"><div><span class="pz-hr-news-eyebrow">سامانهٔ اخبار</span><h2>مدیریت خبرها</h2><p>ثبت و انتشار خبر با متن‌آرایی، تصویر و فیلم</p></div></header>
		<?php if ( isset( $_GET['newsmsg'] ) ) : ?><div class="pz-hr-alert ok" role="status"><?php echo esc_html( sanitize_key( wp_unslash( $_GET['newsmsg'] ) ) === 'deleted' ? 'خبر حذف شد.' : 'خبر ذخیره و منتشر شد.' ); ?></div><?php endif; ?>
		<form method="post" enctype="multipart/form-data" class="pz-hr-news-form">
			<?php wp_nonce_field( 'pz_hr_news_save', '_pz_hr_news_nonce' ); ?>
			<input type="hidden" name="pz_hr_news_action" value="save"><input type="hidden" name="id" value="<?php echo esc_attr( $editing ? $item->id : 0 ); ?>">
			<div class="pz-hr-rich-field"><label for="pz-hr-news-title">تیتر خبر</label><?php pz_hr_news_rich_editor( 'title', $item->title ?? '', 'pz-hr-news-title' ); ?></div>
			<div class="pz-hr-rich-field pz-hr-news-lead-field"><label for="pz-hr-news-lead">لید / خلاصهٔ کارت</label><?php pz_hr_news_rich_editor( 'lead', $item->lead_text ?? '', 'pz-hr-news-lead' ); ?><small>در کارت خبر، لید حداکثر سه خط است؛ متن کامل خبر دست‌نخورده می‌ماند.</small></div>
			<label>بخش خبر<select name="category"><?php foreach ( $cats as $slug => $label ) : ?><option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $item->category ?? 'image', $slug ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
			<div class="pz-hr-rich-field"><label for="pz-hr-news-source">منبع خبر</label><?php pz_hr_news_rich_editor( 'source', $item->source_text ?? '', 'pz-hr-news-source' ); ?></div>
			<div class="pz-hr-media-fields">
				<div class="pz-hr-media-field" data-media-field="image">
					<label for="pz-hr-news-image">تصویر خبر <small>JPG، PNG، GIF یا WebP · حداکثر ۲۰ مگابایت</small></label>
					<input id="pz-hr-news-image" type="file" name="news_image" accept="image/jpeg,image/png,image/gif,image/webp" data-max-bytes="20971520" data-media-input="image">
					<input type="hidden" name="image_id" value="<?php echo esc_attr( (int) ( $item->image_id ?? 0 ) ); ?>"><input type="hidden" name="remove_image" value="0">
					<div class="pz-hr-news-picked-file" data-picked-media="image" hidden><span data-picked-name="image"></span><button type="button" data-clear-file="image">لغو انتخاب</button></div>
					<?php if ( ! empty( $item->image_id ) ) : ?><div class="pz-hr-news-current-image" data-current-media="image"><?php echo wp_get_attachment_image( (int) $item->image_id, 'medium', false, [ 'alt' => 'تصویر فعلی خبر' ] ); ?><button class="pz-hr-news-remove-media" type="button" data-remove-media="image">حذف تصویر از این خبر</button></div><div class="pz-hr-news-remove-note" data-remove-note="image" hidden>تصویر با ذخیرهٔ فرم از این خبر برداشته می‌شود. <button type="button" data-undo-remove="image">بازگردانی</button></div><?php endif; ?>
				</div>
				<div class="pz-hr-media-field" data-media-field="video">
					<label for="pz-hr-news-video">فیلم خبر <small>MP4 یا WebM · حداکثر ۲۰ مگابایت</small></label>
					<input id="pz-hr-news-video" type="file" name="news_video" accept="video/mp4,video/webm" data-max-bytes="20971520" data-media-input="video">
					<input type="hidden" name="video_id" value="<?php echo esc_attr( (int) ( $item->video_id ?? 0 ) ); ?>"><input type="hidden" name="remove_video" value="0">
					<div class="pz-hr-news-picked-file" data-picked-media="video" hidden><span data-picked-name="video"></span><button type="button" data-clear-file="video">لغو انتخاب</button></div>
					<?php if ( ! empty( $item->video_id ) ) : ?><div class="pz-hr-news-current-video" data-current-media="video"><video controls preload="metadata"><source src="<?php echo esc_url( wp_get_attachment_url( (int) $item->video_id ) ); ?>" type="<?php echo esc_attr( get_post_mime_type( (int) $item->video_id ) ); ?>"></video><button class="pz-hr-news-remove-media" type="button" data-remove-media="video">حذف فیلم از این خبر</button></div><div class="pz-hr-news-remove-note" data-remove-note="video" hidden>فیلم با ذخیرهٔ فرم از این خبر برداشته می‌شود. <button type="button" data-undo-remove="video">بازگردانی</button></div><?php endif; ?>
				</div>
			</div>
			<div class="pz-hr-news-featured" hidden><label for="pz-hr-news-featured">رسانهٔ نمایشی در کارت فهرست خبرها</label><select name="featured_media" id="pz-hr-news-featured"><option value="" <?php selected( empty( $item->featured_media ), true ); ?>>انتخاب کنید</option><option value="image" <?php selected( $item->featured_media ?? '', 'image' ); ?>>تصویر</option><option value="video" <?php selected( $item->featured_media ?? '', 'video' ); ?>>فیلم</option></select><small>فیلم در کارت به‌شکل پیش‌نمایش نمایش داده می‌شود و در صفحهٔ خبر پخش خواهد شد.</small></div>
			<div class="pz-hr-rich-field pz-hr-news-body"><label for="pz-hr-news-content">متن کامل خبر</label><?php pz_hr_news_rich_editor( 'content', $item->content ?? '', 'pz-hr-news-content' ); ?></div>
			<div class="pz-hr-news-actions"><button class="pz-hr-btn" type="submit"><?php echo $editing ? 'ذخیرهٔ تغییرات' : 'انتشار خبر'; ?></button><?php if ( $editing ) : ?><a class="pz-hr-btn" href="<?php echo esc_url( pz_hr_news_url() ); ?>">لغو و خبر تازه</a><?php endif; ?></div>
		</form>
	</section>
	<section class="pz-hr-card pz-hr-news"><h2>خبرهای ثبت‌شده</h2><div class="pz-hr-news-table-wrap"><table class="pz-hr-news-table"><thead><tr><th>رسانه</th><th>بخش</th><th>تیتر</th><th>تاریخ انتشار</th><th>عملیات</th></tr></thead><tbody>
	<?php if ( $rows ) : foreach ( $rows as $row ) : ?><tr><td><?php if ( $row->featured_media === 'video' && $row->video_id ) : ?><span class="pz-hr-news-video-badge">فیلم</span><?php elseif ( $row->image_id ) : ?><?php echo wp_get_attachment_image( (int) $row->image_id, [ 72, 52 ], false, [ 'alt' => esc_attr( wp_strip_all_tags( $row->title ) ) ] ); ?><?php else : ?>فیلم<?php endif; ?></td><td><?php echo esc_html( pz_news_category_label( $row->category ) ); ?></td><td><?php echo esc_html( wp_strip_all_tags( $row->title ) ); ?></td><td><?php echo esc_html( pz_news_format_date( $row->published_at ) ); ?></td><td><div class="pz-hr-news-row-actions"><a class="pz-hr-news-action pz-hr-news-action-edit" href="<?php echo esc_url( pz_hr_news_url( [ 'id' => (int) $row->id ] ) ); ?>">ویرایش</a><a class="pz-hr-news-action pz-hr-news-action-view" href="<?php echo esc_url( pz_news_item_url( $row->id ) ); ?>" target="_blank" rel="noopener">نمایش</a><form method="post" class="pz-hr-news-delete" onsubmit="return confirm('این خبر حذف شود؟')"><?php wp_nonce_field( 'pz_hr_news_delete', '_pz_hr_news_nonce' ); ?><input type="hidden" name="pz_hr_news_action" value="delete"><input type="hidden" name="id" value="<?php echo esc_attr( $row->id ); ?>"><button class="pz-hr-news-action pz-hr-news-action-delete" type="submit">حذف</button></form></div></td></tr><?php endforeach; else : ?><tr><td colspan="5">هنوز خبری ثبت نشده است.</td></tr><?php endif; ?>
	</tbody></table></div>
	<?php if ( $news_pages > 1 ) : ?>
		<nav class="pzh-sv-pager no-print" aria-label="صفحه‌بندی خبرهای ثبت‌شده">
			<?php if ( $news_page > 1 ) : ?><a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_news_url( [ 'news_page' => $news_page - 1 ] ) ); ?>">قبلی</a><?php endif; ?>
			<?php
			$news_from = max( 1, $news_page - 3 );
			$news_to = min( $news_pages, $news_from + 6 );
			$news_from = max( 1, $news_to - 6 );
			if ( $news_from > 1 ) : ?>
				<a class="pzh-sv-pg" href="<?php echo esc_url( pz_hr_news_url( [ 'news_page' => 1 ] ) ); ?>"><?php echo esc_html( pz_sv_fa_num( 1 ) ); ?></a><span class="pzh-sv-gap">…</span>
			<?php endif; ?>
			<?php for ( $news_i = $news_from; $news_i <= $news_to; $news_i++ ) : ?>
				<?php if ( $news_i === $news_page ) : ?><span class="pzh-sv-pg on" aria-current="page"><?php echo esc_html( pz_sv_fa_num( $news_i ) ); ?></span><?php else : ?><a class="pzh-sv-pg" href="<?php echo esc_url( pz_hr_news_url( [ 'news_page' => $news_i ] ) ); ?>"><?php echo esc_html( pz_sv_fa_num( $news_i ) ); ?></a><?php endif; ?>
			<?php endfor; ?>
			<?php if ( $news_to < $news_pages ) : ?><span class="pzh-sv-gap">…</span><a class="pzh-sv-pg" href="<?php echo esc_url( pz_hr_news_url( [ 'news_page' => $news_pages ] ) ); ?>"><?php echo esc_html( pz_sv_fa_num( $news_pages ) ); ?></a><?php endif; ?>
			<?php if ( $news_page < $news_pages ) : ?><a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_news_url( [ 'news_page' => $news_page + 1 ] ) ); ?>">بعدی</a><?php endif; ?>
		</nav>
	<?php endif; ?>
	</section>
	<?php pz_hr_news_assets_script(); ?>
	<style>
	.pz-hr-news{margin-top:18px}.pz-hr-news-head{padding-bottom:18px;margin-bottom:20px;border-bottom:1px solid var(--line)}.pz-hr-news-eyebrow{display:block;margin-bottom:5px;color:var(--brand);font-size:12px;font-weight:700}.pz-hr-news-head h2{margin:0 0 5px!important;font-size:22px!important}.pz-hr-news-head p{margin:0;color:var(--muted);font-size:13px}.pz-hr-news-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 20px}.pz-hr-news-form>label,.pz-hr-rich-field,.pz-hr-media-field{display:grid;align-content:start;gap:8px;font-size:13px;font-weight:700}.pz-hr-news-form>label,.pz-hr-rich-field,.pz-hr-media-fields,.pz-hr-news-featured,.pz-hr-news-actions{grid-column:1/-1}.pz-hr-rich-editor{position:relative;overflow:visible;border:1px solid var(--line);border-radius:11px;background:var(--surface)}.pz-hr-rich-editor:focus-within{z-index:30}.pz-hr-rich-field:has(.pzc-sel.open){position:relative;z-index:1000;overflow:visible}.pz-hr-rich-field:has(.pzc-sel.open) .pz-hr-rich-editor{z-index:1001}.pz-hr-rich-toolbar{position:relative;z-index:2;display:flex;align-items:center;gap:5px;flex-wrap:wrap;padding:7px;border-bottom:1px solid var(--line);background:color-mix(in srgb,var(--brand) 5%,var(--surface))}.pz-hr-rich-toolbar button,.pz-hr-rich-toolbar select,.pz-hr-rich-color{min-height:32px;padding:4px 8px;border:1px solid var(--line);border-radius:7px;background:var(--surface);color:var(--ink);font:inherit;font-size:12px;cursor:pointer}.pz-hr-rich-toolbar button:hover{border-color:var(--brand);color:var(--brand)}.pz-hr-rich-toolbar button[data-command="bold"]{font-weight:800}.pz-hr-rich-toolbar button[data-command="italic"]{font-style:italic}.pz-hr-rich-toolbar button[data-command="underline"]{text-decoration:underline}.pz-hr-rich-size{display:flex;align-items:center;gap:5px;font-size:11px;color:var(--muted)}.pz-hr-rich-color{display:inline-flex;align-items:center;gap:6px}.pz-hr-rich-color input{width:22px;height:22px;padding:0;border:0;background:transparent;cursor:pointer}.pz-hr-rich-content{min-height:60px;padding:12px 14px;color:var(--ink);font-size:14px;line-height:1.9;outline:none;direction:rtl;text-align:right}.pz-hr-news-body .pz-hr-rich-content{min-height:260px}.pz-hr-rich-content:focus{box-shadow:inset 0 0 0 2px color-mix(in srgb,var(--brand) 32%,transparent)}.pz-hr-rich-content p{margin:0 0 .7em}.pz-hr-rich-content:empty:before{content:"متن را اینجا وارد کنید…";color:var(--muted)}.pz-hr-news-form select,.pz-hr-media-field>input[type=file]{box-sizing:border-box;width:100%;border:1px solid var(--line);border-radius:11px;padding:11px 13px;background:var(--surface);color:var(--ink);font:inherit}.pz-hr-media-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.pz-hr-media-field>label small,.pz-hr-news-featured small,.pz-hr-rich-field>small{display:block;margin-top:4px;color:var(--muted);font-size:12px;font-weight:400;line-height:1.8}.pz-hr-news-current-image,.pz-hr-news-current-video{display:grid;gap:8px;margin-top:4px}.pz-hr-news-current-image[hidden],.pz-hr-news-current-video[hidden],.pz-hr-news-remove-note[hidden],.pz-hr-news-featured[hidden],.pz-hr-news-picked-file[hidden],.pz-hr-media-field input[hidden]{display:none!important}.pz-hr-news-picked-file{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:4px;padding:10px 12px;border:1px solid var(--line);border-radius:9px;background:color-mix(in srgb,var(--brand) 7%,var(--surface));color:var(--ink);font-size:12px}.pz-hr-news-picked-file button{flex:0 0 auto;padding:5px 9px;border:1px solid var(--line);border-radius:7px;background:var(--surface);color:var(--ink);font:inherit;cursor:pointer}.pz-hr-news-current-image img{width:160px;height:110px;object-fit:cover;border-radius:9px}.pz-hr-news-current-video video{width:min(100%,360px);max-height:220px;background:#000;border-radius:9px}.pz-hr-news-current-image label,.pz-hr-news-current-video label{display:flex;align-items:center;gap:7px;font-weight:400}.pz-hr-news-remove-media,.pz-hr-news-remove-note button{justify-self:start;padding:6px 10px;border:1px solid rgba(190,60,60,.42);border-radius:8px;background:linear-gradient(135deg,rgba(190,60,60,.14),var(--surface));color:#ef8d88;font:inherit;font-size:12px;font-weight:700;cursor:pointer}.pz-hr-news-remove-media:hover,.pz-hr-news-remove-note button:hover{border-color:#c74c47;background:linear-gradient(135deg,rgba(190,60,60,.24),var(--surface))}.pz-hr-news-remove-note{padding:10px 12px;border:1px dashed rgba(190,60,60,.45);border-radius:9px;color:var(--muted);font-size:12px;line-height:1.8}.pz-hr-news-remove-note button{margin-inline-start:8px;padding:4px 8px}.pz-hr-news-featured{padding:14px;border:1px solid var(--line);border-radius:11px;background:color-mix(in srgb,var(--brand) 5%,var(--surface))}.pz-hr-news-featured select{margin-top:8px}.pz-hr-news-actions{display:flex;gap:10px;flex-wrap:wrap;padding-top:5px}.pz-hr-news-actions a{text-decoration:none}.pz-hr-news-table-wrap{overflow:auto;border:1px solid var(--line);border-radius:12px}.pz-hr-news-table{width:100%;border-collapse:collapse;min-width:650px}.pz-hr-news-table th,.pz-hr-news-table td{padding:12px 14px;border-bottom:1px solid var(--line);text-align:right;vertical-align:middle}.pz-hr-news-table th{background:color-mix(in srgb,var(--brand) 7%,var(--surface));font-size:12px;color:var(--muted)}.pz-hr-news-table tr:last-child td{border-bottom:0}.pz-hr-news-table img{width:72px;height:52px;object-fit:cover;border-radius:7px}.pz-hr-news-row-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.pz-hr-news-delete{display:inline-flex;margin:0}.pz-hr-news-action{display:inline-flex;align-items:center;justify-content:center;min-width:42px;min-height:30px;box-sizing:border-box;padding:5px 9px;border:1px solid color-mix(in srgb,var(--brand) 36%,var(--line));border-radius:8px;background:linear-gradient(135deg,color-mix(in srgb,var(--brand) 17%,var(--surface)),var(--surface));color:var(--ink)!important;font:inherit;font-size:11px;font-weight:700;text-decoration:none;white-space:nowrap;box-shadow:0 2px 5px rgba(0,0,0,.10);transition:transform .16s,box-shadow .16s,border-color .16s}.pz-hr-news-action:hover{transform:translateY(-1px);border-color:var(--brand);box-shadow:0 4px 10px rgba(0,0,0,.15);color:var(--ink)!important}.pz-hr-news-action-view{background:linear-gradient(135deg,color-mix(in srgb,#4386a0 22%,var(--surface)),var(--surface));border-color:color-mix(in srgb,#4386a0 40%,var(--line))}.pz-hr-news-action-delete{background:linear-gradient(135deg,rgba(190,60,60,.16),var(--surface));border-color:rgba(190,60,60,.42);color:#ef8d88!important;cursor:pointer}.pz-hr-news-action-delete:hover{border-color:#c74c47;color:#ffaaa4!important}.pz-hr-news-video-badge{display:inline-block;padding:5px 10px;border-radius:7px;background:color-mix(in srgb,var(--brand) 12%,var(--surface));color:var(--brand)}
	@media(max-width:700px){.pz-hr-news-form,.pz-hr-media-fields{grid-template-columns:1fr}.pz-hr-news-form>*{grid-column:1/-1}.pz-hr-news-head h2{font-size:19px!important}}
	</style>
	<?php
}

function pz_hr_news_rich_editor( $name, $value, $id ) {
	$buttons = [
		[ 'cmd' => 'bold', 'label' => 'پررنگ', 'text' => 'B' ],
		[ 'cmd' => 'italic', 'label' => 'مورب', 'text' => 'I' ],
		[ 'cmd' => 'underline', 'label' => 'زیرخط', 'text' => 'U' ],
		[ 'cmd' => 'insertUnorderedList', 'label' => 'فهرست نشانه‌دار', 'text' => 'فهرست' ],
		[ 'cmd' => 'justifyRight', 'label' => 'راست‌چین', 'text' => 'راست‌چین' ],
		[ 'cmd' => 'justifyCenter', 'label' => 'وسط‌چین', 'text' => 'وسط‌چین' ],
		[ 'cmd' => 'justifyLeft', 'label' => 'چپ‌چین', 'text' => 'چپ‌چین' ],
	];
	?>
	<div class="pz-hr-rich-editor" data-rich-editor>
		<div class="pz-hr-rich-toolbar" role="toolbar" aria-label="ابزارهای قالب‌بندی متن">
			<?php foreach ( $buttons as $button ) : ?><button type="button" data-command="<?php echo esc_attr( $button['cmd'] ); ?>" aria-label="<?php echo esc_attr( $button['label'] ); ?>" title="<?php echo esc_attr( $button['label'] ); ?>"><?php echo esc_html( $button['text'] ); ?></button><?php endforeach; ?>
			<label class="pz-hr-rich-size">اندازه<select data-font-size aria-label="اندازهٔ متن"><option value="">اندازه</option><option value="12px">کوچک</option><option value="16px">معمولی</option><option value="20px">بزرگ</option><option value="26px">خیلی بزرگ</option></select></label>
			<label class="pz-hr-rich-color" title="رنگ متن">رنگ<input type="color" data-font-color value="#1c3b45" aria-label="رنگ متن"></label>
			<button type="button" data-command="removeFormat" aria-label="پاک کردن قالب‌بندی">پاک‌کردن قالب</button>
		</div>
		<div id="<?php echo esc_attr( $id ); ?>" class="pz-hr-rich-content" contenteditable="true" role="textbox" aria-multiline="true" data-rich-content><?php echo pz_news_kses_rich( $value ); ?></div>
		<textarea name="<?php echo esc_attr( $name ); ?>" data-rich-value hidden><?php echo esc_textarea( $value ); ?></textarea>
	</div>
	<?php
}

function pz_hr_news_assets_script() {
	?>
	<script>
	(function(){
		var form=document.querySelector('.pz-hr-news-form');if(!form)return;
		var imageInput=form.querySelector('[name="news_image"]'),videoInput=form.querySelector('[name="news_video"]'),choice=form.querySelector('.pz-hr-news-featured'),select=form.querySelector('[name="featured_media"]');
		function mediaInput(kind){return form.querySelector('[data-media-input="'+kind+'"]');}
		function hasFile(input,hiddenName,removeName){var hidden=form.querySelector('[name="'+hiddenName+'"]'),remove=form.querySelector('[name="'+removeName+'"]'),isRemoved=remove&&remove.value==='1';return !!((input&&input.files&&input.files.length)||(hidden&&hidden.value&&hidden.value!=='0'&&!isRemoved));}
		function updateMedia(kind){var input=mediaInput(kind),hidden=form.querySelector('[name="'+kind+'_id"]'),flag=form.querySelector('[name="remove_'+kind+'"]'),current=form.querySelector('[data-current-media="'+kind+'"]'),note=form.querySelector('[data-remove-note="'+kind+'"]'),picked=form.querySelector('[data-picked-media="'+kind+'"]'),name=form.querySelector('[data-picked-name="'+kind+'"]'),hasPicked=!!(input&&input.files&&input.files.length),hasCurrent=!!(hidden&&hidden.value&&hidden.value!=='0'),isRemoved=!!(flag&&flag.value==='1');if(current)current.hidden=isRemoved||hasPicked;if(note)note.hidden=!isRemoved||hasPicked;if(input)input.hidden=hasPicked||(hasCurrent&&!isRemoved);if(picked)picked.hidden=!hasPicked;if(name&&hasPicked)name.textContent='فایل انتخاب‌شده: '+input.files[0].name;}
		function setRemoval(kind,remove){var flag=form.querySelector('[name="remove_'+kind+'"]');if(flag)flag.value=remove?'1':'0';updateMedia(kind);update();}
		var wasBoth=hasFile(imageInput,'image_id','remove_image')&&hasFile(videoInput,'video_id','remove_video');
		function update(){updateMedia('image');updateMedia('video');var image=hasFile(imageInput,'image_id','remove_image'),video=hasFile(videoInput,'video_id','remove_video'),both=image&&video;choice.hidden=!both;if(both&&!wasBoth)select.value='';else if(image&&!video)select.value='image';else if(video&&!image)select.value='video';wasBoth=both;}
		[imageInput,videoInput].forEach(function(input){if(input)input.addEventListener('change',function(){var f=input.files&&input.files[0],kind=input===imageInput?'image':'video',hidden=form.querySelector('[name="'+kind+'_id"]'),flag=form.querySelector('[name="remove_'+kind+'"]');if(f&&f.size>20971520){alert('حجم فایل حداکثر ۲۰ مگابایت است.');input.value='';if(flag)flag.value='0';}else if(f&&hidden&&hidden.value&&hidden.value!=='0'&&flag){flag.value='1';}update();});});
		form.querySelectorAll('[data-remove-media]').forEach(function(button){button.addEventListener('click',function(){setRemoval(button.getAttribute('data-remove-media'),true);});});
		form.querySelectorAll('[data-undo-remove]').forEach(function(button){button.addEventListener('click',function(){setRemoval(button.getAttribute('data-undo-remove'),false);});});
		form.querySelectorAll('[data-clear-file]').forEach(function(button){button.addEventListener('click',function(){var kind=button.getAttribute('data-clear-file'),input=mediaInput(kind),flag=form.querySelector('[name="remove_'+kind+'"]');if(input)input.value='';if(flag)flag.value='0';update();});});
		form.querySelectorAll('.pz-hr-rich-editor').forEach(function(editor){
			var content=editor.querySelector('[data-rich-content]'),value=editor.querySelector('[data-rich-value]'),saved=null;if(!content||!value)return;
			function sync(){var clone=content.cloneNode(true);clone.querySelectorAll('[data-pz-pending-style]').forEach(function(span){span.removeAttribute('data-pz-pending-style');});value.value=clone.innerHTML;}editor._pzSync=sync;
			function captureRange(){var sel=window.getSelection();if(!sel||!sel.rangeCount||!content.contains(sel.anchorNode)||!content.contains(sel.focusNode))return;saved=sel.getRangeAt(0).cloneRange();}
			function captureUserRange(){captureRange();var sel=window.getSelection(),size=editor.querySelector('[data-font-size]');if(sel&&sel.rangeCount&&!sel.isCollapsed&&content.contains(sel.anchorNode)&&content.contains(sel.focusNode)&&size)size.value='';}
			function saveRange(){if(document.activeElement===content)captureRange();}
			function restoreRange(){var target=saved&&content.contains(saved.startContainer)&&content.contains(saved.endContainer)?saved.cloneRange():null;content.focus();var sel=window.getSelection();if(target&&sel){sel.removeAllRanges();sel.addRange(target);saved=target.cloneRange();}else if(sel&&sel.rangeCount&&content.contains(sel.anchorNode)&&content.contains(sel.focusNode)){saved=sel.getRangeAt(0).cloneRange();}}
			function clearStyle(fragment,prop){var cssProp=prop.replace(/[A-Z]/g,function(c){return '-'+c.toLowerCase();}),nodes=[];if(fragment.nodeType===1)nodes.push(fragment);var walker=document.createTreeWalker(fragment,NodeFilter.SHOW_ELEMENT),node;while((node=walker.nextNode()))nodes.push(node);nodes.forEach(function(el){if(el.style){el.style.removeProperty(cssProp);if(!el.style.length)el.removeAttribute('style');}});for(var i=nodes.length-1;i>=0;i--){var el=nodes[i];if(el.tagName==='SPAN'&&!el.attributes.length&&el.parentNode){while(el.firstChild)el.parentNode.insertBefore(el.firstChild,el);el.parentNode.removeChild(el);}}}
			function wrapStyle(prop,val){restoreRange();var sel=window.getSelection();if(!sel||!sel.rangeCount)return false;var range=sel.getRangeAt(0);if(range.collapsed)return false;var span=document.createElement('span'),fragment=range.extractContents();clearStyle(fragment,prop);span.style[prop]=val;span.appendChild(fragment);range.insertNode(span);var selected=document.createRange();selected.selectNodeContents(span);sel.removeAllRanges();sel.addRange(selected);saved=selected.cloneRange();sync();return true;}
			content.addEventListener('input',function(){sync();captureRange();});document.addEventListener('selectionchange',saveRange);content.addEventListener('keyup',captureUserRange);content.addEventListener('mouseup',captureUserRange);content.addEventListener('pointerup',captureUserRange);content.addEventListener('blur',sync);
			editor.querySelectorAll('[data-command]').forEach(function(button){button.addEventListener('pointerdown',captureRange);button.addEventListener('mousedown',function(e){captureRange();e.preventDefault();});button.addEventListener('click',function(){restoreRange();document.execCommand(button.getAttribute('data-command'),false,null);captureRange();sync();});});
			var size=editor.querySelector('[data-font-size]');if(size){size.addEventListener('pointerdown',captureRange);size.addEventListener('mousedown',captureRange);size.addEventListener('change',function(){var chosen=size.value;if(chosen&&!wrapStyle('fontSize',chosen)){size.value='';alert('برای تغییر اندازه، ابتدا همان بخش از متن را انتخاب کنید.');}});}
			var color=editor.querySelector('[data-font-color]'),lastColor=null;if(color){function applyColor(finalize){if(lastColor===color.value)return;var applied=wrapStyle('color',color.value);if(applied)lastColor=color.value;else if(finalize)alert('برای تغییر رنگ، ابتدا همان بخش از متن را انتخاب کنید.');}color.addEventListener('pointerdown',function(){captureRange();lastColor=null;});color.addEventListener('mousedown',function(){captureRange();lastColor=null;});color.addEventListener('input',function(){applyColor(false);});color.addEventListener('change',function(){applyColor(true);});}
			sync();
		});
		form.addEventListener('submit',function(e){form.querySelectorAll('.pz-hr-rich-editor').forEach(function(editor){if(editor._pzSync)editor._pzSync();});if(!hasFile(imageInput,'image_id','remove_image')&&!hasFile(videoInput,'video_id','remove_video')){e.preventDefault();alert('برای انتشار باید دست‌کم تصویر یا فیلم انتخاب شود.');return;}if(hasFile(imageInput,'image_id','remove_image')&&hasFile(videoInput,'video_id','remove_video')&&!select.value){e.preventDefault();alert('رسانهٔ نمایشی در کارت خبر را انتخاب کنید.');}});update();
	})();
	</script>
	<?php
}

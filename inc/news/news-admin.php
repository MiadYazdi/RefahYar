<?php
/** پیشخوان انتشار اخبار تصویری. */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'مدیریت اخبار', 'اخبار سایت', 'manage_options', 'pz-news', 'pz_news_admin_page', 'dashicons-megaphone', 26 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( $hook !== 'toplevel_page_pz-news' ) return;
	wp_enqueue_media();
	$css = PZ_DIR . '/assets/css/news.css';
	wp_enqueue_style( 'pz-news-admin', PZ_URI . '/assets/css/news.css', [], file_exists( $css ) ? filemtime( $css ) : PZ_VERSION );
	wp_enqueue_script( 'pz-news-admin', PZ_URI . '/assets/js/news-admin.js', [ 'jquery' ], PZ_VERSION, true );
} );

function pz_news_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'اجازهٔ دسترسی ندارید.', 'refahyar' ) );
	if ( ! pz_news_table_ready() ) {
		$error = get_option( 'pz_news_db_error', '' );
		echo '<div class="wrap"><h1>📰 مدیریت اخبار سایت</h1><div class="notice notice-error"><p>جدول اخبار آماده نشد؛ ایجاد/ارتقای جدول اختصاصی دوباره امتحان شد.</p>';
		if ( $error !== '' ) echo '<p><code>' . esc_html( $error ) . '</code></p>';
		echo '<p>اگر خطا از مجوز دیتابیس است، مدیر هاست باید اجازهٔ CREATE/ALTER روی همین دیتابیس WordPress بدهد.</p></div></div>';
		return;
	}
	$view = sanitize_key( $_GET['view'] ?? '' );
	$id   = absint( $_GET['id'] ?? 0 );
	$item = ( $view === 'edit' && $id ) ? pz_news_get( $id ) : null;
	if ( $view === 'edit' && $id && ! $item ) {
		echo '<div class="wrap"><div class="notice notice-error"><p>خبر پیدا نشد.</p></div></div>';
		return;
	}
	?>
	<div class="wrap pz-news-admin">
		<h1 class="wp-heading-inline">📰 مدیریت اخبار سایت</h1>
		<?php if ( $view === 'categories' ) : ?>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-news' ) ); ?>">بازگشت به فهرست اخبار</a>
		<?php elseif ( $view === 'edit' ) : ?>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-news' ) ); ?>">بازگشت به فهرست</a>
		<?php else : ?>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-news&view=edit' ) ); ?>">افزودن خبر</a>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-news&view=categories' ) ); ?>">مدیریت بخش‌ها</a>
		<?php endif; ?>
		<hr class="wp-header-end">
		<?php if ( isset( $_GET['message'] ) && $_GET['message'] === 'category-added' ) : ?>
			<div class="notice notice-success is-dismissible"><p>بخش جدید اضافه شد و به‌صورت خودکار در منوی اخبار و نوار بخش‌ها نمایش داده می‌شود.</p></div>
		<?php elseif ( isset( $_GET['message'] ) && $_GET['message'] === 'saved' ) : ?>
			<div class="notice notice-success is-dismissible"><p>خبر ذخیره و منتشر شد.</p></div>
		<?php elseif ( isset( $_GET['message'] ) && $_GET['message'] === 'deleted' ) : ?>
			<div class="notice notice-success is-dismissible"><p>خبر حذف شد.</p></div>
		<?php endif; ?>
		<?php if ( $view === 'edit' ) : ?>
			<?php pz_news_admin_form( $item ); ?>
		<?php elseif ( $view === 'categories' ) : ?>
			<?php pz_news_admin_categories(); ?>
		<?php else : ?>
			<?php pz_news_admin_list(); ?>
		<?php endif; ?>
	</div>
	<?php
}

function pz_news_admin_categories() {
	$categories = pz_news_categories();
	?>
	<h2>بخش‌های اخبار</h2>
	<p>هر بخشی که اینجا اضافه کنید، هم‌زمان در منوی زیر «اخبار» و نوار بخش‌های آرشیو نمایش داده می‌شود و آرشیو مستقل خودش را خواهد داشت.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pz-news-category-form">
		<input type="hidden" name="action" value="pz_news_category_add">
		<?php wp_nonce_field( 'pz_news_category_add' ); ?>
		<label for="pz-news-category-label"><strong>نام بخش</strong></label>
		<input id="pz-news-category-label" name="label" type="text" class="regular-text" maxlength="80" required placeholder="مثلاً: اطلاعیه‌های شرکت">
		<label for="pz-news-category-slug"><strong>شناسهٔ انگلیسی</strong></label>
		<input id="pz-news-category-slug" name="slug" type="text" class="regular-text" maxlength="40" pattern="[a-z][a-z0-9-]{0,39}" required placeholder="مثلاً: company-news" dir="ltr">
		<p class="description">فقط حروف کوچک انگلیسی، عدد و خط تیره؛ با حرف شروع شود. شناسه در نشانی آرشیو استفاده می‌شود.</p>
		<?php submit_button( 'افزودن بخش' ); ?>
	</form>
	<h3>بخش‌های فعلی</h3>
	<table class="widefat striped" style="max-width:760px"><thead><tr><th>نام بخش</th><th>شناسه</th><th>نشانی آرشیو</th></tr></thead><tbody>
		<?php foreach ( $categories as $slug => $label ) : ?>
			<tr><td><?php echo esc_html( $label ); ?></td><td><code><?php echo esc_html( $slug ); ?></code></td><td><a href="<?php echo esc_url( pz_news_archive_url( $slug ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( pz_news_archive_url( $slug ) ); ?></a></td></tr>
		<?php endforeach; ?>
	</tbody></table>
	<?php
}

add_action( 'admin_post_pz_news_category_add', 'pz_news_handle_category_add' );
function pz_news_handle_category_add() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'اجازهٔ افزودن بخش ندارید.' );
	check_admin_referer( 'pz_news_category_add' );
	$label = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
	$slug  = sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) );
	$categories = pz_news_categories();
	if ( $label === '' || ! preg_match( '/^[a-z][a-z0-9-]{0,39}$/', $slug ) || $slug === 'events' || isset( $categories[ $slug ] ) ) {
		wp_die( 'نام یا شناسهٔ بخش نامعتبر است یا قبلاً استفاده شده است.' );
	}
	foreach ( $categories as $existing_label ) {
		if ( pz_news_normalize_menu_title( $existing_label ) === pz_news_normalize_menu_title( $label ) ) wp_die( 'این نام بخش قبلاً ثبت شده است.' );
	}
	$categories[ $slug ] = $label;
	update_option( 'pz_news_categories', $categories, false );
	delete_option( 'pz_news_rewrite_version' );
	pz_news_register_rewrites();
	wp_safe_redirect( admin_url( 'admin.php?page=pz-news&view=categories&message=category-added' ) );
	exit;
}

function pz_news_admin_form( $item = null ) {
	$id       = $item ? (int) $item->id : 0;
	$title    = $item->title ?? '';
	$lead     = $item->lead_text ?? '';
	$source   = $item->source_text ?? '';
	$content  = $item->content ?? '';
	$categories = pz_news_categories();
	$category = isset( $categories[ $item->category ?? 'image' ] ) ? ( $item->category ?? 'image' ) : 'image';
	$image_id = (int) ( $item->image_id ?? 0 );
	$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pz-news-edit-form">
		<input type="hidden" name="action" value="pz_news_save">
		<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
		<?php wp_nonce_field( 'pz_news_save' ); ?>
		<div class="pz-news-admin-fields">
			<label for="pz-news-title"><strong>تیتر خبر</strong></label>
			<div class="pz-news-rich-label"><label for="pz_news_title"><strong>تیتر خبر</strong></label><?php wp_editor( $title, 'pz_news_title', [ 'textarea_name' => 'title', 'textarea_rows' => 2, 'media_buttons' => false, 'quicktags' => false, 'tinymce' => [ 'toolbar1' => 'formatselect,styleselect,bold,italic,underline,forecolor,removeformat', 'toolbar2' => '', 'style_formats' => [ [ 'title' => 'اندازهٔ کوچک', 'inline' => 'span', 'styles' => [ 'fontSize' => '12px' ] ], [ 'title' => 'اندازهٔ معمولی', 'inline' => 'span', 'styles' => [ 'fontSize' => '16px' ] ], [ 'title' => 'اندازهٔ بزرگ', 'inline' => 'span', 'styles' => [ 'fontSize' => '20px' ] ], [ 'title' => 'اندازهٔ خیلی بزرگ', 'inline' => 'span', 'styles' => [ 'fontSize' => '26px' ] ] ] ] ] ); ?></div>

			<div class="pz-news-rich-label"><label for="pz_news_lead"><strong>لید / خلاصهٔ کارت</strong><span class="description">متن را کامل وارد کنید؛ در کارت، حداکثر سه خط با «…» نمایش داده می‌شود.</span></label><?php wp_editor( $lead, 'pz_news_lead', [ 'textarea_name' => 'lead', 'textarea_rows' => 4, 'media_buttons' => false, 'quicktags' => false, 'tinymce' => [ 'toolbar1' => 'formatselect,styleselect,bold,italic,underline,forecolor,removeformat', 'toolbar2' => 'bullist,numlist,link,unlink,undo,redo' ] ] ); ?></div>

			<div class="pz-news-rich-label"><label for="pz_news_source"><strong>منبع خبر</strong><span class="description">منبع در پایین متن کامل خبر نمایش داده می‌شود و برای انتشار الزامی است.</span></label><?php wp_editor( $source, 'pz_news_source', [ 'textarea_name' => 'source', 'textarea_rows' => 2, 'media_buttons' => false, 'quicktags' => false, 'tinymce' => [ 'toolbar1' => 'styleselect,bold,italic,underline,forecolor,removeformat', 'toolbar2' => '' ] ] ); ?></div>

			<label for="pz-news-category"><strong>بخش خبر</strong></label>
			<select id="pz-news-category" name="category" required>
				<?php foreach ( $categories as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $category, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>

			<label><strong>تصویر خبر</strong></label>
			<input type="hidden" name="image_id" id="pz-news-image-id" value="<?php echo esc_attr( $image_id ); ?>">
			<div class="pz-news-image-picker">
				<div id="pz-news-image-preview" class="pz-news-image-preview" <?php echo $image ? '' : 'hidden'; ?>>
					<?php if ( $image ) : ?><img src="<?php echo esc_url( $image ); ?>" alt="پیش‌نمایش تصویر خبر"><?php endif; ?>
				</div>
				<button type="button" class="button" id="pz-news-select-image">انتخاب تصویر از رسانه‌ها</button>
				<button type="button" class="button-link-delete" id="pz-news-remove-image" <?php echo $image_id ? '' : 'hidden'; ?>>حذف تصویر انتخاب‌شده</button>
				<p class="description">برای نمایش یکدست کارت خبر، انتخاب تصویر الزامی است.</p>
			</div>

			<label><strong>متن کامل خبر</strong></label>
			<div class="pz-news-editor"><?php
				wp_editor( $content, 'pz_news_content', [
					'textarea_name' => 'content',
					'media_buttons' => false,
					'textarea_rows' => 16,
					'teeny'         => false,
					'quicktags'     => true,
				] );
			?></div>
			<p class="description">تاریخ انتشار هنگام انتشار خودکار ثبت می‌شود و در کارت به‌صورت شمسی نمایش داده خواهد شد.</p>
		</div>
		<?php submit_button( $id ? 'ذخیرهٔ تغییرات' : 'انتشار خبر' ); ?>
	</form>
	<?php
}

function pz_news_admin_list() {
	if ( ! pz_news_table_ready() ) {
		$error = get_option( 'pz_news_db_error', '' );
		echo '<div class="notice notice-error"><p>جدول/ساختار اخبار آماده نشد؛ ساخت جدول فقط در دیتابیس اختصاصی اخبار امتحان شد.</p>';
		if ( $error !== '' ) echo '<p><code>' . esc_html( $error ) . '</code></p>';
		echo '</div>';
		return;
	}
	global $wpdb;
	$table = pz_news_table();
	$items = $wpdb->get_results( "SELECT id,title,lead_text,category,image_id,published_at FROM {$table} ORDER BY published_at DESC,id DESC" ); // phpcs:ignore WordPress.DB.PreparedSQL
	?>
	<p>هر خبر را در یکی از بخش‌های تعریف‌شده منتشر کنید؛ تیتر، لید، تصویر، تاریخ و متن کامل در جدول اختصاصی اخبار نگهداری می‌شود.</p>
	<table class="widefat striped pz-news-admin-table">
		<thead><tr><th class="pz-news-admin-thumb">تصویر</th><th>بخش</th><th>تیتر</th><th>لید</th><th>تاریخ انتشار</th><th>عملیات</th></tr></thead>
		<tbody>
		<?php if ( $items ) : foreach ( $items as $row ) :
			$edit_url = admin_url( 'admin.php?page=pz-news&view=edit&id=' . (int) $row->id );
			$delete_url = wp_nonce_url( admin_url( 'admin-post.php?action=pz_news_delete&id=' . (int) $row->id ), 'pz_news_delete_' . (int) $row->id );
			$thumb = $row->image_id ? wp_get_attachment_image( (int) $row->image_id, [ 90, 65 ], false, [ 'alt' => esc_attr( $row->title ) ] ) : '—';
		?>
			<tr>
				<td><?php echo $thumb; // attachment HTML is generated by WordPress. ?></td>
				<td><?php echo esc_html( pz_news_category_label( $row->category ) ); ?></td>
				<td><strong><a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( wp_strip_all_tags( $row->title ) ); ?></a></strong></td>
				<td><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $row->lead_text ), 16, '…' ) ); ?></td>
				<td><?php echo esc_html( pz_news_format_date( $row->published_at ) ); ?></td>
				<td><a href="<?php echo esc_url( $edit_url ); ?>">ویرایش</a> · <a class="submitdelete" href="<?php echo esc_url( $delete_url ); ?>" onclick="return confirm('این خبر حذف شود؟')">حذف</a> · <a href="<?php echo esc_url( pz_news_item_url( $row->id ) ); ?>" target="_blank" rel="noopener">نمایش</a></td>
			</tr>
		<?php endforeach; else : ?>
			<tr><td colspan="6">هنوز خبری ثبت نشده است.</td></tr>
		<?php endif; ?>
		</tbody>
	</table>
	<?php
}

add_action( 'admin_post_pz_news_save', 'pz_news_handle_save' );
function pz_news_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'اجازهٔ انتشار خبر ندارید.' );
	check_admin_referer( 'pz_news_save' );
	if ( ! pz_news_table_ready() ) wp_die( 'جدول اخبار آماده نیست؛ اول خطای ایجاد جدول را در صفحهٔ مدیریت اخبار برطرف کنید.' );
	global $wpdb;
	$table = pz_news_table();
	$id = absint( $_POST['id'] ?? 0 );
	$title = pz_news_kses_rich( wp_unslash( $_POST['title'] ?? '' ) );
	$lead = pz_news_kses_rich( wp_unslash( $_POST['lead'] ?? '' ) );
	$source = pz_news_kses_rich( wp_unslash( $_POST['source'] ?? '' ) );
	$content = pz_news_kses_rich( wp_unslash( $_POST['content'] ?? '' ) );
	$category = sanitize_key( wp_unslash( $_POST['category'] ?? 'image' ) );
	if ( ! isset( pz_news_categories()[ $category ] ) ) $category = 'image';
	$image_id = absint( $_POST['image_id'] ?? 0 );
	if ( $title === '' || $lead === '' || $source === '' || trim( wp_strip_all_tags( $content ) ) === '' || ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
		wp_die( 'برای انتشار، تیتر، لید، منبع، متن کامل و یک تصویر معتبر لازم است. به صفحهٔ قبل برگردید و موارد را کامل کنید.' );
	}
	$now = current_time( 'mysql' );
	$data = [
		'title' => $title,
		'lead_text' => $lead,
		'source_text' => $source,
		'content' => $content,
		'category' => $category,
		'image_id' => $image_id,
		'updated_at' => $now,
	];
	$formats = [ '%s', '%s', '%s', '%s', '%s', '%d', '%s' ];
	if ( $id ) {
		$exists = pz_news_get( $id );
		if ( ! $exists ) wp_die( 'خبر برای ویرایش پیدا نشد.' );
		$result = $wpdb->update( $table, $data, [ 'id' => $id ], $formats, [ '%d' ] );
	} else {
		$data['published_at'] = $now;
		$data['created_at'] = $now;
		$formats[] = '%s';
		$formats[] = '%s';
		$result = $wpdb->insert( $table, $data, $formats );
	}
	if ( false === $result ) wp_die( 'ذخیرهٔ خبر انجام نشد. خطای دیتابیس: ' . esc_html( $wpdb->last_error ) );
	wp_safe_redirect( admin_url( 'admin.php?page=pz-news&message=saved' ) );
	exit;
}

add_action( 'admin_post_pz_news_delete', 'pz_news_handle_delete' );
function pz_news_handle_delete() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'اجازهٔ حذف خبر ندارید.' );
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'pz_news_delete_' . $id );
	global $wpdb;
	$wpdb->delete( pz_news_table(), [ 'id' => $id ], [ '%d' ] );
	wp_safe_redirect( admin_url( 'admin.php?page=pz-news&message=deleted' ) );
	exit;
}

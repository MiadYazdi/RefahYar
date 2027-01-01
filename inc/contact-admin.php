<?php
/**
 * 💬 مدیریت پیام‌های پشتیبانی — پیشخوان
 *
 * منوی مستقل با شمارندهٔ قرمز پیام‌های خوانده‌نشده.
 *
 * @package RefahYar
 * @since   3.9.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) منوی پیشخوان
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	$n     = pz_msg_unread_count();
	$badge = $n ? ' <span class="update-plugins count-' . $n . '"><span class="plugin-count">'
		. number_format_i18n( $n ) . '</span></span>' : '';

	add_menu_page(
		'پیام‌های پشتیبانی',
		'پیام‌ها' . $badge,
		'manage_options',
		'pz-msg',
		'pz_msg_admin_page',
		'dashicons-format-chat',
		/* 🐛 باگ ۴۳ — نسخه ۳.۲۰.۰ · قبلاً ۲۷ (تداخل با ارزیابی) */
		28
	);
}, 27 );


/* ═══════════════════════════════════════════════════
 *  ۲) پردازش اقدام‌ها
 * ═══════════════════════════════════════════════════ */

function pz_msg_handle() {

	if ( ! current_user_can( 'manage_options' ) ) return '';
	if ( empty( $_POST['pz_msg_action'] ) && empty( $_GET['pz_act'] ) ) return '';

	global $wpdb;
	$tb = pz_msg_table();

	/* ── ثبت پاسخ آنلاین — نسخه ۳.۱۰.۰ ──
	   پاسخ در جدول گفتگو ثبت می‌شود و کاربر آن را با
	   کد پیگیری در سایت می‌بیند. */
	if ( ! empty( $_POST['pz_msg_action'] ) && $_POST['pz_msg_action'] === 'reply' ) {

		check_admin_referer( 'pz_msg_reply' );

		$id    = absint( $_POST['id'] ?? 0 );
		$reply = trim( sanitize_textarea_field( wp_unslash( $_POST['reply'] ?? '' ) ) );

		if ( ! $id )     return '';
		if ( $reply === '' ) return 'متن پاسخ خالی بود.';

		if ( mb_strlen( $reply, 'UTF-8' ) > 4000 ) {
			$reply = mb_substr( $reply, 0, 4000, 'UTF-8' );
		}

		$now = current_time( 'mysql' );

		$wpdb->insert(
			pz_msg_reply_table(),
			[
				'msg_id'     => $id,
				'sender'     => 'staff',
				'body'       => $reply,
				'author_id'  => get_current_user_id(),
				'seen_user'  => 0,
				'created_at' => $now,
			],
			[ '%d', '%s', '%s', '%d', '%d', '%s' ]
		);

		$wpdb->update(
			$tb,
			[
				'status'     => 'done',
				'replied_by' => get_current_user_id(),
				'replied_at' => $now,
				'last_at'    => $now,
			],
			[ 'id' => $id ],
			[ '%s', '%d', '%s', '%s' ],
			[ '%d' ]
		);

		return 'پاسخ ثبت شد. کاربر با کد پیگیری آن را می‌بیند.';
	}

	/* ── تغییر وضعیت یا حذف ── */
	if ( ! empty( $_GET['pz_act'] ) ) {

		$id  = absint( $_GET['id'] ?? 0 );
		$act = sanitize_key( $_GET['pz_act'] );

		if ( ! $id || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_msg_' . $act . '_' . $id ) ) {
			return '';
		}

		if ( $act === 'delete' ) {
			$wpdb->delete( $tb, [ 'id' => $id ], [ '%d' ] );
			return 'پیام حذف شد.';
		}

		if ( in_array( $act, [ 'read', 'new', 'done' ], true ) ) {
			$wpdb->update( $tb, [ 'status' => $act ], [ 'id' => $id ], [ '%s' ], [ '%d' ] );
			return 'وضعیت تغییر کرد.';
		}
	}

	return '';
}


/* ═══════════════════════════════════════════════════
 *  ۳) صفحهٔ پیام‌ها
 * ═══════════════════════════════════════════════════ */

function pz_msg_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	global $wpdb;

	if ( ! pz_msg_table_exists() ) {
		pz_msg_install();
	}

	$done = pz_msg_handle();
	$tb   = pz_msg_table();

	/* فیلتر وضعیت و موضوع — نسخه ۳.۱۲.۰ */
	$filter = sanitize_key( $_GET['st'] ?? 'all' );
	$tfilt  = sanitize_key( $_GET['tp'] ?? 'all' );
	$topics = pz_msg_topics();

	$cond = [];
	if ( in_array( $filter, [ 'new', 'read', 'done' ], true ) ) {
		$cond[] = $wpdb->prepare( 'status = %s', $filter );
	}
	if ( isset( $topics[ $tfilt ] ) ) {
		$cond[] = $wpdb->prepare( 'topic = %s', $tfilt );
	}
	$where = $cond ? 'WHERE ' . implode( ' AND ', $cond ) : '';

	$rows = $wpdb->get_results(
		"SELECT * FROM {$tb} {$where} ORDER BY created_at DESC LIMIT 200"
	);

	/* شمارش هر موضوع */
	$tcount = [];
	foreach ( $topics as $k => $v ) {
		$tcount[ $k ] = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$tb} WHERE topic = %s", $k )
		);
	}

	$counts = [
		'all'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb}" ),
		'new'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb} WHERE status='new'" ),
		'read' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb} WHERE status='read'" ),
		'done' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb} WHERE status='done'" ),
	];

	$labels = [
		'new'  => [ 'جدید', '#e0564f' ],
		'read' => [ 'خوانده‌شده', '#d79a2b' ],
		'done' => [ 'پاسخ داده شد', '#16ad76' ],
	];
	?>
	<div class="wrap pz-msg-wrap" dir="rtl">
		<h1>💬 پیام‌های پشتیبانی</h1>

		<?php if ( $done ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $done ); ?></p></div>
		<?php endif; ?>

		<ul class="subsubsub">
			<?php
			$tabs = [
				'all'  => 'همه',
				'new'  => 'جدید',
				'read' => 'خوانده‌شده',
				'done' => 'پاسخ داده شد',
			];
			$last = array_key_last( $tabs );
			$keep = ( $tfilt !== 'all' && isset( $topics[ $tfilt ] ) ) ? '&tp=' . $tfilt : '';
			foreach ( $tabs as $k => $t ) :
				$url = admin_url( 'admin.php?page=pz-msg'
					. ( $k === 'all' ? '' : '&st=' . $k ) . $keep );
				?>
				<li>
					<a href="<?php echo esc_url( $url ); ?>"
					   class="<?php echo $filter === $k ? 'current' : ''; ?>">
						<?php echo esc_html( $t ); ?>
						<span class="count">(<?php echo esc_html( number_format_i18n( $counts[ $k ] ) ); ?>)</span>
					</a><?php echo $k !== $last ? ' |' : ''; ?>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php /* فیلتر موضوع — نسخه ۳.۱۲.۰ */ ?>
		<?php if ( $topics ) : ?>
			<div class="pz-msg-tfilter">
				<span>موضوع:</span>
				<?php
				$stk = ( $filter !== 'all' ) ? '&st=' . $filter : '';
				$all_url = admin_url( 'admin.php?page=pz-msg' . $stk );
				?>
				<a href="<?php echo esc_url( $all_url ); ?>"
				   class="pz-tchip<?php echo $tfilt === 'all' ? ' is-on' : ''; ?>">همه</a>
				<?php foreach ( $topics as $k => $t ) :
					$u = admin_url( 'admin.php?page=pz-msg' . $stk . '&tp=' . $k ); ?>
					<a href="<?php echo esc_url( $u ); ?>"
					   class="pz-tchip<?php echo $tfilt === $k ? ' is-on' : ''; ?>"
					   style="--tc:<?php echo esc_attr( $t['color'] ); ?>">
						<?php echo esc_html( $t['icon'] . ' ' . $t['label'] ); ?>
						<b>(<?php echo esc_html( number_format_i18n( $tcount[ $k ] ) ); ?>)</b>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! $rows ) : ?>
			<div class="pz-msg-empty">
				<p style="font-size:40px;margin:0">📭</p>
				<p><b>هنوز پیامی نیامده است.</b></p>
				<p class="description">
					وقتی کسی از ویجت تماس سایت پیام بفرستد، اینجا نمایش داده می‌شود
					و کنار منو یک شمارندهٔ قرمز می‌بینید.
				</p>
			</div>
		<?php else : ?>

			<?php foreach ( $rows as $r ) :
				$st = $labels[ $r->status ] ?? [ $r->status, '#888' ];
				?>
				<div class="pz-msg-card<?php echo $r->status === 'new' ? ' is-new' : ''; ?>">

					<div class="pz-msg-top">
						<b><?php echo esc_html( $r->name ); ?></b>
						<?php if ( ! empty( $r->ticket ) ) : ?>
							<code class="pz-msg-ticket" dir="ltr"><?php echo esc_html( $r->ticket ); ?></code>
						<?php endif; ?>
						<?php
						/* موضوع درخواست — نسخه ۳.۱۲.۰ */
						if ( ! empty( $r->topic ) ) :
							$tp  = pz_msg_topics();
							$col = isset( $tp[ $r->topic ] ) ? $tp[ $r->topic ]['color'] : '#787c82';
							?>
							<span class="pz-msg-topic" style="border-color:<?php echo esc_attr( $col );
								?>;color:<?php echo esc_attr( $col ); ?>">
								<?php echo esc_html( pz_msg_topic_label( $r->topic ) ); ?>
							</span>
						<?php endif; ?>
						<span class="pz-msg-badge" style="background:<?php echo esc_attr( $st[1] ); ?>">
							<?php echo esc_html( $st[0] ); ?>
						</span>
						<span class="pz-msg-date">
							<?php echo esc_html( pz_msg_jalali( $r->created_at ) ); ?>
						</span>
					</div>

					<div class="pz-msg-meta">
						<?php if ( $r->phone ) : ?>
							<span>📞 <a href="tel:<?php echo esc_attr( $r->phone ); ?>" dir="ltr"><?php
								echo esc_html( $r->phone ); ?></a></span>
						<?php endif; ?>
						<?php if ( $r->email ) : ?>
							<span>✉️ <a href="mailto:<?php echo esc_attr( $r->email ); ?>" dir="ltr"><?php
								echo esc_html( $r->email ); ?></a></span>
						<?php endif; ?>
						<?php if ( $r->page_url ) : ?>
							<span>🔗 <a href="<?php echo esc_url( $r->page_url ); ?>" target="_blank"
								rel="noopener">صفحهٔ ارسال</a></span>
						<?php endif; ?>
					</div>

					<div class="pz-msg-body"><?php echo nl2br( esc_html( $r->body ) ); ?></div>

					<?php
					/* ═══ دکمه‌های پاسخ دادن — نسخه ۳.۹.۳ ═══
					   خواستهٔ کارفرما: «من چجوری به طرف پاسخ بدم؟»
					   انتخاب ایشان: تماس دستی.
					   این دکمه‌ها برنامهٔ تماس یا ایمیل را باز می‌کنند
					   و متن آماده را از قبل پر می‌کنند. */
					$subject = 'پاسخ پیام شما — رفاه‌یار';
					$greet   = 'سلام ' . $r->name . ' عزیز' . "\r\n\r\n"
						. 'پیام شما را دریافت کردیم:' . "\r\n"
						. '«' . wp_trim_words( $r->body, 30, '…' ) . '»' . "\r\n\r\n"
						. 'پاسخ ما:' . "\r\n\r\n\r\n"
						. '---' . "\r\n"
						. 'با احترام' . "\r\n"
						. 'واحد پشتیبانی فناوری' . "\r\n"
						. get_bloginfo( 'name' );
					?>
					<div class="pz-msg-reply-acts">
						<span class="pz-msg-howto">چطور پاسخ دهم؟</span>

						<?php if ( $r->phone ) : ?>
							<a class="button button-primary"
							   href="tel:<?php echo esc_attr( $r->phone ); ?>">
								📞 تماس با <?php echo esc_html( $r->phone ); ?>
							</a>
						<?php endif; ?>

						<?php if ( $r->email ) : ?>
							<a class="button"
							   href="mailto:<?php echo esc_attr( $r->email ); ?>?subject=<?php
									echo rawurlencode( $subject ); ?>&body=<?php
									echo rawurlencode( $greet ); ?>">
								✉️ پاسخ با ایمیل
							</a>
						<?php endif; ?>

						<?php if ( ! $r->phone && ! $r->email ) : ?>
							<span class="pz-msg-nocontact">
								⚠️ این کاربر راه تماسی نگذاشته است.
							</span>
						<?php endif; ?>
					</div>

					<?php
					/* ═══ گفتگوی رفت‌وبرگشتی — نسخه ۳.۱۰.۰ ═══ */
					$thread = $wpdb->get_results( $wpdb->prepare(
						"SELECT sender, body, created_at FROM " . pz_msg_reply_table() .
						" WHERE msg_id = %d ORDER BY created_at ASC, id ASC",
						$r->id
					) );
					if ( $thread ) : ?>
						<div class="pz-msg-thread">
							<?php foreach ( $thread as $t ) :
								$is_staff = ( $t->sender !== 'user' ); ?>
								<div class="pz-msg-bub <?php echo $is_staff ? 'is-staff' : 'is-user'; ?>">
									<span class="pz-msg-bwho"><?php
										echo $is_staff ? 'پشتیبانی' : esc_html( $r->name );
									?></span>
									<div><?php echo nl2br( esc_html( $t->body ) ); ?></div>
									<small><?php echo esc_html( pz_msg_jalali( $t->created_at ) ); ?></small>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php /* پاسخ قدیمی نسخهٔ ۳.۹ — فقط اگر هنوز مانده باشد */ ?>
					<?php if ( ! empty( $r->reply ) && ! $thread ) : ?>
						<div class="pz-msg-reply">
							<b>یادداشت قدیمی:</b>
							<?php echo nl2br( esc_html( $r->reply ) ); ?>
						</div>
					<?php endif; ?>

					<form method="post" class="pz-msg-form">
						<?php wp_nonce_field( 'pz_msg_reply' ); ?>
						<input type="hidden" name="pz_msg_action" value="reply">
						<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
						<label class="pz-msg-rlabel" for="pz-reply-<?php echo (int) $r->id; ?>">
							✍️ پاسخ آنلاین — کاربر این را با کد پیگیری در سایت می‌بیند
						</label>
						<textarea name="reply" rows="3" id="pz-reply-<?php echo (int) $r->id; ?>"
						          placeholder="پاسخ خود را بنویسید…"></textarea>
						<div class="pz-msg-acts">
							<button type="submit" class="button button-primary">📤 ارسال پاسخ به کاربر</button>
							<?php
							foreach ( [ 'read' => 'علامت خوانده‌شده', 'new' => 'برگرداندن به جدید' ] as $a => $t ) :
								if ( $r->status === $a ) continue;
								$u = wp_nonce_url(
									admin_url( 'admin.php?page=pz-msg&pz_act=' . $a . '&id=' . $r->id
										. ( $filter !== 'all' ? '&st=' . $filter : '' ) ),
									'pz_msg_' . $a . '_' . $r->id
								);
								?>
								<a href="<?php echo esc_url( $u ); ?>" class="button"><?php echo esc_html( $t ); ?></a>
							<?php endforeach; ?>
							<a href="<?php echo esc_url( wp_nonce_url(
									admin_url( 'admin.php?page=pz-msg&pz_act=delete&id=' . $r->id ),
									'pz_msg_delete_' . $r->id ) ); ?>"
							   class="button pz-msg-del"
							   onclick="return confirm('این پیام برای همیشه حذف شود؟');">حذف</a>
						</div>
					</form>

				</div>
			<?php endforeach; ?>

			<?php if ( count( $rows ) >= 200 ) : ?>
				<p class="description">فقط ۲۰۰ پیام آخر نمایش داده می‌شود.</p>
			<?php endif; ?>

		<?php endif; ?>
	</div>

	<style>
	.pz-msg-wrap{max-width:900px}
	.pz-msg-empty{background:#fff;border:1px solid #dcdcde;border-radius:12px;
	  padding:44px 20px;text-align:center;margin-top:24px}
	.pz-msg-empty p{margin:6px 0}
	.pz-msg-card{background:#fff;border:1px solid #dcdcde;border-radius:12px;
	  padding:16px 18px;margin:14px 0}
	.pz-msg-card.is-new{border-right:4px solid #e0564f}
	.pz-msg-top{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
	.pz-msg-top b{font-size:14.5px}
	.pz-msg-badge{color:#fff;font-size:11px;padding:2px 9px;border-radius:20px}
	.pz-msg-date{margin-inline-start:auto;font-size:12px;color:#787c82}
	.pz-msg-meta{display:flex;gap:16px;flex-wrap:wrap;margin-top:8px;font-size:12.5px}
	.pz-msg-meta a{text-decoration:none}
	.pz-msg-body{margin-top:12px;padding:12px 14px;background:#f6f7f7;
	  border-radius:9px;font-size:13.5px;line-height:2}
	.pz-msg-reply{margin-top:10px;padding:12px 14px;background:#edf7f2;
	  border-right:3px solid #16ad76;border-radius:9px;font-size:13px;line-height:2}
	.pz-msg-reply b{display:block;color:#0f7a54;margin-bottom:4px}
	.pz-msg-reply small{display:block;margin-top:6px;color:#787c82;font-size:11.5px}
	/* دکمه‌های پاسخ — نسخه ۳.۹.۳ */
	.pz-msg-reply-acts{display:flex;align-items:center;gap:8px;flex-wrap:wrap;
	  margin-top:12px;padding:11px 13px;background:#f0f6fc;
	  border:1px solid #c5d9ed;border-radius:10px}
	.pz-msg-howto{font-size:12px;color:#50575e;font-weight:600}
	.pz-msg-nocontact{font-size:12px;color:#b32d2e}
	/* ═══ کد پیگیری و گفتگو — نسخه ۳.۱۰.۰ ═══ */
	.pz-msg-ticket{background:#eef4fb;border:1px solid #c5d9ed;color:#1d5a96;
	  font-size:12px;font-weight:700;letter-spacing:1.5px;padding:2px 9px;border-radius:7px}
	.pz-msg-thread{display:flex;flex-direction:column;gap:9px;margin-top:12px}
	.pz-msg-bub{max-width:82%;padding:10px 13px;border-radius:13px;font-size:13px;line-height:2}
	.pz-msg-bub.is-user{align-self:flex-start;background:#f0f0f1;border-bottom-right-radius:4px}
	.pz-msg-bub.is-staff{align-self:flex-end;background:#e7f4ee;
	  border:1px solid #b6ddc9;border-bottom-left-radius:4px}
	.pz-msg-bwho{display:block;font-size:10.5px;font-weight:700;color:#787c82;margin-bottom:3px}
	.pz-msg-bub.is-staff .pz-msg-bwho{color:#0f7a54}
	.pz-msg-bub small{display:block;margin-top:5px;color:#8c8f94;font-size:10.5px}
	.pz-msg-rlabel{display:block;font-size:12px;font-weight:600;color:#1d5a96;margin-bottom:5px}
	/* ═══ موضوع درخواست — نسخه ۳.۱۲.۰ ═══ */
	.pz-msg-topic{font-size:11.5px;padding:2px 9px;border-radius:20px;
	  border:1px solid;background:#fff;white-space:nowrap}
	.pz-msg-tfilter{display:flex;align-items:center;gap:7px;flex-wrap:wrap;
	  margin:14px 0 4px;padding:10px 13px;background:#fff;
	  border:1px solid #dcdcde;border-radius:10px;clear:both}
	.pz-msg-tfilter>span{font-size:12px;color:#50575e;font-weight:600}
	.pz-tchip{display:inline-flex;align-items:center;gap:5px;font-size:12px;
	  padding:4px 11px;border-radius:20px;text-decoration:none;color:#50575e;
	  border:1px solid #dcdcde;background:#fff;transition:border-color .2s}
	.pz-tchip:hover{border-color:var(--tc,#2271b1);color:var(--tc,#2271b1)}
	.pz-tchip.is-on{border-color:var(--tc,#2271b1);color:var(--tc,#2271b1);
	  background:color-mix(in srgb,var(--tc,#2271b1) 10%,#fff);font-weight:600}
	.pz-tchip b{font-weight:400;opacity:.7;font-size:11px}
	.pz-msg-form{margin-top:12px}
	.pz-msg-form textarea{width:100%;font-size:13px}
	.pz-msg-acts{display:flex;gap:7px;margin-top:8px;flex-wrap:wrap}
	.pz-msg-del{color:#b32d2e!important}
	</style>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۴) نمایش تاریخ
 *
 *  🐛 درس از تست test-health:
 *  اول نوشته بودم اگر تابع pz_hr_jalali هست از آن استفاده
 *  کن — ولی تست گرفت که چنین تابعی در کل قالب **وجود ندارد**.
 *  این همان «حدس زدن» است که قانون ۲ منع کرده. حذفش کردم.
 *
 *  date_i18n وردپرس با تنظیم منطقهٔ زمانی و زبان فارسی سایت،
 *  تاریخ را درست و خوانا نمایش می‌دهد.
 * ═══════════════════════════════════════════════════ */

function pz_msg_jalali( $mysql_date ) {

	if ( ! $mysql_date ) return '';

	$ts = strtotime( $mysql_date );
	if ( ! $ts ) return $mysql_date;

	return date_i18n( 'Y/m/d — H:i', $ts );
}

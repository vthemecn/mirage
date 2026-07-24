<?php
if (!defined('ABSPATH')) exit;

/*
 * 评论模块
 */

global $current_user, $commenter, $wpdb;

$commenter = wp_get_current_commenter();

/*
 * If the current post is protected by a password and
 * the visitor has not yet entered the password,
 * return early without loading the comments.
 */
if (post_password_required()) { return; }

$comment_count = get_comments_number();
?>


<div class="comments-area">
	<?php
	$author_name = '';
	if (!empty($_GET['replytocom']) && is_numeric($_GET['replytocom'])) {
		$reply_id = absint($_GET['replytocom']);
		// 增加 comment_approved='1' 禁止读取待审核评论
		$sql = "SELECT comment_author FROM {$wpdb->prefix}comments WHERE comment_ID=%d AND comment_approved='1' LIMIT 1";
		$row = $wpdb->get_row($wpdb->prepare($sql, $reply_id), ARRAY_A);
		if (!empty($row['comment_author'])) {
			$author_name = esc_html($row['comment_author']); // 转义防XSS
		}
	}

	$comments_args = array(
		'fields' => array(
			'author' => '<div class="comment-input-widget"><input id="author" class="input-field" name="author" placeholder="' .esc_attr__('Nickname','vt'). '(*)" value="' . esc_attr($commenter['comment_author']) . '"></input>',
			'email' => '<input id="email" class="input-field" name="email" placeholder="' .esc_attr__('Email','vt'). '(*)" value="' . esc_attr($commenter['comment_author_email']) . '"></input>',
			'url' => '<input id="url" class="input-field" name="url" placeholder="' .esc_attr__('Site URL','vt'). '" value="' . esc_attr($commenter['comment_author_url']) . '"></input></div>',
		),
		'label_submit' => esc_html__('Leave a comment','vt'),
		'title_reply' => esc_html__('Leave a comment','vt'),
		'title_reply_to' => esc_html__('Reply','vt') .' '. $author_name,
		'cancel_reply_link' => esc_html__('Cancel','vt'),
		'comment_field' => '<div class="comment-form-comment"><textarea id="comment" name="comment" aria-required="true" placeholder="' .esc_attr__('Comment Content','vt'). '"></textarea></div>',
		'comment_notes_before' => '<div class="top-info logged-in-as">'.esc_html__('Registration is not required','vt').'</div>',
		'comment_notes_after' => '',
		'id_submit' => 'comment-submit',
		'logged_in_as' => '<div class="top-info logged-in-as">' . get_avatar($current_user->ID, 32) . '<span>' . esc_html($current_user->nickname) . '</span></div>',
		'must_log_in'  => '<div class="top-info must-log-in">
							 <p>' . esc_html__('You must be logged in to post a comment.','vt') . '</p>
							 <a href="javascript:;" rel="noopener noreferrer" class="button login-button open-login-dialog">' . esc_html__('Login','vt') . '</a>
						   </div>'
	);
	comment_form($comments_args);
	?>


	<?php
	// $post_id = get_the_ID();
	// $total_comments_count = get_top_level_comment_count($post_id);
	// $comments_per_page = get_option('comments_per_page');
	// $page = get_query_var('cpage') ? intval(get_query_var('cpage')) : 1;
	// $reverse_top = get_option('comment_order') == 'desc' ? false : true;
	?>

	<ol class="comment-list">
		<?php
		$arg = array(
			'avatar_size' => 60,
			'style' => 'li',
			'short_ping'  => true,
			'callback' => 'vt_comment',
	        // 'page'     => $page,
			// 'reverse_top_level' => $reverse_top
		);

		wp_list_comments($arg);
		?>
	</ol>
	<?php
	// if ($comments) {
	                
	// } else {
	//     echo '<p>暂无评论。</p>';
	// }
	?>


	<?php /* 评论分页码  ?>
    <div class="comment-nav-widget">
        <?php if ( get_previous_comments_link() ) : ?>
            <?php previous_comments_link( '<i class="fa-solid fa-chevron-left"></i>' ); ?>
        <?php endif; ?>
        <?php if ( get_next_comments_link() ) : ?>
            <?php next_comments_link( '<i class="fa-solid fa-chevron-right"></i>' ); ?>
        <?php endif; ?>
        <?php // the_comments_pagination(); 可生成带页码的分页  ?>
    </div>
	<?php  评论分页码 */ ?>

	<div class="vt-captain-pagination comment-nav-widget">
        <?php the_comments_pagination( array(
			'type' => 'list',
			'prev_text' => '<i class="fas fa-chevron-left"></i>',
            'next_text' => '<i class="fas fa-chevron-right"></i>',
			) );  ?>
    </div>
</div>


<?php
/**
 * 评论层级根据系统设置，最多支持3级，三级以后不显示回复按钮
 */
$depth = (int) get_option('thread_comments_depth', 3);
?>
<?php if ( $depth == 2 ) : ?>
	<style>
	ol.comment-list > li > ul.children .reply-link{ display:none !important; }
	</style>
<?php elseif ( $depth >= 3 ) : ?>
	<style>
	ol.comment-list > li > ul.children > li > ul.children .reply-link{ display:none !important; }
	</style>
<?php endif; ?>


<?php
function vt_comment($comment, $args, $depth)
{
	global $current_user;

	$tag = 'li';
	$comment_id = get_comment_ID();
	$comment_classes = empty($args['has_children']) ? '' : 'parent';

	$author = get_user_meta($comment->user_id, 'nickname', true);
	$author = $author ? $author : get_comment_author();
	$author_esc = esc_html($author);
	$user_url = get_comment_author_url();
	$user_url_esc = esc_attr($user_url);
	$date_text = esc_html(get_comment_date('Y-m-d H:i',$comment_id));
	// 新增删除nonce，给前端JS使用
	$delete_nonce = wp_create_nonce('ajax_delete_comment');
	?>

	<<?= $tag; ?> <?php comment_class($comment_classes); ?> id="comment-<?= esc_attr($comment_id); ?>">
		<div class="comment-item" id="comment-<?=$comment_id?>">
			<div class="comment-header">
				<div class="comment-author">
					<?php
					if ($args['avatar_size'] != 0) {
						echo get_avatar($comment->user_id, $args['avatar_size']);
					}
					?>
					<span class="nickname">
						<?php if($user_url): ?>
							<a data-url="<?php echo $user_url_esc; ?>">
								<?= $author_esc; ?>
								<i class="fa-solid fa-globe"></i>
							</a>
						<?php else:?>
							<?= $author_esc; ?>
						<?php endif ?>
					</span>
				</div>
				<div class="comment-meta">
					<?php
					// translators: 1: date, 2: time
					// printf(__('%1$s at %2$s'), get_comment_date(), get_comment_time());
					// edit_comment_link(__('(Edit)'), '  ', ''); 
					echo $date_text;
					?>
				</div>
			</div>
			
			<?php if ($comment->comment_approved == '0') { ?>
				<div class="comment-status">
					<?php _e('Your comment is awaiting moderation.'); ?>
				</div>
			<?php } ?>
			<div class="comment-content">
				<?php comment_text(); ?>
			</div>

			<div class="comment-actions">
				<?php
				$url = add_query_arg( array('replytocom' => $comment_id), get_permalink() ) . '#respond';

				// 检查是否需要登录才能评论
				$must_login = get_option('comment_registration');
				?>

				<?php //if($depth <= 1):?>
				<?php //endif ?>
				
				<?php if( !($must_login && !$current_user->ID) ): ?>
					<a href="<?= esc_url($url); ?>" <?php echo $current_user->ID ? 'login="false"' : ''?> class="reply-link">
					<?=__('Reply','vt')?>
				</a>
				<?php endif; ?>

				<?php if($comment->user_id == $current_user->ID && $current_user->ID != 0):?>
					<a href="javascript:;" class="delete-comment" data-comment-id="<?=esc_attr($comment_id)?>" data-nonce="<?=esc_attr($delete_nonce)?>">
						<?=__('Delete','vt')?>
					</a>
				<?php endif ?>
			</div>

		</div>
	<?php
}
?>




<?php
function get_top_level_comment_count($post_id) {
    global $wpdb;

    $count = (int) $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) FROM $wpdb->comments
        WHERE comment_post_ID = %d
          AND comment_approved = '1'
          AND comment_parent = 0
    ", $post_id));

    return $count;
}

/*
// 性能优化
function get_top_level_comment_count($post_id) {
    $cache_key = 'top_level_comment_' . $post_id;
    $cached = get_transient($cache_key);
    if (false !== $cached) return (int)$cached;

    global $wpdb;
    $count = (int) $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) FROM $wpdb->comments
        WHERE comment_post_ID = %d
          AND comment_approved = '1'
          AND comment_parent = 0
    ", $post_id));

    set_transient($cache_key, $count, 3600);
    return $count;
}
*/

?>


<?php
namespace Wnd\Module\User;

use Exception;
use Wnd\Model\Wnd_User_Stats;
use Wnd\Module\Wnd_Module_Html;

/**
 * 插件默认账户概览
 * @since 0.9.2
 */
class Wnd_User_Overview extends Wnd_Module_Html {

	protected static function build(array $args = []): string {
		$user_id     = get_current_user_id();
		$user        = get_userdata($user_id);
		$wnd_user    = wnd_get_wnd_user($user_id);
		$last_login  = (int) ($wnd_user->last_login ?? 0);
		$login_count = (int) ($wnd_user->login_count ?? 0);

		$post_types = Wnd_User_Stats::get_post_types();
		$statuses   = Wnd_User_Stats::get_post_statuses();
		$counts     = Wnd_User_Stats::get_post_counts($user_id);

		$html = '<div class="is-divider" data-content="' . esc_attr__('账户概览', 'wnd') . '"></div>';

		// 用户资料与财务：头像居左，资料与财务同列左对齐
		$html .= '<div class="box">';
		$html .= '<div class="columns is-mobile">';
		$html .= '<div class="column is-narrow">';
		$html .= '<figure class="image is-64x64">';
		$html .= get_avatar($user_id, 64, '', '', ['class' => 'is-rounded']);
		$html .= '</figure>';
		$html .= '</div>';
		$html .= '<div class="column">';

		// 用户资料
		$html .= '<p class="title is-6 mb-1">' . esc_html($user ? $user->display_name : '') . '</p>';
		$html .= '<div class="is-size-7 has-text-grey">';
		$html .= '<p>' . esc_html($user ? $user->user_email : '') . '</p>';
		$html .= '<p>';
		$html .= esc_html__('注册', 'wnd') . ' ';
		$html .= esc_html($user ? get_date_from_gmt($user->user_registered, 'Y-m-d') : '-');
		$html .= '<span class="is-hidden-mobile">';
		$html .= ' · ' . esc_html__('最近登录', 'wnd') . ' ';
		$html .= esc_html($last_login ? wnd_date('Y-m-d H:i', $last_login) : '-');
		$html .= ' · ' . esc_html__('登录次数', 'wnd') . ' ' . esc_html((string) $login_count);
		$html .= '</span>';
		$html .= '</p>';
		$html .= '</div>';

		$html .= '<hr class="my-3">';

		// 财务：数值靠左、充值按钮靠右，两端对齐
		$html .= '<div class="level is-mobile mb-0">';
		$html .= '<div class="level-left">';
		$html .= '<div class="level-item mr-3">';
		$html .= '<div>';
		$html .= '<p class="heading mb-1">' . esc_html__('余额', 'wnd') . '</p>';
		$html .= '<p class="title is-6 mb-0">';
		$html .= esc_html((string) wnd_get_user_balance($user_id, true)) . '</p>';
		$html .= '</div>';
		$html .= '</div>';
		$html .= '<div class="level-item">';
		$html .= '<div>';
		$html .= '<p class="heading mb-1">' . esc_html__('消费', 'wnd') . '</p>';
		$html .= '<p class="title is-6 mb-0">';
		$html .= esc_html((string) wnd_get_user_expense($user_id, true)) . '</p>';
		$html .= '</div>';
		$html .= '</div>';
		$html .= '</div>';
		$html .= '<div class="level-right">';
		$html .= '<div class="level-item">';
		$html .= '<div class="buttons mb-0">';
		$html .= wnd_modal_button(__('余额充值', 'wnd'), 'common/wnd_recharge_form', [], 'is-outlined is-small');

		if (is_super_admin()) {
			$html .= wnd_modal_button(__('人工充值', 'wnd'), 'admin/wnd_admin_recharge_form', [], 'is-outlined is-small');
		}
		$html .= '</div>';
		$html .= '</div>';
		$html .= '</div>';
		$html .= '</div>';

		$html .= '</div>';
		$html .= '</div>';
		$html .= '</div>';

		// 内容概览
		$html .= '<div class="columns is-multiline is-mobile is-centered has-text-centered">';
		foreach ($post_types as $post_type => $type_object) {
			$type_counts = $counts[$post_type] ?? [];
			$action_url  = wnd_home_url('dashboard#module=user/wnd_user_posts&post_type=');
			$action_url .= rawurlencode($post_type);
			$html .= static::metric(
				'fas fa-file-alt', $type_object->label ?: $post_type,
				(string) array_sum($type_counts), static::status_detail($type_counts, $statuses),
				$action_url, __('查看', 'wnd')
			);
		}
		$html .= '</div>';

		// 退出入口
		$html .= '<p class="has-text-centered mt-4">';
		$html .= '<a class="is-size-7 has-text-weight-medium has-text-grey" href="';
		$html .= esc_url(wp_logout_url(wnd_home_url())) . '">';
		$html .= '<span class="icon is-small mr-1"><i class="fas fa-power-off"></i></span>';
		$html .= esc_html__('退出', 'wnd') . '</a>';
		$html .= '</p>';

		return $html;
	}

	/**
	 * 状态摘要：仅显示非零状态
	 */
	private static function status_detail(array $counts, array $statuses): string {
		$details = [];
		foreach ($counts as $status => $count) {
			if (!$count) {
				continue;
			}

			$label     = $statuses[$status]->label ?? $status;
			$details[] = $label . ' ' . $count;
		}

		return $details ? implode(' · ', $details) : __('暂无内容', 'wnd');
	}

	private static function metric(
		string $icon,
		string $label,
		string $value,
		string $detail = '',
		string $action_url = '',
		string $action_label = ''
	): string {
		$html  = '<div class="column is-half-mobile is-half-tablet is-one-third-desktop">';
		$html .= '<div class="box mb-0" style="height:100%;">';
		$html .= '<p class="heading has-text-weight-semibold"><span class="icon is-small mr-1">';
		$html .= '<i class="' . esc_attr($icon) . '"></i></span>' . esc_html($label) . '</p>';
		$html .= '<p class="title is-4 mb-1">' . esc_html($value) . '</p>';
		$html .= '<p class="is-size-7 has-text-weight-medium has-text-grey">' . esc_html($detail) . '</p>';

		if ($action_url and $action_label) {
			$html .= '<a class="button is-small is-link is-light is-rounded mt-2" href="';
			$html .= esc_url($action_url) . '">' . esc_html($action_label) . '</a>';
		}

		$html .= '</div>';
		$html .= '</div>';

		return $html;
	}

	protected static function check($args) {
		if (!is_user_logged_in()) {
			throw new Exception(__('请登录', 'wnd'));
		}
	}
}

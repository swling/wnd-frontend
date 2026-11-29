<?php
namespace Wnd\Module\User;

use Exception;
use Wnd\Module\Wnd_Module_Vue;

/**
 * @since 0.9.73
 * 站内信箱
 */
class Wnd_Mail_Box extends Wnd_Module_Vue {

	protected static function parse_data(array $args = []): array {
		$user_id = get_current_user_id();

		// 默认仅查询当前用户；超级管理员可切换为全部
		$args = array_merge(['user_id' => $user_id], $args);

		$tabs = [
			[
				'label'   => __('状态', 'wnd'),
				'key'     => 'status',
				'options' => [
					__('全部', 'wnd') => 'any',
					__('未读', 'wnd') => 'unread',
					__('已读', 'wnd') => 'read',
				],
			],
		];

		// 超级管理员可切换查询范围：只看自己 / 全部用户
		if (is_super_admin()) {
			$tabs[] = [
				'label'   => __('范围', 'wnd'),
				'key'     => 'user_id',
				'options' => [
					__('只看自己', 'wnd') => $user_id,
					__('全部', 'wnd')     => 'any',
				],
			];
		}

		$i18n = [
			'select_page'             => __('全选本页', 'wnd'),
			'invert'                  => __('反选', 'wnd'),
			'selected'                => __('已选 %d 项', 'wnd'),
			'delete_selected'         => __('批量删除', 'wnd'),
			'empty'                   => __('暂无邮件', 'wnd'),
			'prev_page'               => __('上一页', 'wnd'),
			'next_page'               => __('下一页', 'wnd'),
			'page_info'               => __('第 %d 页 · 本页 %d 项', 'wnd'),
			'confirm_delete'          => __('确认删除该邮件？此操作不可撤销。', 'wnd'),
			'confirm_delete_selected' => __('确认删除选中的 %d 封邮件？此操作不可撤销。', 'wnd'),
			'delete_failed'           => __('%d 封邮件删除失败，请刷新后重试。', 'wnd'),
		];

		return ['param' => $args, 'tabs' => $tabs, 'i18n' => $i18n];
	}

	protected static function check($args) {
		if (!is_user_logged_in()) {
			throw new Exception(__('请登录', 'wnd'));
		}
	}
}

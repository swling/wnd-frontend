<?php
namespace Wnd\Module\User;

use Exception;
use Wnd\Module\Wnd_Module_Vue;

/**
 * @since 0.9.86 独立附件数据表
 */
class Wnd_Attachments extends Wnd_Module_Vue {

	/**
	 * 默认查询范围：仅当前用户；管理端模块覆写为全部用户
	 */
	protected static function get_default_user_id() {
		return get_current_user_id();
	}

	protected static function is_manager(): bool {
		return is_super_admin();
	}

	protected static function parse_data(array $args): array {
		$args = array_merge(['user_id' => static::get_default_user_id()], $args);
		$tabs = [
			[
				'label'   => __('类型', 'wnd'),
				'key'     => 'type',
				'options' => [
					__('全部', 'wnd') => 'any',
					__('图片', 'wnd') => 'image',
					__('视频', 'wnd') => 'video',
					__('音频', 'wnd') => 'audio',
					__('文档', 'wnd') => 'file',
				],
			],

		];

		$i18n = [
			'select_page'             => __('全选本页', 'wnd'),
			'selected'                => __('已选 %d 项', 'wnd'),
			'delete_selected'         => __('批量删除', 'wnd'),
			'empty'                   => __('暂无附件', 'wnd'),
			'prev_page'               => __('上一页', 'wnd'),
			'next_page'               => __('下一页', 'wnd'),
			'page_info'               => __('第 %d 页 · 本页 %d 项', 'wnd'),
			'confirm_delete'          => __('确认删除该附件？此操作不可撤销。', 'wnd'),
			'confirm_delete_selected' => __('确认删除选中的 %d 个附件？此操作不可撤销。', 'wnd'),
			'delete_failed'           => __('%d 个附件删除失败，请刷新后重试。', 'wnd'),
		];

		return ['param' => $args, 'tabs' => $tabs, 'i18n' => $i18n, 'is_manager' => static::is_manager() ? 1 : 0];
	}

	protected static function check($args) {
		if (!is_user_logged_in()) {
			throw new Exception(__('权限不足', 'wnd'));
		}
	}
}

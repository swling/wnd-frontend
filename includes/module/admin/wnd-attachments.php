<?php
namespace Wnd\Module\Admin;

use Exception;
use Wnd\Module\User\Wnd_Attachments as User_Attachments;

/**
 * 管理端附件面板：复用用户端模块，仅调整查询范围与权限
 * @since 0.9.86 独立附件数据表
 */
class Wnd_Attachments extends User_Attachments {

	protected static function get_default_user_id() {
		return 'any';
	}

	protected static function is_manager(): bool {
		return true;
	}

	protected static function check($args) {
		if (!is_super_admin()) {
			throw new Exception(__('权限不足', 'wnd'));
		}
	}

	protected static function get_file_path(): string {
		return '/includes/module-vue/user/attachments.vue';
	}
}

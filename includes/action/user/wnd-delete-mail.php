<?php
namespace Wnd\Action\User;

use Exception;
use Wnd\Action\Wnd_Action_User;
use Wnd\WPDB\Wnd_Mail_DB;

/**
 * 删除站内信
 * @since 0.9.97
 */
class Wnd_Delete_Mail extends Wnd_Action_User {

	private int $mail_id;
	private object $mail;

	protected function execute(): array {
		$deleted = Wnd_Mail_DB::get_instance()->delete($this->mail_id);

		if (!$deleted) {
			throw new Exception(__('删除失败', 'wnd'));
		}

		return ['status' => 1, 'msg' => __('删除成功', 'wnd'), 'data' => $this->mail_id];
	}

	protected function parse_data() {
		$this->mail_id = (int) ($this->data['id'] ?? 0);
		$this->mail    = Wnd_Mail_DB::get_instance()->get($this->mail_id);
	}

	protected function check() {
		if (!$this->mail) {
			throw new Exception(__('邮件不存在', 'wnd'));
		}

		// 仅收件人或超级管理员可删除
		if (!is_super_admin() and $this->mail->receiver != $this->user_id) {
			throw new Exception(__('权限错误', 'wnd'));
		}
	}
}

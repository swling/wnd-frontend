<?php
namespace Wnd\Action\User;

use Wnd\Action\Wnd_Action_User;
use Wnd\Model\Wnd_Binder;
use Wnd\Utility\Wnd_Identity;

/**
 * 已登录用户绑定邮箱或手机
 * @since 2019.07.23
 */
class Wnd_Bind_Account extends Wnd_Action_User {

	private string $email_or_phone;
	private string $auth_code;
	private string $password;

	protected function execute(): array{
		$bind = Wnd_Binder::get_instance($this->email_or_phone);
		$bind->set_password($this->password);
		$bind->set_auth_code($this->auth_code);
		$bind->bind();
		return ['status' => 4, 'msg' => __('绑定成功', 'wnd')];
	}

	protected function parse_data() {
		// 绑定语义：以请求提交的新设备为身份（证明拥有权），字段优先级统一走 Wnd_Identity
		$this->email_or_phone = (string) Wnd_Identity::from_request($this->data);
		$this->auth_code      = $this->data['auth_code'] ?? '';
		$this->password       = $this->data['_user_user_pass'] ?? '';
	}
}

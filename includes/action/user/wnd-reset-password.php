<?php
namespace Wnd\Action\User;

use Exception;
use Wnd\Action\Wnd_Action;
use Wnd\Utility\Wnd_Identity;
use Wnd\Utility\Wnd_Validator;
use WP_User;

/**
 * 用户找回密码
 * @since 2019.02.10
 */
class Wnd_Reset_Password extends Wnd_Action {

	// 匿名高危动作：恢复请求字段签名校验，锁定表单字段结构，阻止注入未授权字段
	protected bool $verify_sign = true;

	private WP_User | bool $target_user;
	private string $new_password;
	// 请求侧身份：用户提交、用于定位账号并决定验码通道（邮箱/手机）；非权威值。
	// 权威验码身份另由 check() 从库的绑定记录取得，二者故意区分。
	private Wnd_Identity $requested_identity;
	private string $auth_code;

	protected function execute(): array{
		reset_password($this->target_user, $this->new_password);
		return [
			'status' => $this->user_id ? 4 : 1,
			'msg'    => __('密码修改成功', 'wnd') . '&nbsp;' . wnd_modal_link(__('登录', 'wnd'), 'user/wnd_login_form'),
		];
	}

	protected function parse_data() {
		// 唯一一次解析请求：requested_identity=请求提交的身份（定位 + 决定验码通道），auth_code 单独取出。
		// 下游 check() 不再触碰 $this->data。
		$this->requested_identity = Wnd_Identity::from_request($this->data);
		$this->auth_code          = (string) ($this->data['auth_code'] ?? '');

		$new_password        = $this->data['_user_new_pass'] ?? '';
		$new_password_repeat = $this->data['_user_new_pass_repeat'] ?? '';

		// 验证密码正确性
		if (strlen($new_password) < 6) {
			throw new Exception(__('密码不能低于6位', 'wnd'));

		} elseif ($new_password_repeat != $new_password) {
			throw new Exception(__('两次输入的新密码不匹配', 'wnd'));
		}
		$this->new_password = $new_password;

		//获取用户（按请求提交的身份定位）
		$this->target_user = wnd_get_user_by((string) $this->requested_identity);
	}

	protected function check() {
		if (!$this->target_user) {
			throw new Exception(__('账户未注册', 'wnd'));
		}

		/**
		 * 设备校验码
		 * 权威验码身份取目标账号在库中自身绑定的值（Wnd_Identity::from_user_binding），而非请求提交值，
		 * 杜绝“用自己设备的码重置受害者账号”的越权找回密码；requested_identity 只决定走邮箱还是手机通道。
		 * @security-fix
		 */
		$identity = Wnd_Identity::from_user_binding($this->target_user, $this->requested_identity->type);
		if (!$identity->has_device()) {
			throw new Exception(__('当前账户未绑定', 'wnd') . $this->requested_identity->channel_label());
		}

		Wnd_Validator::validate_auth_code('reset_password', $identity, $this->auth_code);
	}
}

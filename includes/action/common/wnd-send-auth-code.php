<?php
namespace Wnd\Action\Common;

use Exception;
use Wnd\Action\Wnd_Action;
use Wnd\Model\Wnd_Auth_Code;

/**
 * 发送手机或邮箱验证码
 * @since 2019.01.28
 */
class Wnd_Send_Auth_Code extends Wnd_Action {

	// 匿名发码入口：恢复请求字段签名校验，锁定字段结构，
	// 阻止绕过表单任意篡改 type / device / device_type（跨场景发码、设备错位）。
	// 表单按钮侧已对该请求生成 _wnd_sign（Wnd_Form_WP::add_verification_field，
	// 覆盖 action/type/template/device_type/device/interval），故字段集天然一致。
	protected bool $verify_sign = true;

	private string $device;
	private string $type;
	private string $template;
	private string $device_type;

	protected function execute(): array{
		$auth = Wnd_Auth_Code::get_instance($this->device);
		$auth->set_type($this->type);
		$auth->set_template($this->template);
		$auth->send();
		return ['status' => 1, 'msg' => __('发送成功，请注意查收', 'wnd')];
	}

	protected function parse_data() {
		$this->type        = $this->data['type'] ?? '';
		$this->device      = $this->data['device'] ?? '';
		$this->template    = $this->data['template'] ?: wnd_get_config('sms_template_v');
		$this->device_type = $this->data['device_type'] ?? '';
	}

	protected function check() {
		// 检测对应手机或邮箱格式：防止在邮箱绑定中输入手机号，反之亦然
		if ('email' == $this->device_type and !is_email($this->device)) {
			throw new Exception(__('邮箱地址无效', 'wnd'));
		}
		if ('phone' == $this->device_type and !wnd_is_mobile($this->device)) {
			throw new Exception(__('手机号码无效', 'wnd'));
		}

		// 发送权限过滤
		$can_send_code = apply_filters('wnd_can_send_auth_code', ['status' => 1, 'msg' => ''], $this->data);
		if (0 === $can_send_code['status']) {
			throw new Exception($can_send_code['msg']);
		}
	}
}

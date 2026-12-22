<?php
namespace Wnd\Utility;

use Exception;
use Wnd\Getway\Wnd_Captcha;
use Wnd\Model\Wnd_Auth_Code;

/**
 * 验证器
 * @since 0.8.61
 */
class Wnd_Validator {

	/**
	 * 校验「某权威身份」是否持有给定的验证码。
	 *
	 * 纯函数：只接收已解析好的类型化值（场景 + 身份 + 码），绝不触碰原始请求。
	 * 「据以执行操作的身份」由调用方在边界处确定并显式传入，本方法不再从任何字段反推身份，
	 * 从而保证「校验验证码的设备」恒等于调用方给定的身份，从设计上杜绝字段错位越权。
	 * 身份须由 Wnd_Identity::from_device() / from_empty_device() 构造，非法输入在边界处已抛异常。
	 *
	 * @since 2019.01.22
	 *
	 * @param string       $type      验证场景 register / reset_password / verify / bind
	 * @param Wnd_Identity $identity  权威身份；空身份表示该场景无需验证码，直接放行。
	 * @param string       $auth_code 待校验的验证码值（由调用方在边界处取得）。
	 *
	 * @throws Exception 验证码无效时由 Wnd_Auth_Code::verify() 抛出。
	 */
	public static function validate_auth_code(string $type, Wnd_Identity $identity, string $auth_code): void {
		if (!$identity->has_device()) {
			return;
		}

		$auth = Wnd_Auth_Code::get_instance($identity);
		$auth->set_type($type);
		$auth->set_auth_code($auth_code);
		$auth->verify();
	}

	/**
	 * 注册验证码校验：对给定的「每个身份」独立校验其自身验证码，并要求该通道被站点配置允许。
	 *
	 * 适用于「邮箱注册 / 手机注册」可分别开启、甚至同时开启的站点。身份列表由调用方在边界处
	 * （Wnd_Identity::all_from_request）解析后传入，本方法只吃已解析的值。通道不靠字段优先级猜，
	 * 而是「出现谁就校验谁」：
	 *   - 邮箱身份在场 → 必须出示发到该邮箱的 register 码；
	 *   - 手机身份在场 → 必须出示发到该手机的 register 码。
	 * 由此杜绝攻击者同时提交 phone 与 _user_user_email、用自己手机收到的码去绑定受害者邮箱建号。
	 * auth_code 为单值，两身份同时在场时无法各自命中，等价于拒绝「一次请求绑定两个不同归属身份」。
	 *
	 * @since @security-fix
	 *
	 * @param Wnd_Identity[] $identities 请求中出现的全部有效身份（邮箱、手机），由边界解析。
	 * @param string         $auth_code  待校验的验证码值。
	 * @throws Exception 通道被站点禁用，或验证码校验失败（由 Wnd_Auth_Code::verify() 抛出）。
	 */
	public static function validate_register_auth_codes(array $identities, string $auth_code): void {
		// 未出现任何有效身份：沿用「无验证码场景」放行，交由建号/唯一性等环节把关
		if (!$identities) {
			return;
		}

		foreach ($identities as $identity) {
			// 通道须被站点配置允许
			if ($identity->is_email() && 1 == wnd_get_config('disable_email_reg')) {
				throw new Exception(__('当前设置禁止邮箱注册', 'wnd'));
			}
			if ($identity->is_phone() && 1 != wnd_get_config('enable_sms')) {
				throw new Exception(__('当前未配置短信验证', 'wnd'));
			}
			// 出现谁验谁：该身份须出示发到它自身的 register 码
			static::validate_auth_code('register', $identity, $auth_code);
		}
	}

	/**
	 * 发送短信或邮件验证码时，进行人机验证
	 * @since 2020.08.13
	 */
	public static function validate_captcha(array $data = []) {
		// 禁用人机校验
		if (!wnd_get_config('captcha_service')) {
			return true;
		}

		$data = $data ?: wnd_get_json_request();
		$auth = Wnd_Captcha::get_instance();
		$auth->set_captcha($data[Wnd_Captcha::$captcha_name] ?? '');
		$auth->set_captcha_nonce($data[Wnd_Captcha::$captcha_nonce_name] ?? '');
		$auth->validate();
	}
}

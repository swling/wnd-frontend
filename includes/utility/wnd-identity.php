<?php
namespace Wnd\Utility;

use Exception;
use WP_User;

/**
 * 手机/邮箱「身份」值对象
 *
 * 收口两类散落判断，作为全插件的唯一入口：
 *   1) 类型推断：一个设备地址到底是邮箱还是手机号（原散落于 Wnd_Auth_Code / Wnd_Binder 各自 is_email/wnd_is_mobile）；
 *   2) 身份选择：从请求数据里该取哪个字段作为操作身份（原散落于 reset / register / bind 各自的 _user_user_email ?? phone）。
 *
 * 关键安全不变量：对「已存在账号」的操作（找回密码），权威验码设备必须取账号在库中自身绑定的值，
 * 而非请求提交值；本类以 from_user_binding() 固化这一口径，杜绝“用自己设备的码重置他人账号”。
 *
 * @since @security-fix B
 */
final class Wnd_Identity {

	public const EMAIL = 'email';
	public const PHONE = 'phone';

	// string 类型 email / phone（空身份固定为 EMAIL，is_email()/is_phone() 均为 false）
	public readonly string $type;

	// string 具体邮箱或手机号；空串表示该身份不存在
	public readonly string $value;

	private function __construct(string $type, string $value) {
		$this->type  = $type;
		$this->value = $value;
	}

	/**
	 * 无设备身份：该场景没有可校验的设备，由调用方显式放行
	 */
	public static function from_empty_device(): self {
		return new static(static::EMAIL, '');
	}

	/**
	 * 由设备地址推断身份类型：邮箱 / 手机；
	 * 非空但格式非法时抛异常，避免非法值被折叠成空身份后跳过验码。
	 */
	public static function from_device(string $device): self {
		if (is_email($device)) {
			return new static(static::EMAIL, $device);
		}
		if (wnd_is_mobile($device)) {
			return new static(static::PHONE, $device);
		}
		throw new Exception(__('格式不正确', 'wnd'));
	}

	/**
	 * 从请求数据解析「主操作身份」（邮箱优先）。全插件唯一定义此字段优先级的地方。
	 * 仅用于表示用户选择的操作通道；账号真实身份仍应以 from_user_binding() 从库中取。
	 */
	public static function from_request(array $data): self {
		$device = (string) ($data['_user_user_email'] ?? $data['phone'] ?? '');
		return '' === $device ? static::from_empty_device() : static::from_device($device);
	}

	/**
	 * 请求数据中出现的全部有效身份（供注册「出现谁验谁」使用），按 邮箱、手机 顺序。
	 * @return self[]
	 */
	public static function all_from_request(array $data): array {
		$identities = [];
		foreach (['email' => $data['_user_user_email'] ?? '', 'phone' => $data['phone'] ?? ''] as $type => $device) {
			$device = (string) $device;
			if ('' === $device) {
				continue;
			}
			$identity = static::from_device($device);
			if ($identity->type === $type) {
				$identities[] = $identity;
			}
		}
		return $identities;
	}

	/**
	 * 账号在库中自身绑定的指定通道身份（找回密码类操作的权威验码设备来源）
	 */
	public static function from_user_binding(WP_User $user, string $type): self {
		$value = static::EMAIL === $type
			? (string) $user->user_email
			: (string) wnd_get_user_phone($user->ID);
		return new static($type, $value);
	}

	// 是否持有有效设备地址
	public function has_device(): bool {
		return '' !== $this->value;
	}

	// 该身份是否为邮箱通道
	public function is_email(): bool {
		return static::EMAIL === $this->type && '' !== $this->value;
	}

	// 该身份是否为手机通道
	public function is_phone(): bool {
		return static::PHONE === $this->type && '' !== $this->value;
	}

	// 通道中文提示词（邮箱 / 手机），用于错误信息
	public function channel_label(): string {
		return static::EMAIL === $this->type ? __('邮箱', 'wnd') : __('手机', 'wnd');
	}

	public function __toString(): string {
		return $this->value;
	}
}

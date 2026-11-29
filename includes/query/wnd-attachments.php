<?php

namespace Wnd\Query;

use Exception;
use Wnd\WPDB\Wnd_Attachment_DB;

/**
 * posts 查询接口
 * @since 0.9.59.1 从独立 rest api 接口移植入 Wnd_Query
 *
 * 多重筛选 API
 * 常规情况下，controller 应将用户请求转为操作命令并调用 model 处理，但 Wnd\View\Wnd_Filter 是一个完全独立的功能类
 * Wnd\View\Wnd_Filter 既包含了生成筛选链接的视图功能，也包含了根据请求参数执行对应 WP_Query 并返回查询结果的功能，且两者紧密相关不宜分割
 * 可以理解为，Wnd\View\Wnd_Filter 是通过生成一个筛选视图，发送用户请求，最终根据用户请求，生成新的视图的特殊类：视图<->控制<->视图
 * @since 2019.07.31
 * @since 2019.10.07 OOP改造
 *
 * @param $request
 */
class Wnd_Attachments extends Wnd_Query {

	protected static function check() {
		if (!is_user_logged_in()) {
			throw new Exception(__('请登录', 'wnd'), 1);
		}
	}

	/**
	 * 附件类型与 MIME 前缀的映射
	 * @since 0.9.97
	 */
	protected const MIME_TYPES = [
		'image' => 'image/',
		'video' => 'video/',
		'audio' => 'audio/',
		'file'  => 'application/',
	];

	protected static function query($args = []): array {
		$type    = $args['type'] ?? 'any';
		$status  = $args['status'] ?? 'any';
		$paged   = max(1, (int) ($args['paged'] ?? 1));
		$number  = (int) ($args['number'] ?? get_option('posts_per_page'));
		$user_id = !is_super_admin() ? get_current_user_id() : ($args['user_id'] ?? 'any');

		// 限制最大查询数量，防止恶意请求
		if ($number > 100 || $number < 1) {
			throw new Exception('maximum number of attachments per page is 100');
		}

		$where = [
			'status'  => (string) $status,
			'user_id' => $user_id,
		];

		// 类型筛选：数据表无 type 字段，按 mime_type 前缀匹配
		// 复用 build_sql 的区间语法（a<field<b → BETWEEN），如 image/<mime_type<image0
		// 上界需去掉尾部斜杠：'/' 的 ASCII 小于 '0'，故 image/* 均落在 [image/, image0) 内
		if ('any' !== $type && isset(self::MIME_TYPES[$type])) {
			$prefix             = self::MIME_TYPES[$type];
			$upper              = substr($prefix, 0, -1) . '0';
			$where['mime_type'] = $prefix . '<mime_type<' . $upper;
		}

		$handler = Wnd_Attachment_DB::get_instance();
		$results = $handler->get_results($where, ['limit' => $number, 'offset' => ($paged - 1) * $number]);

		// 补充文件访问地址；clone 避免修改缓存中的共享对象
		// 与 wnd_get_attachment_url() 保持一致，但避免逐行再次查询数据库
		$uploads = wp_get_upload_dir();
		foreach ($results as $key => $result) {
			$result        = clone $result;
			$result->url   = $result->file_path ? apply_filters('wnd_get_attachment_url', $uploads['baseurl'] . '/' . $result->file_path, (int) $result->attachment_id) : '';
			$results[$key] = $result;
		}

		return ['results' => $results, 'number' => count($results)];
	}

}

<?php
namespace Wnd\Model;

/**
 * 用户内容数量统计
 *
 * 仅用于概览页按类型 / 状态统计数量。
 * 用一条聚合查询代替 get_posts(posts_per_page => -1)，避免取回全部文章对象。
 */
class Wnd_User_Stats {

	private static string $post_counts_cache_group = 'wnd_user_post_counts';

	/**
	 * 概览中展示的 post type：公开类型 + 插件作为内容使用的 revision
	 */
	public static function get_post_types(): array {
		$post_types = get_post_types(['public' => true], 'objects');
		$revision   = get_post_type_object('revision');
		if ($revision) {
			$post_types['revision'] = $revision;
		}

		return $post_types;
	}

	/**
	 * 概览中展示的 post status：WP 常规状态 + 自定义公开状态
	 */
	public static function get_post_statuses(): array {
		$statuses = get_post_stati(['show_in_admin_all_list' => true], 'objects');

		foreach (get_post_stati(['public' => true], 'objects') as $name => $status) {
			$statuses[$name] = $status;
		}

		return $statuses;
	}

	/**
	 * 当前用户各类型内容按状态数量
	 */
	public static function get_post_counts(int $user_id): array {
		// 文章变更后 clean_post_cache() 会更新 posts 组 last_changed，缓存键随之失效
		$cache_key   = $user_id . wp_cache_get_last_changed('posts');
		$cache_group = static::$post_counts_cache_group;
		$cached      = wp_cache_get($cache_key, $cache_group);
		if (false !== $cached) {
			return $cached;
		}

		global $wpdb;

		$post_types = static::get_post_types();
		$statuses   = static::get_post_statuses();
		$counts     = array_fill_keys(array_keys($post_types), []);

		if (!$post_types or !$statuses) {
			return $counts;
		}

		$type_names          = array_keys($post_types);
		$status_names        = array_keys($statuses);
		$type_placeholders   = implode(',', array_fill(0, count($type_names), '%s'));
		$status_placeholders = implode(',', array_fill(0, count($status_names), '%s'));

		$sql = $wpdb->prepare(
			"SELECT post_type, post_status, COUNT(*) AS total
			FROM {$wpdb->posts}
			WHERE post_author = %d
				AND post_type IN ({$type_placeholders})
				AND post_status IN ({$status_placeholders})
			GROUP BY post_type, post_status",
			array_merge([$user_id], $type_names, $status_names)
		);

		$rows = $wpdb->get_results($sql, ARRAY_A);

		foreach ((array) $rows as $row) {
			if (!isset($counts[$row['post_type']])) {
				continue;
			}

			$counts[$row['post_type']][$row['post_status']] = (int) $row['total'];
		}

		wp_cache_set($cache_key, $counts, $cache_group, 3600);

		return $counts;
	}
}

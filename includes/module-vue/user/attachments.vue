<style>
	.attachment-card.is-selected {
		border-left: 3px solid #3273dc;
	}
	.attachment-thumb {
		object-fit: cover;
	}
</style>
<div id="vue-attachments-app" v-cloak>
	<div class="wnd-filter-tabs mb-3">
		<div v-for="tab in tabs" :key="tab.key" class="columns is-marginless is-vcentered is-mobile is-size-7">
			<div class="column is-narrow">{{tab.label}}</div>
			<div class="column tabs">
				<ul class="tab is-size-7">
					<li v-for="(value, key) in tab.options" :key="key" :class="is_active(tab.key, value)">
						<a @click="update_filter(tab.key, value)">{{key}}</a>
					</li>
				</ul>
			</div>
		</div>
	</div>

	<div class="level is-mobile mb-3" v-if="data.results.length">
		<div class="level-left">
			<label class="checkbox is-size-7">
				<input type="checkbox" v-model="allSelected"> {{i18n.select_page}}
			</label>
			<span class="ml-3 is-size-7 has-text-grey" v-if="selectedItems.length">{{fmt('selected', selectedItems.length)}}</span>
		</div>
		<div class="level-right">
			<button class="button is-small is-danger is-light" :disabled="!selectedItems.length || deleting" @click="delete_selected">
				<i class="fas fa-trash-alt mr-1"></i>{{i18n.delete_selected}}
			</button>
		</div>
	</div>

	<div id="lists">
		<div v-for="(item, index) in data.results" :key="item.ID" class="box mb-3 attachment-card" :class="{'is-selected': item.selected}">
			<div class="is-flex is-align-items-center">
				<label class="checkbox mr-3">
					<input type="checkbox" v-model="item.selected">
				</label>

				<figure v-if="is_image(item) && item.url" class="mr-3" style="flex-shrink:0;">
					<p class="image is-48x48">
						<img class="attachment-thumb" :src="item.url" :alt="file_name(item)" style="width:48px;height:48px;">
					</p>
				</figure>
				<div v-else class="mr-3 has-background-light has-text-grey is-flex is-align-items-center is-justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
					<i class="fa-2x" :class="file_icon(item)"></i>
				</div>

				<div style="min-width:0;flex:1;">
					<div style="word-break:break-all;">
						<a v-if="item.url" :href="item.url" target="_blank" rel="noopener noreferrer">{{file_name(item)}}</a>
						<span v-else>{{file_name(item)}}</span>
					</div>
					<div class="is-size-7 has-text-grey mt-1 is-flex is-flex-wrap-wrap">
						<span class="tag is-light is-small mr-1 mb-1">{{item.mime_type || '-'}}</span>
						<span class="mr-3 mb-1"><i class="fas fa-clock mr-1"></i>{{timeToString(item.created_at)}}</span>
						<span v-if="is_manager" class="mr-3 mb-1"><i class="fas fa-user mr-1"></i>{{item.user_id || '-'}}</span>
						<span v-if="item.post_id" class="mr-3 mb-1"><i class="fas fa-file-alt mr-1"></i>{{item.post_id}}</span>
						<span class="mb-1"><i class="fas fa-hashtag mr-1"></i>{{item.ID}}</span>
					</div>
				</div>

				<button class="button is-small is-danger is-light ml-2" :disabled="deleting" @click="delete_attachment(item.ID, index)">
					<i class="fas fa-trash-alt"></i>
				</button>
			</div>
		</div>

		<div v-if="!data.results.length" class="notification is-light has-text-centered">
			<i class="fas fa-folder-open mr-2"></i>{{i18n.empty}}
		</div>
	</div>

	<nav class="pagination is-centered is-small" v-if="data.results.length">
		<a class="pagination-previous" v-if="param.paged >= 2" @click="update_filter('paged', +param.paged - 1)">← {{i18n.prev_page}}</a>
		<a class="pagination-next" v-if="data.number >= param.number" @click="update_filter('paged', +param.paged + 1)">{{i18n.next_page}} →</a>
		<ul class="pagination-list">
			<li><span class="is-size-7 has-text-grey">{{fmt('page_info', param.paged, data.number)}}</span></li>
		</ul>
	</nav>
</div>
<script>
	{
		class App_Filter extends Filter {
			data() {
				const data = {
					data: { results: [], number: 0 },
					tabs: module_data.tabs || [],
					i18n: module_data.i18n || {},
					is_manager: module_data.is_manager || false,
					deleting: false,
				};
				const base = super.data();
				return { ...base, ...data };
			}

			fmt(key, ...args) {
				let index = 0;
				return String(this.i18n[key] || key).replace(/%[ds]/g, () => args[index++]);
			}

			computed() {
				return {
					allSelected: {
						get() {
							return this.data.results.length > 0 && this.data.results.every(item => item.selected);
						},
						set(value) {
							this.data.results.forEach(item => { item.selected = value; });
						}
					},
					selectedItems() {
						return this.data.results.filter(item => item.selected).map(item => item.ID);
					}
				}
			}

			async query() {
				let res = await wnd_query("wnd_attachments", this.param, {
					"Container": "#lists"
				});
				this.data = res.data || { results: [], number: 0 };
			}

			// 文件名：取路径末段
			file_name(item) {
				return (item.file_path || '').split('/').pop() || ('#' + item.ID);
			}

			is_image(item) {
				return (item.mime_type || '').startsWith('image/');
			}

			file_icon(item) {
				const mime = item.mime_type || '';
				if (mime.startsWith('video/')) return 'fas fa-file-video';
				if (mime.startsWith('audio/')) return 'fas fa-file-audio';
				if (mime.includes('pdf')) return 'fas fa-file-pdf';
				if (mime.includes('zip') || mime.includes('compressed') || mime.includes('rar') || mime.includes('tar')) return 'fas fa-file-archive';
				if (mime.startsWith('text/')) return 'fas fa-file-alt';
				return 'fas fa-file';
			}

			async delete_attachment(id, index) {
				if (!confirm(this.fmt('confirm_delete'))) {
					return;
				}
				this.deleting = true;
				try {
					const res = await wnd_ajax_action("common/wnd_delete_file", { "file_id": id });
					if (res.status > 0) {
						this.data.results.splice(index, 1);
						this.data.number = this.data.results.length;
						// 当前页已清空且非首页时，自动回退一页
						if (!this.data.results.length && this.param.paged > 1) {
							this.update_filter('paged', +this.param.paged - 1);
						}
					} else {
						wnd_alert_modal(`<div class="notification is-danger is-light">${res.msg}</div>`);
					}
				} finally {
					this.deleting = false;
				}
			}

			async delete_selected() {
				const ids = this.selectedItems;
				if (!ids.length) {
					return;
				}
				if (!confirm(this.fmt('confirm_delete_selected', ids.length))) {
					return;
				}
				this.deleting = true;
				let failed = 0;
				try {
					for (const id of ids) {
						const res = await wnd_ajax_action("common/wnd_delete_file", { "file_id": id });
						if (res.status <= 0) {
							failed++;
						}
					}
					// 重新查询以同步分页与计数
					await this.query();
					if (failed) {
						wnd_alert_modal(`<div class="notification is-warning is-light">${this.fmt('delete_failed', failed)}</div>`);
					}
				} finally {
					this.deleting = false;
				}
			}
		}

		const container = "#vue-attachments-app";
		const custom = new App_Filter(container);
		const vueComponent = custom.toVueComponent();
		wnd_mount_vue(container, vueComponent);
	}
</script>
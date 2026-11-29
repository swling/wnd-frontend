<style>
	.mail-card.is-unread {
		border-left: 3px solid #3273dc;
	}
	.mail-card.is-open {
		border-left: 3px solid #48c78e;
	}
	.mail-subject {
		word-break: break-word;
		overflow-wrap: break-word;
	}
	.mail-content {
		white-space: pre-wrap;
		word-break: break-word;
		overflow-wrap: break-word;
	}
</style>
<div id="vue-mail-box-app" v-cloak>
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
			<a class="is-size-7 ml-3" @click="toggleSelection">{{i18n.invert}}</a>
			<span class="ml-3 is-size-7 has-text-grey" v-if="selectedItems.length">{{fmt('selected', selectedItems.length)}}</span>
		</div>
		<div class="level-right">
			<button class="button is-small is-danger is-light" :disabled="!selectedItems.length || deleting" @click="delete_selected">
				<i class="fas fa-trash-alt mr-1"></i>{{i18n.delete_selected}}
			</button>
		</div>
	</div>

	<div id="lists">
		<div v-for="(item, index) in data.results" :key="item.ID" class="box mb-3 mail-card" :class="{'is-unread': item.status === 'unread', 'is-open': details[item.ID] && !details[item.ID].hidden}">
			<div class="is-flex is-align-items-center">
				<label class="checkbox mr-3">
					<input type="checkbox" v-model="item.selected">
				</label>

				<div style="min-width:0;flex:1;">
					<div class="mail-subject">
						<a @click="get_detail(item.ID, index)">
							<span v-if="item.status === 'unread'" class="tag is-info is-small mr-1">●</span>
							<b v-if="item.status === 'unread'">{{item.subject}}</b>
							<span v-else>{{item.subject}}</span>
						</a>
					</div>
					<div class="is-size-7 has-text-grey mt-1 is-flex is-flex-wrap-wrap">
						<span class="tag is-light is-small mr-1 mb-1" :class="statusClass(item.status)">{{statusLabel(item.status)}}</span>
						<span class="mr-3 mb-1"><i class="fas fa-clock mr-1"></i>{{timeToString(item.sent_at)}}</span>
						<span class="mr-3 mb-1"><i class="fas fa-user mr-1"></i>{{item.sender || '-'}}</span>
						<span class="mb-1"><i class="fas fa-hashtag mr-1"></i>{{item.ID}}</span>
					</div>
				</div>

				<button class="button is-small is-danger is-light ml-2" :disabled="deleting" @click="delete_mail(item.ID, index)">
					<i class="fas fa-trash-alt"></i>
				</button>
			</div>

			<div v-if="details[item.ID] && !details[item.ID].hidden" class="message is-primary is-light mt-3 mb-0">
				<div class="message-body mail-content">{{show_detail(details[item.ID])}}</div>
			</div>
		</div>

		<div v-if="!data.results.length" class="notification is-light has-text-centered">
			<i class="fas fa-envelope-open-text mr-2"></i>{{i18n.empty}}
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
					details: {},
					tabs: module_data.tabs || [],
					i18n: module_data.i18n || {},
					deleting: false,
				};
				const base = super.data();
				return { ...base, ...data };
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
				let res = await wnd_query("wnd_mails", this.param, {
					"Container": "#lists"
				});
				this.data = res.data || { results: [], number: 0 };
			}

			// 简单占位符格式化：%d / %s
			fmt(key, ...args) {
				let index = 0;
				return String(this.i18n[key] || key).replace(/%[ds]/g, () => args[index++]);
			}

			statusLabel(status) {
				return this.tabs[0] && this.tabs[0].options
					? (Object.keys(this.tabs[0].options).find(key => this.tabs[0].options[key] === status) || status)
					: status;
			}

			statusClass(status) {
				return {
					'is-info': status === 'unread',
					'is-light': status === 'read'
				};
			}

			async get_detail(id, index) {
				if (this.details[id]) {
					this.details[id].hidden = !this.details[id].hidden;
					return;
				}

				let res = await wnd_query("wnd_get_mail", { "id": id });
				if (1 == res.status) {
					this.details[id] = { ...res.data, hidden: false };
					// 标记为已读（后端已写入数据库，这里同步列表状态）
					const item = this.data.results[index];
					if (item && item.status === 'unread') {
						item.status = 'read';
					}
				} else {
					wnd_alert_modal(`<div class="notification is-danger is-light">${res.msg}</div>`);
				}
			}

			show_detail(obj) {
				return obj ? (obj.content || '') : '';
			}

			toggleAll(event) {
				this.allSelected = event.target.checked;
			}

			toggleSelection() {
				this.data.results.forEach(item => {
					item.selected = !item.selected;
				});
			}

			async delete_mail(id, index) {
				if (!confirm(this.fmt('confirm_delete'))) {
					return;
				}
				this.deleting = true;
				try {
					const res = await wnd_ajax_action("user/wnd_delete_mail", { "id": id });
					if (res.status > 0) {
						this.data.results.splice(index, 1);
						this.data.number = this.data.results.length;
						delete this.details[id];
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
						const res = await wnd_ajax_action("user/wnd_delete_mail", { "id": id });
						if (res.status <= 0) {
							failed++;
						}
					}
					this.details = {};
					await this.query();
					if (failed) {
						wnd_alert_modal(`<div class="notification is-warning is-light">${this.fmt('delete_failed', failed)}</div>`);
					}
				} finally {
					this.deleting = false;
				}
			}
		}

		const container = "#vue-mail-box-app";
		const custom = new App_Filter(container);
		const vueComponent = custom.toVueComponent();
		wnd_mount_vue(container, vueComponent);
	}
</script>

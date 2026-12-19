=== Plugin Health Check ===
Contributors: michelechesi
Tags: plugins, maintenance, security, updates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

将每个已安装的插件与 WordPress.org 目录进行比对,并标记已关闭、已被放弃或长期无人维护的插件。

== Description ==

每次检查时,Plugin Health Check 都会扫描所有已安装的插件,并与 WordPress.org 目录进行比较。它会检测:

* 已从目录中移除的插件(例如因安全问题或违反政策)
* 已有很多个月没有更新的插件
* 仅在明显更旧的 WordPress 版本上测试过的插件

结果会直接显示在常规插件列表的额外一列中,也会显示在 **工具 → Plugin Health** 下的专用报告页面上。“待审查”和“需要处理”的阈值可以自由设置。设置完成后,插件会自行检查:首次运行自动开始,之后按所选间隔(每天、每周或每月)在后台运行。需要处理时的邮件通知默认开启,可在设置中调整或关闭。

**关于“已测试到”的值:** 该值由插件作者自己维护,没有其他人检查。基于它的发现只是提示,而不是证明——最后更新日期通常更能说明插件的维护状况。

== Installation ==

1. 从 [GitHub 仓库](https://github.com/Michele64/wp-plugin-health-check/releases)下载最新的 ZIP
2. 通过 **插件 → 安装插件 → 上传插件** 上传,或解压到 `wp-content/plugins/`
3. 启用插件

更新会自动从 GitHub 仓库获取,无需单独的更新服务器。

== Changelog ==

= 1.5.9 =
* 已修复:插件列表和报告表中的「最后更新」日期现在使用站点时区(wp_date()替代date_i18n())。
* 管理页面URL现在使用英文slug(tools.php?page=wp-plugin-health-check,不再是plugin-zustandspruefung)。
* 已从仓库中移除未使用的旧版Plugin Update Checker v5.7(插件从lib/加载v6.x)。
* 代码注释已翻译为英文。

= 1.5.8 =
* 新增翻译:西班牙语、葡萄牙语(巴西)、荷兰语、波兰语、日语和简体中文。

= 1.5.7 =
* 英语现为源语言,显示名称为“Plugin Health Check”(德语、丹麦语、意大利语和法语为翻译);更新检查器升级到 6.x,“查看详情”弹窗现在也会回退到相同语言(例如 de_AT 显示德语文本)。

= 1.5.6 =
* 更新检查器现在仅在后台、cron 和 WP-CLI 中加载;前台不再在每次请求时加载更新器文件。

= 1.5.5 =
* 通知邮件现在也会报告过时的 WordPress 或 PHP(“环境”表中的状态“需要处理”),而不仅是严重的插件。与插件一样,适用“仅在出现新发现时”。

= 1.5.4 =
* 报告页面现在将 WordPress 和 PHP 显示为“环境”表,包含版本、推荐版本、状态和发现(来源:WordPress.org,与站点健康相同;无额外主机)。

= 1.5.3 =
* 报告页面现在在上次检查时间旁显示站点的 WordPress 和 PHP 版本。

= 1.5.2 =
* 通知邮件现在也包含站点的 WordPress 和 PHP 版本。

= 1.5.1 =
* “插件主页”链接(插件列表和详情窗口)现在指向 GitHub 仓库,而不是 chesi.net(“Plugin URI”标头)。

更早的发布说明请参阅 [GitHub 提交历史](https://github.com/Michele64/wp-plugin-health-check/commits/main)。

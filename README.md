# Seasonal Taiwan Effects（WPW Seasonal 台灣 Effects）

> 輕量化 WordPress 台灣節慶特效外掛 — 聖誕節飄雪、農曆新年紅包與梅花、元旦彩帶、中秋節桂花。  
> 由 [WPW Design（WPW 網頁設計工作室）](https://wpw.design/) 免費開源維護。

- **線上免安裝互動展示（GitHub Pages）**：https://8866jason.github.io/wpw-seasonal-taiwan-effects/
- **直接下載外掛 ZIP（v1.0.0）**：[seasonal-taiwan-effects.zip](https://github.com/8866Jason/wpw-seasonal-taiwan-effects/releases/download/v1.0.0/seasonal-taiwan-effects.zip)
- **授權條款**：GNU General Public License v2.0 or later（`GPL-2.0-or-later`）
- **系統需求**：WordPress 5.3+ / PHP 7.4+（支援至 WordPress 7.2）
- **版本**：`1.0.0`

---

## 功能一覽

| 功能項目 | 實作規格 |
|---|---|
| **聖誕節** | 純淨飄雪動畫（預設每年 `12/01 – 12/26`） |
| **農曆新年** | 紅包、五瓣梅花飄落（內建 2025–2038 台灣農曆初一自動計算，除夕前至元宵節） |
| **元旦** | 節慶彩帶與紙花動畫（預設每年 `12/27 – 01/04`） |
| **中秋節** | 四瓣金黃桂花飄落（內建 2025–2038 台灣農曆八月十五自動計算） |
| **自動排程** | 依 WordPress 站台時區每年自動啟用與關閉；後台支援各節慶開關與自訂 `MM-DD` 覆寫 |
| **動畫引擎** | 純 HTML5 Canvas + Vanilla JS（零 jQuery 依賴、Delta-Time 等速補償 60Hz/120Hz/144Hz） |
| **效能控制** | 手機（`< 768px`）自動降低粒子數、DPR 上限 2x、瀏覽器分頁隱藏自動暫停 |
| **無障礙** | 自動尊重 `prefers-reduced-motion: reduce`，Canvas 具 `aria-hidden="true"` 與 `pointer-events: none` |
| **WooCommerce** | 預設自動排除購物車（`is_cart()`）與結帳頁（`is_checkout()`），完全不載入腳本 |
| **相容性** | 不修改任何原有佈景 DOM 結構，僅疊加一層固定覆蓋畫布；相容快取與 AMP 自動排除 |
| **資源載入** | 非節慶期間 **0 KB**，完全不載入前端動畫腳本；前端附到期日期二次防護以相容全頁快取 |

---

## 安裝方式

### 方式一：下載 ZIP 上傳至 WordPress（推薦）

1. 前往本專案右側 **Releases** 頁面下載 `wpw-seasonal-taiwan-effects.zip`。
2. 登入 WordPress 後台 → **外掛 → 安裝外掛 → 上傳外掛**，上傳並啟用。
3. 前往 **設定 → Seasonal 台灣 Effects** 檢視當年度自動排程、效能參數或使用「管理員專屬預覽模式」。

### 方式二：透過 GitHub CLI / WP-CLI

```bash
cd wp-content/plugins
gh repo clone 8866Jason/wpw-seasonal-taiwan-effects
wp plugin activate wpw-seasonal-taiwan-effects
```

---

## 開發者 Filter Hooks

```php
// 調整前端動畫參數
add_filter( 'seasonal_taiwan_effects_frontend_config', function ( array $config ): array {
	$config['desktopCount'] = 60;
	$config['mobileCount']  = 24;
	$config['speedScale']   = 1.0;
	$config['followMouse']  = true;
	$config['zIndex']       = 9999;
	return $config;
} );
```

---

## 檔案架構

```text
seasonal-taiwan-effects/
├── seasonal-taiwan-effects.php      # 外掛主進入點與條件式資源載入
├── includes/
│   ├── class-schedule.php           # 台灣國曆＋農曆（2025–2038）自動排程引擎
│   └── class-settings.php           # 後台 Settings API 設定頁與快取清除
├── assets/js/seasonal-effects.js    # 零依賴 HTML5 Canvas 四大節慶動畫引擎
├── languages/                       # 繁體中文（zh_TW）語系檔
├── docs/                            # GitHub Pages 免安裝 HTML 互動展示頁
├── uninstall.php                    # 移除外掛時自動清理設定選項
├── readme.txt                       # WordPress.org 標準外掛說明檔
└── LICENSE                          # GPL v2 or later
```

---

## 開發維護與授權

* **開發團隊**：[WPW Design（WPW 網頁設計工作室）](https://wpw.design/)
* **開源授權**：[GNU General Public License v2.0 or later](./LICENSE)

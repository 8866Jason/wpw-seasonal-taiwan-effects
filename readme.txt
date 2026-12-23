=== WPW Seasonal 台灣 Effects ===
Contributors: wpwdesign
Tags: taiwan, seasonal effects, snow, lunar new year, mid-autumn, confetti, canvas
Requires at least: 5.3
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

輕量化 WordPress 台灣節慶特效外掛：聖誕節飄雪、農曆新年紅包與梅花、元旦彩帶、中秋節桂花。HTML5 Canvas + Vanilla JS、自動排程、手機降粒子、排除 WooCommerce 購物車與結帳頁。

== Description ==

**WPW Seasonal 台灣 Effects** 是由 [WPW Design（WPW 網頁設計工作室）](https://wpw.design/) 免費開源打造的輕量級 WordPress 節慶特效外掛，專為台灣網站設計四大主要節慶視覺氛圍，同時兼顧網站效能、無障礙與電商結帳轉換率：

* **聖誕節**：純淨飄雪動畫（12/01 – 12/26）
* **元旦**：節慶彩帶與紙花動畫（12/27 – 01/04）
* **農曆新年**：紅包與梅花飄落（自動依台灣農曆正月初一計算，涵蓋除夕前至元宵節）
* **中秋節**：金黃桂花飄落（自動依台灣農曆八月十五計算）
* **自動排程**：內建 2025–2038 年台灣農曆官方日期表，亦支援於後台逐一開關或自訂固定 MM-DD 起訖日期
* **純 HTML5 Canvas + Vanilla JS**：零 jQuery 依賴、Delta-Time 等速動畫（60Hz / 120Hz / 144Hz 一致流暢）
* **效能控制**：螢幕寬度小於 768px 自動切換手機粒子數，分頁隱藏自動暫停渲染
* **無障礙支援**：自動尊重作業系統 `prefers-reduced-motion: reduce` 設定，Canvas 標註 `aria-hidden="true"` 且 `pointer-events: none`
* **WooCommerce 友善**：自動排除購物車（Cart）與結帳頁（Checkout），不干擾下單流程
* **零 DOM 侵入**：完全不修改佈景主題原有 DOM 結構，僅於 `<body>` 疊加一層獨立覆蓋畫布
* **零浪費載入**：非節慶期間不載入任何 JS/CSS 動畫資源，前端並內建日期到期防護以相容全頁快取

== Installation ==

1. 下載 `wpw-seasonal-taiwan-effects.zip`，於 WordPress 後台前往「外掛 → 安裝外掛 → 上傳外掛」上傳並啟用。
2. 前往「設定 → Seasonal 台灣 Effects」，確認自動排程、粒子數量與 WooCommerce 排除設定。
3. 如需在非節慶日預覽效果，可開啟「即時預覽模式（僅限管理員可見）」，確認完畢後切換回關閉即可。

== Changelog ==

= 1.0.0 =
* 首次開源發布：支援台灣四大節慶（聖誕飄雪、農曆新年紅包與梅花、元旦彩帶、中秋桂花）、自動國／農曆排程、手機自動降粒子、prefers-reduced-motion、WooCommerce 購物車／結帳頁排除與 GitHub Pages 免安裝 HTML 互動展示頁。

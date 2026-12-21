# HiWaldorf 电子书获取组件

在启用 `sparkle-childtheme`（HiWaldorf Magazine）后，在文章的 Shortcode 区块或经典编辑器中插入：

```text
[hiwaldorf_ebook price="15" qr="https://example.org/payment.png" url="https://example.org/book.pdf"]
```

替换三个参数为实际值：

- `price`：人民币金额，仅填写数字（例如 15 或 15.50），需大于 0；组件显示两位小数。
- `qr`：已上传的微信收款二维码图片的完整 HTTP(S) 地址。建议 HTTPS。
- `url`：电子书 PDF 或实际下载页面的完整 HTTP(S) 地址。建议 HTTPS。

发布前核对二维码金额与 price 一致，且二维码、链接均能正常访问。二维码使用原图等比呈现，同一文章可放置多个组件。参数缺失或无效时不会显示付款码或下载按钮。

原生 HTML details/summary 完成两步展示，无需 JavaScript、登录、Cookie、外部支付接口或服务端支付判断。读者本人点击「我已付款，获取电子书」展开下载区域；这不是交易核验，下载链接会包含在网页 HTML 中，请勿用此组件保护必须付费才能访问的私密内容。链接在新标签页打开，由浏览器处理 PDF 查看或下载。

## 发布前验收

在启用主题的 WordPress 测试站运行：

```sh
wp eval-file scripts/hiwaldorf-ebook-smoke.php
```

以 WordPress 根目录为工作目录时，使用仓库中脚本的绝对路径。测试包含有效参数、两位小数、初始折叠、多组件、URL 转义及无效参数。

在实际文章上分别使用电脑、手机确认：二维码无裁切，点击确认之前不显示下载区，点击后显示正确下载入口，键盘 Tab / Enter 可操作，刷新重新折叠。最后用微信扫码核实实际收款信息，再发布文章。
